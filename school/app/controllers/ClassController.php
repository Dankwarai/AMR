<?php
namespace controllers;

use models\ClassModel;
use models\Subject;
use middleware\Auth;
use helpers\Gate;

class ClassController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('classes.view', 'super_admin', 'principal', 'vice_principal', 'teacher');
        $db      = \Database::connect();
        $sid     = Auth::sectionId();
        $user    = Auth::user();
        $roles   = $user['roles'] ?? [$user['role'] ?? ''];
        $isTeacherOnly = in_array('teacher', $roles)
            && !array_intersect(['super_admin', 'principal', 'vice_principal'], $roles);

        if ($isTeacherOnly) {
            $where = "c.id IN (SELECT DISTINCT class_id FROM class_subjects WHERE teacher_id=?)"
                   . ($sid ? " AND c.section_id=?" : "");
            $params = $sid ? [$user['id'], $sid] : [$user['id']];
        } else {
            $where = $sid ? 'c.section_id=?' : '';
            $params = $sid ? [$sid] : [];
        }
        $classes  = (new ClassModel)->all($where, $params);

        if ($sid) {
            $secStmt = $db->prepare("SELECT * FROM sections WHERE id=? ORDER BY name");
            $secStmt->execute([$sid]);
            $sections = $secStmt->fetchAll();

            $tStmt = $db->prepare("SELECT u.id, u.first_name, u.last_name, u.section_id FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1 AND u.section_id=? ORDER BY u.first_name");
            $tStmt->execute([$sid]);
            $teachers = $tStmt->fetchAll();
        } else {
            $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
            $teachers = $db->query("SELECT u.id, u.first_name, u.last_name, u.section_id FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1 ORDER BY u.first_name")->fetchAll();
        }
        $settings = $this->settings();
        $this->view('classes/index', compact('classes', 'sections', 'teachers', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('classes.create', 'super_admin', 'principal');
        // If the user is section-scoped, ignore the posted section_id and use their own
        $mySid     = Auth::sectionId();
        $sectionId = $mySid ?? (int)$this->input('section_id');
        if (!$sectionId) {
            $_SESSION['error'] = 'Section is required.';
            $this->redirect('/classes');
        }
        (new ClassModel)->insert([
            'section_id'      => $sectionId,
            'name'            => $this->input('name'),
            'arm'             => $this->input('arm') ?: 'A',
            'class_master_id' => (int)$this->input('class_master_id') ?: null,
        ]);
        $_SESSION['success'] = 'Class created.';
        $this->redirect('/classes');
    }

    public function update(int $id): void
    {
        Gate::requireAny('classes.edit', 'super_admin', 'principal');
        $db    = \Database::connect();
        $mySid = Auth::sectionId();
        // Ownership check: section-scoped users can only edit classes in their section
        if ($mySid) {
            $row = $db->prepare("SELECT section_id FROM classes WHERE id=? LIMIT 1");
            $row->execute([$id]);
            $existing = $row->fetch();
            if (!$existing || (int)$existing['section_id'] !== $mySid) {
                $_SESSION['error'] = 'You can only edit classes in your section.';
                $this->redirect('/classes');
            }
        }
        (new ClassModel)->update($id, [
            'section_id'      => $mySid ?? (int)$this->input('section_id'),
            'name'            => $this->input('name'),
            'arm'             => $this->input('arm') ?: 'A',
            'class_master_id' => (int)$this->input('class_master_id') ?: null,
        ]);
        $_SESSION['success'] = 'Class updated.';
        $this->redirect('/classes');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('classes.delete', 'super_admin', 'principal');
        $db    = \Database::connect();
        $mySid = Auth::sectionId();
        // Ownership check
        if ($mySid) {
            $row = $db->prepare("SELECT section_id FROM classes WHERE id=? LIMIT 1");
            $row->execute([$id]);
            $existing = $row->fetch();
            if (!$existing || (int)$existing['section_id'] !== $mySid) {
                $_SESSION['error'] = 'You can only delete classes in your section.';
                $this->redirect('/classes');
            }
        }
        (new ClassModel)->delete($id);
        $_SESSION['success'] = 'Class deleted.';
        $this->redirect('/classes');
    }

    // Bulk-sync subjects for a class (POST array of subject_ids)
    public function updateSubjects(int $id): void
    {
        Gate::requireAny('classes.edit', 'super_admin', 'principal');
        $db    = \Database::connect();
        $mySid = Auth::sectionId();
        if ($mySid) {
            $chk = $db->prepare("SELECT section_id FROM classes WHERE id=? LIMIT 1");
            $chk->execute([$id]);
            $row = $chk->fetch();
            if (!$row || (int)$row['section_id'] !== $mySid) {
                $_SESSION['error'] = 'You can only manage subjects in your section.';
                $this->redirect('/classes');
            }
        }
        $subjectIds = array_map('intval', array_filter($_POST['subject_ids'] ?? []));

        // Remove subjects no longer in the list
        if ($subjectIds) {
            $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
            $db->prepare("DELETE FROM class_subjects WHERE class_id=? AND subject_id NOT IN ($placeholders)")
               ->execute(array_merge([$id], $subjectIds));
        } else {
            $db->prepare("DELETE FROM class_subjects WHERE class_id=?")->execute([$id]);
        }

        // Insert any new ones (ignore duplicates)
        $stmt = $db->prepare(
            "INSERT IGNORE INTO class_subjects (class_id, subject_id) VALUES (?,?)"
        );
        foreach ($subjectIds as $sid) {
            $stmt->execute([$id, $sid]);
        }

        $_SESSION['success'] = 'Subjects updated.';
        $this->redirect('/classes');
    }

    // Assign subject + teacher to class
    public function assignSubject(int $classId): void
    {
        Gate::requireAny('classes.edit', 'super_admin', 'principal');
        $db    = \Database::connect();
        $mySid = Auth::sectionId();
        if ($mySid) {
            $chk = $db->prepare("SELECT section_id FROM classes WHERE id=? LIMIT 1");
            $chk->execute([$classId]);
            $row = $chk->fetch();
            if (!$row || (int)$row['section_id'] !== $mySid) {
                $_SESSION['error'] = 'You can only manage subjects in your section.';
                $this->redirect('/classes');
            }
            // Also verify the subject belongs to this section
            $subjectId = (int)$this->input('subject_id');
            $schk = $db->prepare("SELECT 1 FROM subjects WHERE id=? AND (section_id=? OR section_id IS NULL)");
            $schk->execute([$subjectId, $mySid]);
            if (!$schk->fetchColumn()) {
                $_SESSION['error'] = 'That subject does not belong to your section.';
                $this->redirect('/classes');
            }
        }
        $db->prepare(
            "INSERT INTO class_subjects (class_id, subject_id, teacher_id)
             VALUES (?,?,?) ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id)"
        )->execute([
            $classId,
            (int)$this->input('subject_id'),
            (int)$this->input('teacher_id') ?: null,
        ]);
        $_SESSION['success'] = 'Subject assigned.';
        $this->redirect('/classes');
    }

    public function removeSubject(int $classId, int $subjectId): void
    {
        Gate::requireAny('classes.edit', 'super_admin', 'principal');
        $db    = \Database::connect();
        $mySid = Auth::sectionId();
        if ($mySid) {
            $chk = $db->prepare("SELECT section_id FROM classes WHERE id=? LIMIT 1");
            $chk->execute([$classId]);
            $row = $chk->fetch();
            if (!$row || (int)$row['section_id'] !== $mySid) {
                $_SESSION['error'] = 'You can only manage subjects in your section.';
                $this->redirect('/classes');
            }
        }
        $db->prepare(
            "DELETE FROM class_subjects WHERE class_id = ? AND subject_id = ?"
        )->execute([$classId, $subjectId]);
        $_SESSION['success'] = 'Subject removed.';
        $this->redirect('/classes');
    }

    public function apiSubjects(int $classId): void
    {
        header('Content-Type: application/json');
        $rows = \Database::connect()->prepare(
            "SELECT cs.subject_id, sub.name AS subject_name, sub.code,
                    u.first_name, u.last_name
             FROM class_subjects cs
             JOIN subjects sub ON sub.id = cs.subject_id
             LEFT JOIN users u ON u.id = cs.teacher_id
             WHERE cs.class_id = ?
             ORDER BY sub.name"
        );
        $rows->execute([$classId]);
        echo json_encode($rows->fetchAll(\PDO::FETCH_ASSOC));
        exit;
    }
}
