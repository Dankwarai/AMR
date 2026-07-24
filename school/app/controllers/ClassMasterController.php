<?php
namespace controllers;

use middleware\Auth;

class ClassMasterController extends \Controller
{
    // ── Auth guard: returns this teacher's class_id ──────────────────────────
    private function classId(): int
    {
        Auth::require();
        if (!Auth::isClassMaster()) {
            http_response_code(403);
            require APP . '/views/403.php';
            exit;
        }
        $classId = Auth::classMasterId();
        if (!$classId) {
            $_SESSION['error'] = 'No class is assigned to your account. Please contact an administrator.';
            $this->redirect('/dashboard');
        }
        return $classId;
    }

    // ── Shared class info ────────────────────────────────────────────────────
    private function getClass(\PDO $db, int $classId): array
    {
        $stmt = $db->prepare(
            "SELECT c.*, s.name AS section_name
             FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.id=?"
        );
        $stmt->execute([$classId]);
        return $stmt->fetch() ?: [];
    }

    // ── Dashboard ────────────────────────────────────────────────────────────
    public function index(): void
    {
        $classId  = $this->classId();
        $db       = \Database::connect();
        $settings = $this->settings();
        $class    = $this->getClass($db, $classId);
        $user     = Auth::user();

        // Core stats
        $q = fn($sql, $params = null) =>
            (function() use ($db, $sql, $params, $classId) {
                $params = $params ?? [$classId];
                $st = $db->prepare($sql); $st->execute($params); return $st->fetchColumn();
            })();

        $termRow = $db->query("SELECT * FROM terms WHERE is_active=1 LIMIT 1")->fetch();
        $termId  = $termRow['id'] ?? 0;

        $stats = [
            'students'       => $q("SELECT COUNT(*) FROM students st JOIN users u ON u.id=st.user_id WHERE st.class_id=? AND u.is_active=1"),
            'subjects'       => $q("SELECT COUNT(*) FROM class_subjects WHERE class_id=?"),
            'assignments'    => $q("SELECT COUNT(*) FROM assignments WHERE class_id=?"),
            'present_today'  => $q("SELECT COUNT(*) FROM attendance a JOIN users u ON u.id=a.user_id WHERE a.class_id=? AND u.is_active=1 AND a.date=CURDATE() AND a.status='present'"),
            'absent_today'   => $q("SELECT COUNT(*) FROM attendance a JOIN users u ON u.id=a.user_id WHERE a.class_id=? AND u.is_active=1 AND a.date=CURDATE() AND a.status='absent'"),
            'pending_results'=> $q("SELECT COUNT(DISTINCT r.student_id) FROM results r JOIN users u ON u.id=(SELECT user_id FROM students WHERE id=r.student_id) WHERE r.class_id=? AND r.term_id=? AND r.status='pending_approval' AND u.is_active=1", [$classId, $termId]),
            'total_boys'     => $q("SELECT COUNT(*) FROM students s JOIN users u ON u.id=s.user_id WHERE s.class_id=? AND u.gender='male' AND u.is_active=1"),
            'total_girls'    => $q("SELECT COUNT(*) FROM students s JOIN users u ON u.id=s.user_id WHERE s.class_id=? AND u.gender='female' AND u.is_active=1"),
            'exams_pending'  => $q("SELECT COUNT(*) FROM exams WHERE class_id=? AND is_active=0", [$classId]),
        ];

        // Recent attendance (last 5 days)
        $attStmt = $db->prepare(
            "SELECT date, 
                    SUM(status='present') AS present,
                    SUM(status='absent')  AS absent,
                    COUNT(*) AS total
             FROM attendance WHERE class_id=? AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY date ORDER BY date DESC LIMIT 5"
        );
        $attStmt->execute([$classId]);
        $recentAttendance = $attStmt->fetchAll();

        // Recent assignments
        $asgStmt = $db->prepare(
            "SELECT a.title, sub.name AS subject_name, a.due_date,
                    (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id=a.id) AS submissions,
                    (SELECT COUNT(*) FROM students WHERE class_id=a.class_id) AS total_students
             FROM assignments a JOIN subjects sub ON sub.id=a.subject_id
             WHERE a.class_id=? ORDER BY a.created_at DESC LIMIT 4"
        );
        $asgStmt->execute([$classId]);
        $recentAssignments = $asgStmt->fetchAll();

        // Today's timetable
        $ttStmt = $db->prepare(
            "SELECT t.start_time, t.end_time, sub.name AS subject_name, u.first_name, u.last_name
             FROM timetable t
             JOIN subjects sub ON sub.id=t.subject_id
             JOIN users u ON u.id=t.teacher_id
             WHERE t.class_id=? AND t.day=DAYNAME(CURDATE())
             ORDER BY t.start_time"
        );
        $ttStmt->execute([$classId]);
        $todaySlots = $ttStmt->fetchAll();

        // Top students by results
        $topStmt = $db->prepare(
            "SELECT u.first_name, u.last_name, AVG(r.total) AS avg_score
             FROM results r
             JOIN students s ON s.id=r.student_id
             JOIN users u ON u.id=s.user_id
             WHERE r.class_id=? AND r.term_id=?
             GROUP BY r.student_id, u.first_name, u.last_name ORDER BY avg_score DESC LIMIT 5"
        );
        $topStmt->execute([$classId, $termId]);
        $topStudents = $topStmt->fetchAll();

        $this->view('my-class/dashboard', compact(
            'class', 'stats', 'settings', 'recentAttendance',
            'recentAssignments', 'todaySlots', 'topStudents', 'termRow', 'user'
        ));
    }

