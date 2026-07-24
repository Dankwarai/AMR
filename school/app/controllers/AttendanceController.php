<?php
namespace controllers;

use models\Attendance;
use middleware\Auth;
use helpers\Gate;

class AttendanceController extends \Controller
{
    public function index(): void
    {
        Auth::require();
        $db   = \Database::connect();
        $user = Auth::user();

        // Students see their own attendance
        if (in_array('student', $user['roles'] ?? [$user['role'] ?? ''])) {
            $term = $db->query("SELECT * FROM terms WHERE is_active=1 LIMIT 1")->fetch();
            $records = [];
            if ($term) {
                $stmt = $db->prepare(
                    "SELECT date, status FROM attendance WHERE user_id=? AND date BETWEEN ? AND ? ORDER BY date ASC"
                );
                $stmt->execute([$user['id'], $term['start_date'], $term['end_date']]);
                $records = $stmt->fetchAll();
            }

            // Group records by calendar month for the monthly accordion view
            $byMonth = [];
            foreach ($records as $r) {
                $key = date('F Y', strtotime($r['date'])); // e.g. "September 2025"
                $byMonth[$key][] = $r;
            }

            $settings = $this->settings();
            $this->view('attendance/student', compact('records', 'byMonth', 'term', 'settings'));
            return;
        }

        $classId = (int)$this->input('class_id');
        $date    = $this->input('date', date('Y-m-d'));
        $sid     = \middleware\Auth::sectionId();

        $isTeacher = in_array('teacher', $user['roles'] ?? [$user['role'] ?? ''])
            && !array_intersect(['super_admin', 'principal', 'vice_principal', 'exams_officer'], $user['roles'] ?? [$user['role'] ?? '']);

        if ($isTeacher) {
            $params = [];
            $q = "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                  JOIN sections s ON s.id=c.section_id
                  JOIN class_subjects cs ON cs.class_id = c.id
                  WHERE cs.teacher_id=?";
            $params[] = $user['id'];
            if ($sid) {
                $q .= " AND c.section_id=?";
                $params[] = $sid;
            }
            $q .= " ORDER BY s.name,c.name";
            $stmt = $db->prepare($q);
            $stmt->execute($params);
            $classes = $stmt->fetchAll();
        } else {
            if ($sid) {
                $stmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
                $stmt->execute([$sid]);
            } else {
                $stmt = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name");
            }
            $classes = $stmt->fetchAll();
        }
        $rows     = ($classId) ? (new Attendance)->forClass($classId, $date) : [];
        $settings = $this->settings();
        $this->view('attendance/index', compact('classes','rows','classId','date','settings'));
    }

    public function save(): void
    {
        Gate::requireAny('attendance.mark', 'super_admin','principal','vice_principal','teacher');
        $classId   = (int)$_POST['class_id'];
        $date      = $_POST['date'] ?? date('Y-m-d');
        $markedBy  = Auth::user()['id'];
        $db        = \Database::connect();

        $stmt = $db->prepare(
            "INSERT INTO attendance (user_id, class_id, date, status, marked_by)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE status=VALUES(status), marked_by=VALUES(marked_by)"
        );

        $db->beginTransaction();
        foreach ($_POST['attendance'] ?? [] as $userId => $status) {
            $stmt->execute([(int)$userId, $classId, $date, $status, $markedBy]);
        }
        $db->commit();

        $_SESSION['success'] = 'Attendance saved for ' . date('d M Y', strtotime($date)) . '.';
        $this->redirect("/attendance?class_id={$classId}&date={$date}");
    }

