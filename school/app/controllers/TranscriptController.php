<?php
namespace controllers;

use models\Transcript;
use models\CumulativeGpa;
use middleware\Auth;
use helpers\Gate;

class TranscriptController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('results.view', 'super_admin', 'principal', 'exams_officer');
        $db = \Database::connect();
        $studentId = (int)$this->input('student_id');

        $transcripts = [];
        $student = null;

        if ($studentId) {
            $transcripts = (new Transcript)->forStudent($studentId);
            $stmt = $db->prepare("SELECT st.*, u.first_name, u.last_name, c.name AS class_name FROM students st JOIN users u ON u.id=st.user_id LEFT JOIN classes c ON c.id=st.class_id WHERE st.id=?");
            $stmt->execute([$studentId]);
            $student = $stmt->fetch();
            // Enforce section boundary
            $allowed = Auth::sectionId();
            if ($allowed && $student && (int)$student['section_id'] !== $allowed) {
                $student = null;
                $transcripts = [];
                $_SESSION['error'] = 'Access denied to this student.';
            }
        }

        $settings = $this->settings();
        $this->view('transcripts/index', compact('transcripts', 'student', 'studentId', 'settings'));
    }

    public function generate(): void
    {
        Gate::requireAny('results.view', 'super_admin', 'principal', 'exams_officer');
        $studentId = (int)$this->input('student_id');
        $sessionIds = $this->input('session_ids');

        if (!$studentId || !$sessionIds || !is_array($sessionIds)) {
            $_SESSION['error'] = 'Select a student and at least one session.';
            $this->redirect('/transcripts');
        }

        $existing = (new Transcript)->forStudent($studentId);
        $id = (new Transcript)->generate($studentId, Auth::user()['id'], array_map('intval', $sessionIds));

        $this->audit("Generated transcript #$id for student #$studentId", 'transcript');
        $_SESSION['success'] = 'Transcript generated.';
        $this->redirect('/transcripts/' . $id . '/view');
    }

    public function view(int $id): void
    {
        Auth::require();
        $data = (new Transcript)->getData($id);
        if (!$data) $this->notFound();

        // Permission check
        $user = Auth::user();
        $role = $user['role'] ?? '';
        if ($role === 'student' && ((int)($user['student_id'] ?? 0) !== (int)$data['student_id'])) {
            http_response_code(403);
            require APP . '/views/403.php';
            exit;
        }

        $settings = $this->settings();
        $this->view('transcripts/view', compact('data', 'settings'));
    }

    public function print(int $id): void
    {
        Auth::require();
        $data = (new Transcript)->getData($id);
        if (!$data) $this->notFound();

        $user = Auth::user();
        $role = $user['role'] ?? '';
        if ($role === 'student' && ((int)($user['student_id'] ?? 0) !== (int)$data['student_id'])) {
            http_response_code(403);
            require APP . '/views/403.php';
            exit;
        }

        $settings = $this->settings();
        extract(compact('data', 'settings'));
        require APP . '/views/transcripts/print.php';
        exit;
    }
}