    // ── Students ─────────────────────────────────────────────────────────────
    public function students(): void
    {
        $classId  = $this->classId();
        $db       = \Database::connect();
        $settings = $this->settings();
        $class    = $this->getClass($db, $classId);

        $stmt = $db->prepare(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.is_active,
                    u.avatar, u.gender, s.date_of_birth
             FROM students s JOIN users u ON u.id=s.user_id
             WHERE s.class_id=? ORDER BY u.first_name"
        );
        $stmt->execute([$classId]);
        $students = $stmt->fetchAll();

        $this->view('my-class/students', compact('students', 'class', 'settings'));
    }

    // ── Attendance ───────────────────────────────────────────────────────────
    public function attendance(): void
    {
        $classId  = $this->classId();
        $db       = \Database::connect();
        $settings = $this->settings();
        $date     = $this->input('date') ?: date('Y-m-d');
        $class    = $this->getClass($db, $classId);

        $stmt = $db->prepare(
            "SELECT s.id AS student_id, s.user_id, u.first_name, u.last_name,
                    s.student_id AS reg_no, u.avatar, a.status, a.id AS att_id
             FROM students s JOIN users u ON u.id=s.user_id
             LEFT JOIN attendance a ON a.user_id=u.id AND a.date=?
             WHERE s.class_id=? ORDER BY u.first_name"
        );
        $stmt->execute([$date, $classId]);
        $students = $stmt->fetchAll();

        // Weekly summary
        $weekStmt = $db->prepare(
            "SELECT date,
                    SUM(status='present') AS present,
                    SUM(status='absent')  AS absent,
                    SUM(status='late')    AS late
             FROM attendance WHERE class_id=?
             AND date BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND CURDATE()
             GROUP BY date ORDER BY date"
        );
        $weekStmt->execute([$classId]);
        $weekSummary = $weekStmt->fetchAll();

        $this->view('my-class/attendance', compact('students', 'class', 'date', 'settings', 'weekSummary'));
    }

