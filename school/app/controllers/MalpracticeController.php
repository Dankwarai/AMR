<?php
namespace controllers;

use models\Malpractice;
use middleware\Auth;
use helpers\Gate;

class MalpracticeController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal', 'exams_officer');
        $db = \Database::connect();
        $sectionId = Auth::sectionId();
        $status = $this->input('status');
        $examId = (int)$this->input('exam_id');

        $where = [];
        $params = [];
        if ($sectionId) {
            $where[] = 'c.section_id = ?';
            $params[] = $sectionId;
        }
        if ($status) {
            $where[] = 'm.status = ?';
            $params[] = $status;
        }
        if ($examId) {
            $where[] = 'm.exam_id = ?';
            $params[] = $examId;
        }

        $sql = "SELECT m.*, u.first_name, u.last_name, st.student_id as reg_no,
                       e.title AS exam_title, sub.name AS subject_name
                FROM exam_malpractices m
                JOIN students st ON st.id = m.student_id
                JOIN users u ON u.id = st.user_id
                JOIN exams e ON e.id = m.exam_id
                JOIN subjects sub ON sub.id = e.subject_id
                JOIN classes c ON c.id = e.class_id";
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= " ORDER BY m.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $malpractices = $stmt->fetchAll();

        $exams = [];
        if (!$sectionId) {
            $exams = $db->query("SELECT e.id, e.title, sub.name AS subject_name FROM exams e JOIN subjects sub ON sub.id=e.subject_id ORDER BY e.id DESC LIMIT 50")->fetchAll();
        }

        $settings = $this->settings();
        $this->view('malpractices/index', compact('malpractices', 'exams', 'status', 'examId', 'settings'));
    }

    public function report(int $examId): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $exam = (new \models\Exam)->find($examId);
        if (!$exam) $this->redirect('/exams');

        $db = \Database::connect();
        $students = $db->prepare("SELECT st.id, u.first_name, u.last_name, st.student_id FROM students st JOIN users u ON u.id=st.user_id WHERE st.class_id=? ORDER BY u.last_name")->execute([$exam['class_id']]) ? [] : [];
        $stmt = $db->prepare("SELECT st.id, u.first_name, u.last_name, st.student_id FROM students st JOIN users u ON u.id=st.user_id WHERE st.class_id=? ORDER BY u.last_name");
        $stmt->execute([$exam['class_id']]);
        $students = $stmt->fetchAll();

        $settings = $this->settings();
        $this->view('malpractices/report', compact('exam', 'students', 'settings'));
    }

    public function store(): void
    {
        Auth::require();
        $examId = (int)$this->input('exam_id');
        $studentId = (int)$this->input('student_id');
        $incidentType = $this->input('incident_type');

        // Allow AJAX auto-reporting from CBT front-end
        (new Malpractice)->insert([
            'exam_id' => $examId,
            'student_id' => $studentId,
            'incident_type' => in_array($incidentType, ['tab_switch', 'copy_paste', 'unauthorized_device', 'unauthorized_person', 'cheating', 'other']) ? $incidentType : 'other',
            'description' => $this->input('description'),
            'evidence' => json_encode(['reported_at' => date('Y-m-d H:i:s'), 'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '']),
            'reported_by' => Auth::user()['id'] ?? null,
            'status' => 'pending',
        ]);

        if ($this->isAjax()) {
            $this->json(['ok' => true]);
        }

        $_SESSION['success'] = 'Incident reported.';
        $this->redirect("/malpractices");
    }

    public function resolve(int $id): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal', 'exams_officer');
        $mal = (new Malpractice)->find($id);
        if (!$mal) $this->redirect('/malpractices');

        (new Malpractice)->update($id, [
            'status' => $this->input('status'),
            'action_taken' => $this->input('action_taken'),
        ]);

        $this->audit("Resolved malpractice #$id", 'malpractice', ['status' => $this->input('status')]);
        $_SESSION['success'] = 'Incident resolved.';
        $this->redirect('/malpractices');
    }
}
