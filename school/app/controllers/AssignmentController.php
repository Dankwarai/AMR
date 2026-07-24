<?php
namespace controllers;

use models\Assignment;
use middleware\Auth;
use helpers\Gate;

class AssignmentController extends \Controller
{
    public function index(): void
    {
        Auth::require();
        $db   = \Database::connect();
        $user = Auth::user();

        $where = []; $params = [];
        if ($user['role'] === 'teacher') {
            $where[] = "a.teacher_id = ?"; $params[] = $user['id'];
        } elseif (!empty($user['student_id'])) {
            $stmt = $db->prepare("SELECT class_id FROM students WHERE id=?");
            $stmt->execute([$user['student_id']]);
            $classId = $stmt->fetchColumn();
            $where[] = "a.class_id = ?"; $params[] = $classId;
        }
        [$sf, $sp] = Auth::sectionWhere('c.section_id');
        if ($sf) { $where[] = $sf; $params = array_merge($params, $sp); }

        $assignments = (new Assignment)->all($where ? implode(' AND ', $where) : '', $params);
        $settings    = $this->settings();
        $this->view('assignments/index', compact('assignments', 'settings'));
    }

    public function create(): void
    {
        Gate::requireAny('assignments.create', 'super_admin','principal','teacher');
        $db       = \Database::connect();
        $user     = Auth::user();
        if ($user['role'] === 'teacher') {
            $sid = Auth::sectionId();
            $classes = $db->prepare(
                "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                 JOIN sections s ON s.id=c.section_id
                 JOIN class_subjects cs ON cs.class_id = c.id
                 WHERE cs.teacher_id=?" . ($sid ? " AND c.section_id=?" : "") . "
                 ORDER BY s.name,c.name"
            );
            $classes->execute($sid ? [$user['id'], $sid] : [$user['id']]);
            $classes = $classes->fetchAll();
            $subjects = $db->prepare(
                "SELECT DISTINCT s.* FROM subjects s
                 JOIN class_subjects cs ON cs.subject_id = s.id
                 WHERE cs.teacher_id=?" . ($sid ? " AND s.section_id=?" : "") . "
                 ORDER BY s.name"
            );
            $subjects->execute($sid ? [$user['id'], $sid] : [$user['id']]);
            $subjects = $subjects->fetchAll();
        } else {
            $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name")->fetchAll();
            $subjects = $db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
        }
        $terms    = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();
        $settings = $this->settings();
        $this->view('assignments/form', compact('classes','subjects','terms','settings'));
    }

    public function store(): void
    {
        Gate::requireAny('assignments.create', 'super_admin','principal','teacher');
        $file = null;
        if (!empty($_FILES['file']['name'])) {
            if (!$this->validateFileSize($_FILES['file'], 20)) {
                $_SESSION['error'] = 'File is too large (max 20MB).';
                $this->redirect('/assignments/create');
            }
            $ext  = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf','doc','docx','jpg','jpeg','png','zip'])) {
                $_SESSION['error'] = 'Unsupported file type.';
                $this->redirect('/assignments/create');
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
            finfo_close($finfo);
            if (!in_array($mime, ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','image/jpeg','image/png','application/zip'])) {
                $_SESSION['error'] = 'Unsupported file type.';
                $this->redirect('/assignments/create');
            }
            $name = 'asgn_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['file']['tmp_name'], ROOT . '/storage/uploads/' . $name);
            $file = $name;
        }
        (new Assignment)->insert([
            'teacher_id'  => Auth::user()['id'],
            'class_id'    => (int)$this->input('class_id'),
            'subject_id'  => (int)$this->input('subject_id'),
            'term_id'     => (int)$this->input('term_id'),
            'title'       => $this->input('title'),
            'description' => $this->input('description'),
            'file_path'   => $file,
            'due_date'    => $this->input('due_date') ?: null,
            'max_score'   => (int)$this->input('max_score') ?: 10,
        ]);
        $_SESSION['success'] = 'Assignment created.';
        $this->redirect('/assignments');
    }

    public function show(int $id): void
    {
        Auth::require();
        $db          = \Database::connect();
        $stmt        = $db->prepare("SELECT a.*, sub.name AS subject_name, c.name AS class_name, c.arm FROM assignments a JOIN subjects sub ON sub.id=a.subject_id JOIN classes c ON c.id=a.class_id WHERE a.id=?");
        $stmt->execute([$id]);
        $assignment  = $stmt->fetch();
        if (!$assignment) $this->redirect('/assignments');
        $submissions = (new Assignment)->submissions($id);
        $settings    = $this->settings();
        $this->view('assignments/view', compact('assignment','submissions','settings'));
    }

    public function submit(int $id): void
    {
        Gate::requireAny('assignments.view', 'student');
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT id FROM students WHERE user_id=?");
        $stmt->execute([Auth::user()['id']]);
        $studentId = $stmt->fetchColumn();

        $file = null;
        if (!empty($_FILES['file']['name'])) {
            if (!$this->validateFileSize($_FILES['file'], 20)) {
                $_SESSION['error'] = 'File must not exceed 20 MB.';
                $this->redirect('/assignments/' . $id . '/submit');
            }
            $ext  = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf','doc','docx','jpg','jpeg','png','zip'])) {
                $_SESSION['error'] = 'Invalid file type for submission.';
                $this->redirect('/assignments/' . $id . '/submit');
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
            finfo_close($finfo);
            if (!in_array($mime, ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','image/jpeg','image/png','application/zip'])) {
                $_SESSION['error'] = 'Invalid file type for submission.';
                $this->redirect('/assignments/' . $id . '/submit');
            }
            $name = 'sub_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['file']['tmp_name'], ROOT . '/storage/uploads/' . $name);
            $file = $name;
        }

        $db->prepare(
            "INSERT INTO assignment_submissions (assignment_id, student_id, file_path)
             VALUES (?,?,?) ON DUPLICATE KEY UPDATE file_path=VALUES(file_path), submitted_at=NOW()"
        )->execute([$id, $studentId, $file]);

        $_SESSION['success'] = 'Assignment submitted.';
        $this->redirect('/assignments');
    }

    public function grade(int $submissionId): void
    {
        Gate::requireAny('assignments.grade', 'super_admin','principal','teacher');
        $db = \Database::connect();
        $db->prepare("UPDATE assignment_submissions SET score=? WHERE id=?")
           ->execute([(int)$this->input('score'), $submissionId]);
        $_SESSION['success'] = 'Score saved.';
        $stmt = $db->prepare("SELECT assignment_id FROM assignment_submissions WHERE id=?");
        $stmt->execute([$submissionId]);
        $this->redirect('/assignments/' . $stmt->fetchColumn() . '/view');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('assignments.edit', 'super_admin','principal','teacher');
        (new Assignment)->delete($id);
        $_SESSION['success'] = 'Assignment deleted.';
        $this->redirect('/assignments');
    }
}