    /** Teacher/admin generates a short-lived QR check-in session for a class+date. */
    public function qrGenerate(): void
    {
        Gate::requireAny('attendance.mark', 'super_admin', 'principal', 'vice_principal', 'teacher');
        $classId = (int)$this->input('class_id');
        $date    = $this->input('date', date('Y-m-d'));
        if (!$classId) {
            $_SESSION['error'] = 'Select a class first.';
            $this->redirect('/attendance');
        }

        $db    = \Database::connect();
        $token = bin2hex(random_bytes(16));
        $db->prepare(
            "INSERT INTO attendance_sessions (class_id, date, token, expires_at, created_by)
             VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 15 MINUTE),?)"
        )->execute([$classId, $date, $token, Auth::user()['id']]);

        $this->redirect('/attendance/qr/' . $db->lastInsertId());
    }

    /** Full-screen QR display for students to scan (projected in class). */
    public function qrDisplay(int $id): void
    {
        Gate::requireAny('attendance.mark', 'super_admin', 'principal', 'vice_principal', 'teacher');
        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT s.*, c.name AS class_name, c.arm FROM attendance_sessions s
             JOIN classes c ON c.id = s.class_id WHERE s.id = ?"
        );
        $stmt->execute([$id]);
        $session = $stmt->fetch();
        if (!$session) {
            $_SESSION['error'] = 'QR session not found.';
            $this->redirect('/attendance');
        }

        $countStmt = $db->prepare("SELECT COUNT(*) FROM attendance WHERE class_id=? AND date=? AND status='present'");
        $countStmt->execute([$session['class_id'], $session['date']]);
        $checkedIn = (int)$countStmt->fetchColumn();

        $totalStmt = $db->prepare("SELECT COUNT(*) FROM students WHERE class_id=?");
        $totalStmt->execute([$session['class_id']]);
        $total = (int)$totalStmt->fetchColumn();

        $scanUrl  = APP_URL . '/attendance/scan/' . $session['token'];
        $settings = $this->settings();
        $this->view('attendance/qr_display', compact('session', 'scanUrl', 'checkedIn', 'total', 'settings'));
    }

    /** Student-facing endpoint: scanning the QR hits this URL to self-check-in. */
    public function scan(string $token): void
    {
        if (!Auth::check()) {
            $_SESSION['pending_qr_scan'] = $token;
            $_SESSION['error'] = 'Please log in with your student account to check in.';
            $this->redirect('/login');
        }

        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT s.*, c.name AS class_name, c.arm FROM attendance_sessions s
             JOIN classes c ON c.id = s.class_id WHERE s.token = ?"
        );
        $stmt->execute([$token]);
        $session = $stmt->fetch();

        $settings = $this->settings();

        if (!$session || strtotime($session['expires_at']) < time()) {
            $this->view('attendance/scan_result', [
                'ok' => false, 'message' => 'This QR code has expired. Ask your teacher to generate a new one.', 'settings' => $settings,
            ]);
            return;
        }

        $user = Auth::user();
        if (!in_array('student', $user['roles'] ?? [$user['role'] ?? ''])) {
            $this->view('attendance/scan_result', [
                'ok' => false, 'message' => 'Only students can check in via QR code.', 'settings' => $settings,
            ]);
            return;
        }

        $studentStmt = $db->prepare("SELECT class_id FROM students WHERE user_id = ?");
        $studentStmt->execute([$user['id']]);
        $studentClassId = $studentStmt->fetchColumn();

        if ((int)$studentClassId !== (int)$session['class_id']) {
            $this->view('attendance/scan_result', [
                'ok' => false, 'message' => 'This QR code is for ' . htmlspecialchars($session['class_name'] . ' ' . $session['arm']) . ', which you are not enrolled in.', 'settings' => $settings,
            ]);
            return;
        }

        $db->prepare(
            "INSERT INTO attendance (user_id, class_id, date, status, marked_by)
             VALUES (?,?,?,'present',?)
             ON DUPLICATE KEY UPDATE status='present', marked_by=VALUES(marked_by)"
        )->execute([$user['id'], $session['class_id'], $session['date'], $session['created_by']]);

        $this->view('attendance/scan_result', [
            'ok' => true,
            'message' => 'You\'re marked present for ' . htmlspecialchars($session['class_name'] . ' ' . $session['arm']) . ' — ' . date('d M Y', strtotime($session['date'])) . '.',
            'settings' => $settings,
        ]);
    }

    public function report(): void
    {
        Gate::requireAny('attendance.export', 'super_admin','principal','vice_principal','teacher');
        $db      = \Database::connect();
        $user    = Auth::user();
        $classId = (int)$this->input('class_id');
        $from    = $this->input('from', date('Y-m-01'));
        $to      = $this->input('to',   date('Y-m-d'));
        $sid     = \middleware\Auth::sectionId();

        $isTeacher = in_array('teacher', $user['roles'] ?? [$user['role'] ?? ''])
            && !array_intersect(['super_admin', 'principal', 'vice_principal', 'exams_officer'], $user['roles'] ?? [$user['role'] ?? '']);

        if ($isTeacher) {
            $params = [];
            $q = "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                  JOIN sections s ON s.id=c.section_id
                  JOIN class_subjects cs ON cs.class_id = c.id
                  WHERE cs.teacher_id=?";
            $params[] = $user['id'];
            if ($sid) {
                $q .= " AND c.section_id=?";
                $params[] = $sid;
            }
            $q .= " ORDER BY s.name,c.name";
            $stmt = $db->prepare($q);
            $stmt->execute($params);
            $classes = $stmt->fetchAll();
        } else {
            if ($sid) {
                $stmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
                $stmt->execute([$sid]);
            } else {
                $stmt = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name");
            }
            $classes = $stmt->fetchAll();
        }
        $report   = ($classId) ? (new Attendance)->classReport($classId, $from, $to) : [];
        $settings = $this->settings();
        $this->view('attendance/report', compact('classes','report','classId','from','to','settings'));
    }

}