    public function saveAttendance(): void
    {
        $classId = $this->classId();
        $db      = \Database::connect();
        $date    = $this->input('date') ?: date('Y-m-d');
        $records = $_POST['attendance'] ?? [];

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "INSERT INTO attendance (user_id, class_id, date, status, marked_by)
                 VALUES (?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE status=VALUES(status), marked_by=VALUES(marked_by)"
            );
            foreach ($records as $userId => $status) {
                $stmt->execute([(int)$userId, $classId, $date, $status, Auth::user()['id']]);
            }
            $db->commit();
            $_SESSION['success'] = 'Attendance saved for ' . date('d M Y', strtotime($date)) . '.';
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Attendance Save Error: " . $e->getMessage());
            $_SESSION['error'] = 'Failed to save attendance. Please try again.';
        }
        
        $this->redirect('/my-class/attendance?date=' . $date);
    }

    // ── Results ──────────────────────────────────────────────────────────────
    public function results(): void
    {
        $classId  = $this->classId();
        $db       = \Database::connect();
        $settings = $this->settings();
        $class    = $this->getClass($db, $classId);

        $term = $db->query("SELECT * FROM terms WHERE is_active=1 LIMIT 1")->fetch();

        $students = $db->prepare(
            "SELECT s.id, u.first_name, u.last_name, s.student_id AS reg_no
             FROM students s JOIN users u ON u.id=s.user_id
             WHERE s.class_id=? ORDER BY u.first_name"
        );
        $students->execute([$classId]);
        $students = $students->fetchAll();

        $subjects = $db->prepare(
            "SELECT cs.subject_id, sub.name FROM class_subjects cs
             JOIN subjects sub ON sub.id=cs.subject_id WHERE cs.class_id=?"
        );
        $subjects->execute([$classId]);
        $subjects = $subjects->fetchAll();

        // Fetch existing results
        $results = [];
        if ($term) {
            $resStmt = $db->prepare(
                "SELECT r.*, sub.name AS subject_name
                 FROM results r JOIN subjects sub ON sub.id=r.subject_id
                 WHERE r.class_id=? AND r.term_id=?"
            );
            $resStmt->execute([$classId, $term['id']]);
            foreach ($resStmt->fetchAll() as $r) {
                $results[$r['student_id']][$r['subject_id']] = $r;
            }
        }

        $this->view('my-class/results', compact('class', 'term', 'subjects', 'students', 'results', 'settings'));
    }

    public function saveResults(): void
    {
        $classId = $this->classId();
        $db      = \Database::connect();
        $termId  = (int)($_POST['term_id'] ?? 0);

        if (!$termId) {
            $_SESSION['error'] = 'No active term found.';
            $this->redirect('/my-class/results');
        }

        $scale = $db->query("SELECT * FROM grading_scales ORDER BY min_score DESC")->fetchAll();
        $model = new \models\Result;
        $count = 0;

        foreach ($_POST['scores'] ?? [] as $studentId => $subjects) {
            // Ensure the student actually belongs to this class master's class
            $chk = $db->prepare("SELECT 1 FROM students WHERE id=? AND class_id=?");
            $chk->execute([(int)$studentId, $classId]);
            if (!$chk->fetchColumn()) continue;

            foreach ($subjects as $subjectId => $scores) {
                $ca1   = min((int)($scores['ca1']        ?? 0), 10);
                $ca2   = min((int)($scores['ca2']        ?? 0), 10);
                $asgn  = min((int)($scores['assignment'] ?? 0), 10);
                $mid   = min((int)($scores['midterm']    ?? 0), 10);
                $exam  = min((int)($scores['exam']       ?? 0), 60);
                $total = $ca1 + $ca2 + $asgn + $mid + $exam;
                $graded = $scale ? $model->autoGrade($total, $scale) : ['grade' => '', 'remark' => ''];

                $model->upsert([
                    'student_id' => (int)$studentId,
                    'subject_id' => (int)$subjectId,
                    'class_id'   => $classId,
                    'term_id'    => $termId,
                    'ca1' => $ca1, 'ca2' => $ca2, 'assignment' => $asgn,
                    'midterm' => $mid, 'exam' => $exam,
                    'grade'  => $graded['grade'],
                    'remark' => $graded['remark'],
                ]);
                $count++;
            }
        }

        $model->computePositions($classId, $termId);
        $this->audit('Class master saved results', 'results', [
            'class_id' => $classId, 'term_id' => $termId, 'records_count' => $count
        ]);

        $_SESSION['success'] = 'Results saved and positions computed.';
        $this->redirect('/my-class/results');
    }

    // ── Assignments ──────────────────────────────────────────────────────────
    public function assignments(): void
    {
        $classId  = $this->classId();
        $db       = \Database::connect();
        $settings = $this->settings();
        $class    = $this->getClass($db, $classId);

        $stmt = $db->prepare(
            "SELECT a.*, sub.name AS subject_name, u.first_name, u.last_name,
                    (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id=a.id) AS submissions
             FROM assignments a
             JOIN subjects sub ON sub.id=a.subject_id
             JOIN users u ON u.id=a.teacher_id
             WHERE a.class_id=? ORDER BY a.created_at DESC"
        );
        $stmt->execute([$classId]);
        $assignments = $stmt->fetchAll();

        $this->view('my-class/assignments', compact('assignments', 'class', 'settings'));
    }

    // ── Timetable ────────────────────────────────────────────────────────────
    public function timetable(): void
    {
        $classId  = $this->classId();
        $db       = \Database::connect();
        $settings = $this->settings();
        $class    = $this->getClass($db, $classId);

        // Try generated timetable first, fall back to templates
        $stmt = $db->prepare(
            "SELECT t.*, sub.name AS subject_name, u.first_name, u.last_name
             FROM timetable t
             JOIN subjects sub ON sub.id=t.subject_id
             JOIN users u ON u.id=t.teacher_id
             WHERE t.class_id=?
             ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.start_time"
        );
        $stmt->execute([$classId]);
        $slots = $stmt->fetchAll();

        if (empty($slots)) {
            $stmt = $db->prepare(
                "SELECT tt.*, sub.name AS subject_name, u.first_name, u.last_name
                 FROM timetable_templates tt
                 LEFT JOIN subjects sub ON sub.id=tt.subject_id
                 LEFT JOIN users u ON u.id=tt.teacher_id
                 WHERE tt.class_id=? AND tt.slot_type='period'
                 ORDER BY FIELD(tt.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), tt.sort_order"
            );
            $stmt->execute([$classId]);
            $slots = $stmt->fetchAll();
        }

        // Organise by day
        $days = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
        $byDay = [];
        foreach ($slots as $s) { $byDay[$s['day']][] = $s; }

        $this->view('my-class/timetable', compact('slots', 'byDay', 'days', 'class', 'settings'));
    }

    // ── Exams (send to Exam Officer) ─────────────────────────────────────────
    public function exams(): void
    {
        $classId  = $this->classId();
        $db       = \Database::connect();
        $settings = $this->settings();
        $class    = $this->getClass($db, $classId);

        $term = $db->query("SELECT * FROM terms WHERE is_active=1 LIMIT 1")->fetch();

        // Exams for this class
        $examStmt = $db->prepare(
            "SELECT e.*, sub.name AS subject_name,
                    (SELECT COUNT(*) FROM exam_questions WHERE exam_id=e.id) AS question_count,
                    (SELECT COUNT(*) FROM exam_results WHERE exam_id=e.id) AS taken_count
             FROM exams e JOIN subjects sub ON sub.id=e.subject_id
             WHERE e.class_id=?
             ORDER BY e.created_at DESC"
        );
        $examStmt->execute([$classId]);
        $exams = $examStmt->fetchAll();

        // Subjects for this class
        $subjects = $db->prepare(
            "SELECT cs.subject_id, sub.name FROM class_subjects cs
             JOIN subjects sub ON sub.id=cs.subject_id WHERE cs.class_id=?"
        );
        $subjects->execute([$classId]);
        $subjects = $subjects->fetchAll();

        // Exam officers to send to
        $officerStmt = $db->query(
            "SELECT u.id, u.first_name, u.last_name FROM users u
             JOIN user_roles ur ON ur.user_id=u.id
             JOIN roles r ON r.id=ur.role_id
             WHERE r.name='exams_officer' AND u.is_active=1
             ORDER BY u.first_name"
        );
        $examOfficers = $officerStmt->fetchAll();

        $this->view('my-class/exams', compact('class', 'exams', 'subjects', 'examOfficers', 'term', 'settings'));
    }

    public function sendExam(): void
    {
        $classId    = $this->classId();
        $db         = \Database::connect();
        $examId     = (int)$this->input('exam_id');
        $officerId  = (int)$this->input('officer_id');
        $note       = trim($this->input('note') ?? '');
        $user       = Auth::user();

        // Verify exam belongs to this class
        $exam = $db->prepare("SELECT e.*, sub.name AS subject_name FROM exams e JOIN subjects sub ON sub.id=e.subject_id WHERE e.id=? AND e.class_id=?");
        $exam->execute([$examId, $classId]);
        $exam = $exam->fetch();

        if (!$exam) {
            $_SESSION['error'] = 'Exam not found or not from your class.';
            $this->redirect('/my-class/exams');
        }

        // Send notification to exam officer
        $class     = $this->getClass($db, $classId);
        $className = "{$class['name']} {$class['arm']}";
        $noteSuffix = $note ? " Note: {$note}" : '';
        $msg   = "Class Master {$user['name']} has submitted a CBT exam for review: \"{$exam['subject_name']}\" — {$className}." . $noteSuffix;

        \helpers\Notifier::send(
            'exam_submitted_for_review',
            $officerId,
            [
                'class_master_name' => $user['name'],
                'subject_name'      => $exam['subject_name'],
                'class_name'        => $className,
                'note_suffix'       => $noteSuffix,
            ],
            "📋 Exam Submission: {$exam['subject_name']} ({$className})",
            $msg
        );

        // Also send a message
        $db->prepare(
            "INSERT INTO messages (sender_id, receiver_id, body)
             VALUES (?, ?, ?)"
        )->execute([$user['id'], $officerId, $msg]);

        $_SESSION['success'] = "Exam \"{$exam['subject_name']}\" sent to Exam Officer successfully.";
        $this->redirect('/my-class/exams');
    }

    // ── Exports ──────────────────────────────────────────────────────────────
    public function exportStudents(): void
    {
        $classId = $this->classId();
        $db      = \Database::connect();

        $stmt = $db->prepare(
            "SELECT u.first_name, u.last_name, u.email, u.phone,
                    s.student_id AS reg_no, u.gender, s.date_of_birth, s.address
             FROM students s JOIN users u ON u.id=s.user_id
             WHERE s.class_id=? ORDER BY u.first_name"
        );
        $stmt->execute([$classId]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="AminaRA_class_students_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['First Name','Last Name','Email','Phone','Reg No','Gender','DOB','Address']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['first_name'],$r['last_name'],$r['email'],$r['phone'],
                           $r['reg_no'],$r['gender'],$r['date_of_birth'],$r['address']]);
        }
        fclose($out);
        exit;
    }

    public function importTemplate(): void
    {
        $this->classId(); // auth check
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="AminaRA_student_import_template.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['first_name','last_name','email','phone','gender','date_of_birth','address','password','parent_mode','parent_email','parent_phone','parent_first_name','parent_last_name','parent_relation']);
        fputcsv($out, ['John','Doe','john@example.com','08012345678','male','2010-01-15','123 Main St','Pass@1234','new','parent@example.com','08098765432','Jane','Doe','Parent']);
        fclose($out);
        exit;
    }
}
