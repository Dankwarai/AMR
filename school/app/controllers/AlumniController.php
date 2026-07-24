<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;
use models\User;

class AlumniController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('alumni.view', 'super_admin', 'principal', 'head_master', 'proprietor');
        $db     = \Database::connect();
        $search = trim($this->input('search', ''));

        $where  = '1=1';
        $params = [];
        if ($search !== '') {
            $where .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_id LIKE ?)";
            $like   = "%$search%";
            $params = [$like, $like, $like];
        }

        // Explicit aliases: alumni.student_id (FK/PK) and students.student_id (admission
        // number string) would otherwise collide under the same array key.
        $stmt = $db->prepare(
            "SELECT a.id AS alumni_id, a.student_id AS student_pk, a.reason, a.notes, a.archived_at,
                    s.student_id AS admission_no, u.first_name, u.last_name, u.email,
                    c.name AS class_name, c.arm, sess.name AS session_name
             FROM alumni a
             JOIN students s ON s.id = a.student_id
             JOIN users u    ON u.id = s.user_id
             LEFT JOIN classes c ON c.id = a.final_class_id
             LEFT JOIN academic_sessions sess ON sess.id = a.graduation_session_id
             WHERE {$where}
             ORDER BY a.archived_at DESC"
        );
        $stmt->execute($params);
        $alumni = $stmt->fetchAll();

        $settings = $this->settings();
        $this->view('alumni/index', compact('alumni', 'search', 'settings'));
    }

    public function archive(int $id): void
    {
        Gate::requireAny('alumni.restore', 'super_admin', 'principal');
        $db      = \Database::connect();
        $student = $db->prepare("SELECT * FROM students WHERE id = ?");
        $student->execute([$id]);
        $student = $student->fetch();
        if (!$student) {
            $_SESSION['error'] = 'Student not found.';
            $this->redirect('/students');
        }

        $reason  = $this->input('reason', 'graduated');
        $notes   = $this->input('notes', '');
        $session = null;
        if ($reason === 'graduated') {
            $session = $db->query("SELECT id FROM academic_sessions WHERE is_active=1 LIMIT 1")->fetchColumn() ?: null;
        }

        $db->prepare(
            "INSERT INTO alumni (student_id, final_class_id, graduation_session_id, reason, notes, archived_by)
             VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE final_class_id=VALUES(final_class_id), graduation_session_id=VALUES(graduation_session_id),
                                      reason=VALUES(reason), notes=VALUES(notes), archived_by=VALUES(archived_by), archived_at=NOW()"
        )->execute([$id, $student['class_id'], $session, $reason, $notes, Auth::user()['id']]);

        (new User)->update($student['user_id'], ['is_active' => 0]);

        $this->audit("Archived student ID {$id} to alumni ({$reason})", 'alumni');
        $_SESSION['success'] = 'Student archived to alumni.';
        $this->redirect('/students');
    }

    public function restore(int $id): void
    {
        Gate::requireAny('alumni.restore', 'super_admin', 'principal');
        $db      = \Database::connect();
        $alumnus = $db->prepare("SELECT a.*, s.user_id FROM alumni a JOIN students s ON s.id = a.student_id WHERE a.student_id = ?");
        $alumnus->execute([$id]);
        $alumnus = $alumnus->fetch();
        if (!$alumnus) {
            $_SESSION['error'] = 'Alumni record not found.';
            $this->redirect('/alumni');
        }

        $db->prepare("DELETE FROM alumni WHERE student_id = ?")->execute([$id]);
        (new User)->update($alumnus['user_id'], ['is_active' => 1]);

        $this->audit("Restored student ID {$id} from alumni", 'alumni');
        $_SESSION['success'] = 'Student restored to active status.';
        $this->redirect('/alumni');
    }
}
