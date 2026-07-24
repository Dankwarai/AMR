<?php
namespace controllers;

use middleware\Auth;

class DashboardController extends \Controller
{
    public function index(): void
    {
        Auth::require();
        $role     = Auth::primaryRole();
        $settings = $this->settings();
        $user     = Auth::user();

        // Route to role-specific view
        match (true) {
            $role === 'proprietor'                          => $this->proprietorDashboard($settings, $user),
            in_array($role, ['super_admin', 'principal', 'head_master']) => $this->adminDashboard($role, $settings, $user),
            $role === 'vice_principal' => $this->vicePrincipalDashboard($settings, $user),
            $role === 'exams_officer' => $this->examOfficerDashboard($settings, $user),
            $role === 'teacher'    => $this->teacherDashboard($settings, $user),
            $role === 'accountant' => $this->accountantDashboard($settings, $user),
            $role === 'parent'     => $this->parentDashboard($settings, $user),
            $role === 'student'    => $this->studentDashboard($settings, $user),
            default                => $this->adminDashboard($role, $settings, $user),
        };
    }

    // -------------------------------------------------------
    private function examOfficerDashboard(array $settings, array $user): void
    {
        $db   = \Database::connect();
        $role = 'exams_officer';
        $sid  = \middleware\Auth::sectionId();

        // Get active term
        $term = $db->query("SELECT id FROM terms WHERE is_active = 1 LIMIT 1")->fetch();
        $termId = $term['id'] ?? null;

        // Build conditional params
        $stats = [];
        if ($sid) {
            $s = $db->prepare("SELECT COUNT(*) FROM students WHERE section_id=?");
            $s->execute([$sid]);
            $stats['students'] = $s->fetchColumn();
            $s = $db->prepare("SELECT COUNT(*) FROM classes WHERE section_id=?");
            $s->execute([$sid]);
            $stats['classes'] = $s->fetchColumn();
            $s = $db->prepare("SELECT COUNT(DISTINCT r.class_id) FROM results r JOIN classes c ON c.id=r.class_id WHERE r.status='pending_approval' AND c.section_id=?");
            $s->execute([$sid]);
            $stats['pending_approvals'] = $s->fetchColumn();
            $s = $db->prepare("SELECT COUNT(*) FROM online_registrations WHERE status='new' AND section_id=?");
            $s->execute([$sid]);
            $stats['pending_admissions'] = $s->fetchColumn();
        } else {
            $stats['students'] = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
            $stats['classes'] = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();
            $stats['pending_approvals'] = $db->query("SELECT COUNT(DISTINCT r.class_id) FROM results r JOIN classes c ON c.id=r.class_id WHERE r.status='pending_approval'")->fetchColumn();
            $stats['pending_admissions'] = $db->query("SELECT COUNT(*) FROM online_registrations WHERE status='new'")->fetchColumn();
        }
        $stats['best_student'] = $this->bestStudent($db, $sid);
        $stats['active_exams'] = $db->query("SELECT COUNT(*) FROM exams WHERE is_active = 1")->fetchColumn();

        // Result Entry Progress — single JOIN query instead of per-row correlated subqueries
        $progress = [];
        if ($termId) {
            if ($sid) {
                $pStmt = $db->prepare("
                    SELECT c.name,
                           COUNT(DISTINCT cs.subject_id) AS total_subjects,
                           COUNT(DISTINCT CASE WHEN r.term_id = ? THEN r.subject_id END) AS uploaded_subjects
                    FROM classes c
                    LEFT JOIN class_subjects cs ON cs.class_id = c.id
                    LEFT JOIN results r ON r.class_id = c.id AND r.term_id = ?
                    WHERE c.section_id = ?
                    GROUP BY c.id, c.name
                    ORDER BY c.name
                ");
                $pStmt->execute([$termId, $termId, $sid]);
                $progress = $pStmt->fetchAll();
            } else {
                $pStmt = $db->prepare("
                    SELECT c.name,
                           COUNT(DISTINCT cs.subject_id) AS total_subjects,
                           COUNT(DISTINCT CASE WHEN r.term_id = ? THEN r.subject_id END) AS uploaded_subjects
                    FROM classes c
                    LEFT JOIN class_subjects cs ON cs.class_id = c.id
                    LEFT JOIN results r ON r.class_id = c.id AND r.term_id = ?
                    GROUP BY c.id, c.name
                    ORDER BY c.name
                ");
                $pStmt->execute([$termId, $termId]);
                $progress = $pStmt->fetchAll();
            }
        }

        // Performance chart: average score per term (last 3 terms)
        if ($sid) {
            $perfStmt = $db->prepare("
                SELECT t.name, ROUND(AVG(r.total), 1) AS avg_score
                FROM results r
                JOIN terms t ON t.id = r.term_id
                WHERE r.status = 'approved' AND r.class_id IN (SELECT id FROM classes WHERE section_id = ?)
                GROUP BY t.id ORDER BY t.id DESC LIMIT 3
            ");
            $perfStmt->execute([$sid]);
        } else {
            $perfStmt = $db->prepare("
                SELECT t.name, ROUND(AVG(r.total), 1) AS avg_score
                FROM results r
                JOIN terms t ON t.id = r.term_id
                WHERE r.status = 'approved'
                GROUP BY t.id ORDER BY t.id DESC LIMIT 3
            ");
            $perfStmt->execute();
        }
        $perfData = array_reverse($perfStmt->fetchAll());

        $this->view('dashboard/index', compact('role', 'settings', 'stats', 'user', 'progress', 'perfData'));
    }
    private function proprietorDashboard(array $settings, array $user): void
    {
        $db   = \Database::connect();
        $role = 'proprietor';

        // ── Active term/session ──────────────────────────────
        $termRow = $db->query("
            SELECT t.*, a.name AS session_name
            FROM terms t JOIN academic_sessions a ON a.id = t.session_id
            WHERE t.is_active = 1 LIMIT 1
        ")->fetch();
        $termId = $termRow['id'] ?? null;

        // ── School-wide counts ────────────────────────────────
        $totalStudents  = (int)$db->query("SELECT COUNT(*) FROM students st JOIN users u ON u.id=st.user_id WHERE u.is_active=1")->fetchColumn();
        $totalTeachers  = (int)$db->query("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1")->fetchColumn();
        $totalSections  = (int)$db->query("SELECT COUNT(*) FROM sections")->fetchColumn();
        $totalClasses   = (int)$db->query("SELECT COUNT(*) FROM classes")->fetchColumn();
        $totalStaff     = (int)$db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();

        // ── All-time financial ────────────────────────────────
        $allTimeRevenue = (float)$db->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();
        $termRevenue    = 0.0;
        $termTarget     = 0.0;
        if ($termId) {
            $s = $db->prepare("SELECT COALESCE(SUM(p.amount_paid),0) FROM payments p JOIN fee_structures fs ON fs.id=p.fee_id WHERE fs.term_id=?");
            $s->execute([$termId]);
            $termRevenue = (float)$s->fetchColumn();

            $s = $db->prepare("
                SELECT COALESCE(SUM(vsf.net_amount),0) FROM v_student_fees vsf
                JOIN students st ON st.id=vsf.student_id
                JOIN users u ON u.id=st.user_id
                WHERE vsf.term_id=? AND u.is_active=1
            ");
            $s->execute([$termId]);
            $termTarget = (float)$s->fetchColumn();
        }

        // ── Revenue per term (last 6 terms) ────────────────────
        $revStmt = $db->query("
            SELECT t.name AS term_name, a.name AS session_name,
                   COALESCE(SUM(p.amount_paid),0) AS collected
            FROM terms t
            JOIN academic_sessions a ON a.id=t.session_id
            LEFT JOIN fee_structures fs ON fs.term_id=t.id
            LEFT JOIN payments p ON p.fee_id=fs.id
            GROUP BY t.id ORDER BY t.id DESC LIMIT 6
        ");
        $revByTerm = array_reverse($revStmt->fetchAll());

        // ── Section breakdown ──────────────────────────────────
        $secStmt = $db->query("
            SELECT s.name,
                   COUNT(DISTINCT CASE WHEN u_st.is_active=1 THEN st.id END) AS students,
                   COUNT(DISTINCT CASE WHEN u_tc.is_active=1 THEN tc.id END) AS teachers
            FROM sections s
            LEFT JOIN students st ON st.section_id=s.id
            LEFT JOIN users u_st ON u_st.id=st.user_id
            LEFT JOIN teachers tc ON tc.user_id IN (SELECT id FROM users WHERE section_id=s.id)
            LEFT JOIN users u_tc ON u_tc.id=tc.user_id
            GROUP BY s.id ORDER BY s.name
        ");
        $sectionBreakdown = $secStmt->fetchAll();

        // ── Recent audit trail (last 10 actions) ──────────────
        $auditStmt = $db->query("
            SELECT al.action, al.module, al.created_at,
                   CONCAT(u.first_name,' ',u.last_name) AS actor
            FROM audit_logs al
            LEFT JOIN users u ON u.id=al.user_id
            ORDER BY al.created_at DESC LIMIT 10
        ");
        $auditTrail = $auditStmt->fetchAll();

        // ── Pending items needing owner attention ──────────────
        $pendingApprovals  = (int)$db->query("SELECT COUNT(DISTINCT class_id) FROM results WHERE status='pending_approval'")->fetchColumn();
        $pendingAdmissions = (int)$db->query("SELECT COUNT(*) FROM online_registrations WHERE status='new'")->fetchColumn();

        // ── Best student across whole school ──────────────────
        $bestStudent = $this->bestStudent($db, null);

        $stats = [
            'total_students'    => $totalStudents,
            'total_teachers'    => $totalTeachers,
            'total_sections'    => $totalSections,
            'total_classes'     => $totalClasses,
            'total_staff'       => $totalStaff,
            'all_time_revenue'  => $allTimeRevenue,
            'term_revenue'      => $termRevenue,
            'term_target'       => $termTarget,
            'rev_by_term'       => $revByTerm,
            'section_breakdown' => $sectionBreakdown,
            'audit_trail'       => $auditTrail,
            'pending_approvals' => $pendingApprovals,
            'pending_admissions'=> $pendingAdmissions,
            'best_student'      => $bestStudent,
            'active_term'       => $termRow ?: null,
        ];

        $this->view('dashboard/proprietor', compact('role', 'settings', 'stats', 'user'));
    }

    private function adminDashboard(string $role, array $settings, array $user): void
    {
        $db  = \Database::connect();
        $sid = \middleware\Auth::sectionId();

        // Get active session and term
        $termRow = $db->query("
            SELECT t.*, s.name as session_name 
            FROM terms t 
            JOIN academic_sessions s ON s.id = t.session_id 
            WHERE t.is_active = 1 LIMIT 1
        ")->fetch();
        $termId = $termRow['id'] ?? null;

        $totalExpected = 0;
        $totalCollected = 0;
        $debtProfile = ['cleared' => 0, 'debtors' => 0, 'total_debt' => 0];

        if ($termId) {
            $params = [$termId];
            $sidClause = '';
            if ($sid) { $sidClause = 'AND st.section_id = ?'; $params[] = $sid; }

            $stmt = $db->prepare("
                SELECT SUM(vsf.net_amount)
                FROM v_student_fees vsf
                JOIN students st ON st.id = vsf.student_id
                JOIN users u ON u.id = st.user_id
                WHERE vsf.term_id = ? AND u.is_active = 1 $sidClause
            ");
            $stmt->execute($params);
            $totalExpected = (float)$stmt->fetchColumn();

            $stmt = $db->prepare("
                SELECT SUM(p.amount_paid)
                FROM payments p
                JOIN fee_structures fs ON fs.id = p.fee_id
                JOIN students st ON st.id = p.student_id
                JOIN users u ON u.id = st.user_id
                WHERE fs.term_id = ? AND u.is_active = 1 $sidClause
            ");
            $stmt->execute($params);
            $totalCollected = (float)$stmt->fetchColumn();

            $debtQuery = $db->prepare("
                SELECT st.id, SUM(vsf.net_amount) as expected, SUM(COALESCE(payments.paid, 0)) as paid
                FROM students st
                JOIN users u ON u.id = st.user_id
                JOIN v_student_fees vsf ON vsf.student_id = st.id
                LEFT JOIN (
                    SELECT student_id, fee_id, SUM(amount_paid) as paid
                    FROM payments
                    GROUP BY student_id, fee_id
                ) payments ON payments.student_id = st.id AND payments.fee_id = vsf.fee_id
                WHERE vsf.term_id = ? AND u.is_active = 1 $sidClause
                GROUP BY st.id
            ");
            $debtQuery->execute($params);
            $rows = $debtQuery->fetchAll();
            foreach ($rows as $r) {
                if ($r['paid'] >= $r['expected']) {
                    $debtProfile['cleared']++;
                } else {
                    $debtProfile['debtors']++;
                    $debtProfile['total_debt'] += ($r['expected'] - $r['paid']);
                }
            }
        }

        $assessmentProgress = ['ca1' => 0, 'ca2' => 0, 'exam' => 0, 'total_entries' => 0];
        if ($termId) {
            $params = [$termId];
            $sidClause = '';
            if ($sid) { $sidClause = 'AND c.section_id = ?'; $params[] = $sid; }
            $assess = $db->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN ca1 > 0 THEN 1 ELSE 0 END) as ca1_done,
                    SUM(CASE WHEN ca2 > 0 THEN 1 ELSE 0 END) as ca2_done,
                    SUM(CASE WHEN exam > 0 THEN 1 ELSE 0 END) as exam_done
                FROM results r
                JOIN classes c ON c.id = r.class_id
                WHERE r.term_id = ? $sidClause
            ");
            $assess->execute($params);
            $res = $assess->fetch();
            if ($res && $res['total'] > 0) {
                $assessmentProgress = [
                    'ca1' => round(($res['ca1_done'] / $res['total']) * 100),
                    'ca2' => round(($res['ca2_done'] / $res['total']) * 100),
                    'exam' => round(($res['exam_done'] / $res['total']) * 100),
                    'total_entries' => $res['total']
                ];
            }
        }

        // Enrollment by section
        $enrollSql = "SELECT s.name, COUNT(st.id) as count FROM sections s LEFT JOIN students st ON st.section_id = s.id LEFT JOIN users u ON u.id = st.user_id AND u.is_active = 1";
        $enrollParams = [];
        if ($sid) { $enrollSql .= " WHERE s.id = ?"; $enrollParams[] = $sid; }
        $enrollSql .= " GROUP BY s.id, s.name";
        $enrollStmt = $db->prepare($enrollSql);
        $enrollStmt->execute($enrollParams);
        $enrollment = $enrollStmt->fetchAll(\PDO::FETCH_KEY_PAIR);

        // Dashboard counts using prepared statements
        $counts = [];

        $s = $db->prepare("SELECT COUNT(*) FROM students st JOIN users u ON u.id=st.user_id WHERE u.is_active=1" . ($sid ? " AND st.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $counts['students'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM classes" . ($sid ? " WHERE section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $counts['classes'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1" . ($sid ? " AND u.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $counts['teachers'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM users u WHERE u.is_active=1" . ($sid ? " AND u.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $counts['total_users'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(DISTINCT r.class_id) FROM results r JOIN classes c ON c.id=r.class_id WHERE r.status='pending_approval'" . ($sid ? " AND c.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $counts['pending_approvals'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM online_registrations WHERE status='new'" . ($sid ? " AND section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $counts['pending_admissions'] = $s->fetchColumn();

        // Best Students per Class
        $bestPerClassSql = "
            SELECT u.first_name, u.last_name, AVG(r.total) AS avg_total, c.name AS class_name, c.arm
            FROM results r
            JOIN students st ON st.id = r.student_id
            JOIN users u     ON u.id  = st.user_id
            JOIN classes c   ON c.id  = st.class_id
            WHERE r.status = 'approved' AND u.is_active = 1";
        $bestParams = [];
        if ($sid) { $bestPerClassSql .= " AND c.section_id=?"; $bestParams[] = $sid; }
        $bestPerClassSql .= "
            GROUP BY r.class_id, r.student_id
            HAVING avg_total = (
                SELECT MAX(inner_avg)
                FROM (
                    SELECT AVG(total) AS inner_avg
                    FROM results r2 JOIN students st2 ON st2.id=r2.student_id JOIN users u2 ON u2.id=st2.user_id
                    WHERE r2.status = 'approved' AND r2.class_id = r.class_id AND u2.is_active = 1
                    GROUP BY r2.student_id
                ) AS sub
            )
            ORDER BY c.name";
        $bestPerClassStmt = $db->prepare($bestPerClassSql);
        $bestPerClassStmt->execute($bestParams);
        $bestPerClass = $bestPerClassStmt->fetchAll();

        $stats = [
            'students'           => array_sum($enrollment),
            'enrollment'         => $enrollment,
            'teachers'           => (int)$counts['teachers'],
            'total_users'        => (int)$counts['total_users'],
            'classes'            => (int)$counts['classes'],
            'payments'           => $totalCollected,
            'total_expected'     => $totalExpected,
            'pending_approvals'  => (int)$counts['pending_approvals'],
            'pending_admissions' => (int)($counts['pending_admissions'] ?? 0),
            'best_student'       => $this->bestStudent($db, $sid),
            'best_per_class'     => $bestPerClass,
            'debt_profile'       => $debtProfile,
            'assessment_progress'=> $assessmentProgress,
            'active_term'        => $termRow ?: null
        ];
        $this->view('dashboard/index', compact('role', 'settings', 'stats', 'user'));
    }

    private function vicePrincipalDashboard(array $settings, array $user): void
    {
        $db   = \Database::connect();
        $sid  = \middleware\Auth::sectionId();
        $role = 'vice_principal';

        // Attendance today
        $attendParams = [];
        $attendJoin = '';
        $attendWhere = '';
        if ($sid) {
            $attendJoin = 'JOIN students st ON st.user_id=a.user_id';
            $attendWhere = 'st.section_id=? AND ';
            $attendParams[] = $sid;
        }

        $s = $db->prepare("SELECT COUNT(*) FROM attendance a JOIN users u ON u.id=a.user_id $attendJoin WHERE $attendWhere u.is_active=1 AND a.date=CURDATE() AND a.status='present'");
        $s->execute($attendParams);
        $presentToday = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM attendance a JOIN users u ON u.id=a.user_id $attendJoin WHERE $attendWhere u.is_active=1 AND a.date=CURDATE() AND a.status='absent'");
        $s->execute($attendParams);
        $absentToday = $s->fetchColumn();

        $stats = [];
        $s = $db->prepare("SELECT COUNT(*) FROM students st JOIN users u ON u.id=st.user_id WHERE u.is_active=1" . ($sid ? " AND st.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['students'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1" . ($sid ? " AND u.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['teachers'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM classes" . ($sid ? " WHERE section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['classes'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM assignments" . ($sid ? " WHERE class_id IN (SELECT id FROM classes WHERE section_id=?)" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['assignments'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM online_registrations WHERE status='new'" . ($sid ? " AND section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['pending_admissions'] = $s->fetchColumn();

        // Attendance last 7 days
        $trendSql = "SELECT a.date, SUM(a.status='present') AS present, SUM(a.status='absent') AS absent FROM attendance a";
        $trendParams = [];
        if ($sid) {
            $trendSql .= " JOIN students st ON st.user_id=a.user_id WHERE st.section_id=? AND";
            $trendParams[] = $sid;
        } else {
            $trendSql .= " WHERE";
        }
        $trendSql .= " a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY a.date ORDER BY a.date";
        $trendStmt = $db->prepare($trendSql);
        $trendStmt->execute($trendParams);
        $attendanceTrend = $trendStmt->fetchAll();

        // Pending assignments
        $pendSql = "SELECT a.title, c.name AS class_name, u.first_name, u.last_name, COUNT(sub.id) AS submissions FROM assignments a JOIN classes c ON c.id=a.class_id JOIN users u ON u.id=a.teacher_id LEFT JOIN assignment_submissions sub ON sub.assignment_id=a.id AND sub.score IS NULL WHERE a.due_date >= CURDATE()";
        $pendParams = [];
        if ($sid) { $pendSql .= " AND c.section_id=?"; $pendParams[] = $sid; }
        $pendSql .= " GROUP BY a.id ORDER BY a.due_date LIMIT 5";
        $pendStmt = $db->prepare($pendSql);
        $pendStmt->execute($pendParams);
        $pendingAssignments = $pendStmt->fetchAll();

        $this->view('dashboard/index', compact('role', 'settings', 'stats', 'user', 'presentToday', 'absentToday', 'attendanceTrend', 'pendingAssignments'));
    }

    private function teacherDashboard(array $settings, array $user): void
    {
        $db   = \Database::connect();
        $uid  = (int)$user['id'];
        $role = 'teacher';

        // Active term
        $termRow = $db->query(
            "SELECT t.id, t.name, t.start_date, t.end_date, a.name AS session_name
             FROM terms t JOIN academic_sessions a ON a.id=t.session_id
             WHERE t.is_active=1 LIMIT 1"
        )->fetch();
        $termId = $termRow['id'] ?? null;

        // Subjects taught per class (with class name and student count)
        $classStmt = $db->prepare(
            "SELECT c.id AS class_id, CONCAT(c.name,' ',c.arm) AS class_name,
                    GROUP_CONCAT(DISTINCT sub.name ORDER BY sub.name SEPARATOR ', ') AS subjects,
                    COUNT(DISTINCT cs.subject_id) AS subject_count,
                    (SELECT COUNT(*) FROM students WHERE class_id=c.id) AS student_count
             FROM class_subjects cs
             JOIN classes c   ON c.id  = cs.class_id
             JOIN subjects sub ON sub.id = cs.subject_id
             WHERE cs.teacher_id=?
             GROUP BY c.id ORDER BY c.name, c.arm"
        );
        $classStmt->execute([$uid]);
        $myClasses = $classStmt->fetchAll();

        // Total counts
        $classCount   = count($myClasses);
        $subjectCount = array_sum(array_column($myClasses, 'subject_count'));

        // Assignments: total + pending submission count
        $aStmt = $db->prepare("SELECT COUNT(*) FROM assignments WHERE teacher_id=?");
        $aStmt->execute([$uid]);
        $assignmentCount = (int)$aStmt->fetchColumn();

        // Pending score entries: my subjects this term where results not yet entered
        $pendingScores = 0;
        if ($termId) {
            $pStmt = $db->prepare(
                "SELECT COUNT(*) FROM (
                    SELECT cs.class_id, cs.subject_id
                    FROM class_subjects cs
                    WHERE cs.teacher_id=?
                    AND NOT EXISTS (
                        SELECT 1 FROM results r
                        WHERE r.class_id=cs.class_id AND r.subject_id=cs.subject_id AND r.term_id=?
                    )
                ) x"
            );
            $pStmt->execute([$uid, $termId]);
            $pendingScores = (int)$pStmt->fetchColumn();
        }

        // Class master of
        $cmStmt = $db->prepare("SELECT CONCAT(c.name,' ',c.arm) FROM classes c WHERE c.class_master_id=? LIMIT 1");
        $cmStmt->execute([$uid]);
        $classMasterOf = $cmStmt->fetchColumn() ?: null;

        // Recent student submissions (ungraded, most recent first)
        $subStmt = $db->prepare(
            "SELECT asub.submitted_at, asub.score, a.title AS assignment_title,
                    CONCAT(u.first_name,' ',u.last_name) AS student_name,
                    CONCAT(c.name,' ',c.arm) AS class_name
             FROM assignment_submissions asub
             JOIN assignments a ON a.id = asub.assignment_id
             JOIN students st   ON st.id = asub.student_id
             JOIN users u       ON u.id  = st.user_id
             JOIN classes c     ON c.id  = a.class_id
             WHERE a.teacher_id=?
             ORDER BY asub.submitted_at DESC LIMIT 8"
        );
        $subStmt->execute([$uid]);
        $recentSubmissions = $subStmt->fetchAll();

        // Ungraded submission count
        $ugStmt = $db->prepare(
            "SELECT COUNT(*) FROM assignment_submissions asub
             JOIN assignments a ON a.id=asub.assignment_id
             WHERE a.teacher_id=? AND asub.score IS NULL"
        );
        $ugStmt->execute([$uid]);
        $ungradedCount = (int)$ugStmt->fetchColumn();

        // Upcoming assignment deadlines (due soonest, not yet due)
        $upStmt = $db->prepare(
            "SELECT a.id, a.title, a.due_date, CONCAT(c.name,' ',c.arm) AS class_name,
                    sub.name AS subject_name,
                    COUNT(asub.id) AS submission_count,
                    (SELECT COUNT(*) FROM students WHERE class_id=a.class_id) AS expected_count
             FROM assignments a
             JOIN classes c   ON c.id  = a.class_id
             JOIN subjects sub ON sub.id = a.subject_id
             LEFT JOIN assignment_submissions asub ON asub.assignment_id=a.id
             WHERE a.teacher_id=? AND a.due_date >= CURDATE()
             GROUP BY a.id ORDER BY a.due_date ASC LIMIT 5"
        );
        $upStmt->execute([$uid]);
        $upcomingAssignments = $upStmt->fetchAll();

        // Result entry progress per class for this term
        $resultProgress = [];
        if ($termId && $myClasses) {
            $classIds = array_column($myClasses, 'class_id');
            $placeholders = implode(',', array_fill(0, count($classIds), '?'));
            $rpStmt = $db->prepare(
                "SELECT cs.class_id, CONCAT(c.name,' ',c.arm) AS class_name,
                        COUNT(DISTINCT cs.subject_id) AS total_subjects,
                        COUNT(DISTINCT CASE WHEN r.term_id=? THEN r.subject_id END) AS entered_subjects
                 FROM class_subjects cs
                 JOIN classes c ON c.id=cs.class_id
                 LEFT JOIN results r ON r.class_id=cs.class_id AND r.subject_id=cs.subject_id AND r.term_id=?
                 WHERE cs.teacher_id=? AND cs.class_id IN ($placeholders)
                 GROUP BY cs.class_id ORDER BY c.name"
            );
            $rpStmt->execute(array_merge([$termId, $termId, $uid], $classIds));
            $resultProgress = $rpStmt->fetchAll();
        }

        $stats = [
            'classes'         => $classCount,
            'subjects'        => $subjectCount,
            'assignments'     => $assignmentCount,
            'ungraded'        => $ungradedCount,
            'pending_scores'  => $pendingScores,
            'class_master_of' => $classMasterOf,
        ];

        $this->view('dashboard/teacher', compact(
            'role', 'settings', 'stats', 'user',
            'myClasses', 'recentSubmissions', 'upcomingAssignments', 'resultProgress',
            'termRow', 'ungradedCount'
        ));
    }

    private function accountantDashboard(array $settings, array $user): void
    {
        $db   = \Database::connect();
        $role = 'accountant';
        $sid  = Auth::sectionId();

        // Active term
        $termRow = $db->query(
            "SELECT t.id, t.name, t.start_date, t.end_date, a.name AS session_name
             FROM terms t JOIN academic_sessions a ON a.id=t.session_id
             WHERE t.is_active=1 LIMIT 1"
        )->fetch();
        $termId = $termRow['id'] ?? null;

        // Current term collection vs target
        $termCollected = 0.0;
        $termTarget    = 0.0;
        $debtorsCount  = 0;
        $totalDebt     = 0.0;
        $clearedCount  = 0;

        if ($termId) {
            $s = $db->prepare(
                "SELECT COALESCE(SUM(p.amount_paid),0) FROM payments p
                 JOIN fee_structures fs ON fs.id=p.fee_id
                 JOIN classes c ON c.id=fs.class_id" . ($sid ? " WHERE c.section_id=? AND fs.term_id=?" : " WHERE fs.term_id=?")
            );
            $sid ? $s->execute([$sid, $termId]) : $s->execute([$termId]);
            $termCollected = (float)$s->fetchColumn();

            $s = $db->prepare(
                "SELECT COALESCE(SUM(vsf.net_amount),0) FROM v_student_fees vsf
                 JOIN students st ON st.id=vsf.student_id
                 JOIN users u ON u.id=st.user_id
                 JOIN classes c ON c.id=st.class_id" . ($sid ? " WHERE c.section_id=? AND vsf.term_id=? AND u.is_active=1" : " WHERE vsf.term_id=? AND u.is_active=1")
            );
            $sid ? $s->execute([$sid, $termId]) : $s->execute([$termId]);
            $termTarget = (float)$s->fetchColumn();

            // Debtor analysis
            $dStmt = $db->prepare(
                "SELECT st.id,
                        SUM(vsf.net_amount) AS expected,
                        COALESCE(SUM(paid.amt),0) AS paid_amt
                 FROM students st
                 JOIN users u ON u.id=st.user_id AND u.is_active=1
                 JOIN classes c ON c.id=st.class_id
                 JOIN v_student_fees vsf ON vsf.student_id=st.id AND vsf.term_id=?
                 LEFT JOIN (
                     SELECT student_id, fee_id, SUM(amount_paid) AS amt
                     FROM payments GROUP BY student_id, fee_id
                 ) paid ON paid.student_id=st.id AND paid.fee_id=vsf.fee_id"
                . ($sid ? " WHERE c.section_id=?" : "")
                . " GROUP BY st.id"
            );
            $params = [$termId];
            if ($sid) $params[] = $sid;
            $dStmt->execute($params);
            foreach ($dStmt->fetchAll() as $row) {
                if ((float)$row['paid_amt'] >= (float)$row['expected']) {
                    $clearedCount++;
                } else {
                    $debtorsCount++;
                    $totalDebt += ($row['expected'] - $row['paid_amt']);
                }
            }
        }

        // Monthly collection this year
        $monthlyStmt = $db->prepare(
            "SELECT DATE_FORMAT(p.payment_date,'%b') AS month,
                    MONTH(p.payment_date) AS month_num,
                    COALESCE(SUM(p.amount_paid),0) AS collected
             FROM payments p
             JOIN students st ON st.id=p.student_id
             JOIN classes c ON c.id=st.class_id" . ($sid ? " WHERE c.section_id=? AND YEAR(p.payment_date)=YEAR(CURDATE())" : " WHERE YEAR(p.payment_date)=YEAR(CURDATE())")
            . " GROUP BY MONTH(p.payment_date), DATE_FORMAT(p.payment_date,'%b') ORDER BY month_num"
        );
        $sid ? $monthlyStmt->execute([$sid]) : $monthlyStmt->execute();
        $monthlyData = $monthlyStmt->fetchAll();

        // Recent payments (last 10)
        $recentStmt = $db->prepare(
            "SELECT p.id, p.receipt_no, p.amount_paid, p.payment_date, p.payment_method,
                    CONCAT(u.first_name,' ',u.last_name) AS student_name,
                    CONCAT(c.name,' ',c.arm) AS class_name,
                    fs.category
             FROM payments p
             JOIN students st ON st.id=p.student_id
             JOIN users u ON u.id=st.user_id
             JOIN classes c ON c.id=st.class_id
             JOIN fee_structures fs ON fs.id=p.fee_id"
            . ($sid ? " WHERE c.section_id=?" : "")
            . " ORDER BY p.created_at DESC LIMIT 10"
        );
        $sid ? $recentStmt->execute([$sid]) : $recentStmt->execute();
        $recentPayments = $recentStmt->fetchAll();

        // Top debtors list (highest balance first)
        $topDebtors = [];
        if ($termId) {
            $tdStmt = $db->prepare(
                "SELECT CONCAT(u.first_name,' ',u.last_name) AS student_name,
                        CONCAT(c.name,' ',c.arm) AS class_name,
                        SUM(vsf.net_amount) AS expected,
                        COALESCE(SUM(paid.amt),0) AS paid_amt,
                        SUM(vsf.net_amount) - COALESCE(SUM(paid.amt),0) AS balance
                 FROM students st
                 JOIN users u ON u.id=st.user_id AND u.is_active=1
                 JOIN classes c ON c.id=st.class_id
                 JOIN v_student_fees vsf ON vsf.student_id=st.id AND vsf.term_id=?
                 LEFT JOIN (
                     SELECT student_id, fee_id, SUM(amount_paid) AS amt
                     FROM payments GROUP BY student_id, fee_id
                 ) paid ON paid.student_id=st.id AND paid.fee_id=vsf.fee_id"
                . ($sid ? " WHERE c.section_id=?" : "")
                . " GROUP BY st.id HAVING balance>0
                 ORDER BY balance DESC LIMIT 8"
            );
            $params = [$termId];
            if ($sid) $params[] = $sid;
            $tdStmt->execute($params);
            $topDebtors = $tdStmt->fetchAll();
        }

        // All-time totals
        if ($sid) {
            $allStmt = $db->prepare("SELECT COALESCE(SUM(p.amount_paid),0) FROM payments p JOIN students st ON st.id=p.student_id JOIN classes c ON c.id=st.class_id WHERE c.section_id=?");
            $allStmt->execute([$sid]);
            $allTimeCollected = (float)$allStmt->fetchColumn();
            $invStmt = $db->prepare("SELECT COUNT(*) FROM payments p JOIN students st ON st.id=p.student_id JOIN classes c ON c.id=st.class_id WHERE c.section_id=?");
            $invStmt->execute([$sid]);
            $invoiceCount = (int)$invStmt->fetchColumn();
        } else {
            $allTimeCollected = (float)$db->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();
            $invoiceCount     = (int)$db->query("SELECT COUNT(*) FROM payments")->fetchColumn();
        }

        $collectionRate = $termTarget > 0 ? round($termCollected / $termTarget * 100, 1) : 0;

        // Ledger-based net income (all-time)
        $niStmt = $db->prepare(
            "SELECT coa.type, SUM(jl.debit) AS d, SUM(jl.credit) AS c
             FROM journal_lines jl
             JOIN journal_entries je ON je.id = jl.journal_entry_id
             JOIN chart_of_accounts coa ON coa.id = jl.account_id
             WHERE coa.type IN ('income','expense')"
            . ($sid ? " AND je.section_id=?" : "")
            . " GROUP BY coa.type"
        );
        $sid ? $niStmt->execute([$sid]) : $niStmt->execute();
        $ledgerIncome = $ledgerExpense = 0.0;
        foreach ($niStmt->fetchAll() as $row) {
            if ($row['type'] === 'income')  $ledgerIncome  = (float)$row['c'];
            if ($row['type'] === 'expense') $ledgerExpense = (float)$row['d'];
        }
        $netIncome = $ledgerIncome - $ledgerExpense;

        $stats = [
            'term_collected'  => $termCollected,
            'term_target'     => $termTarget,
            'collection_rate' => $collectionRate,
            'debtors'         => $debtorsCount,
            'total_debt'      => $totalDebt,
            'cleared'         => $clearedCount,
            'all_time'        => $allTimeCollected,
            'invoices'        => $invoiceCount,
            'net_income'      => $netIncome,
        ];

        $this->view('dashboard/accountant', compact(
            'role', 'settings', 'stats', 'user',
            'recentPayments', 'monthlyData', 'topDebtors', 'termRow'
        ));
    }

    private function parentDashboard(array $settings, array $user): void
    {
        $db        = \Database::connect();
        $studentId = $user['student_id'] ?? null;

        // Resolve student_id if not in session (parent has own user account)
        if (!$studentId) {
            $s = $db->prepare(
                "SELECT st.id FROM students st
                 JOIN student_parents sp ON sp.student_id = st.id
                 JOIN parents p ON p.id = sp.parent_id
                 WHERE p.user_id = ? LIMIT 1"
            );
            $s->execute([$user['id']]);
            $studentId = $s->fetchColumn() ?: null;
        }

        $child = null;
        if ($studentId) {
            $s = $db->prepare(
                "SELECT u.first_name, u.last_name, st.id AS student_id, st.class_id,
                        c.name AS class_name, c.arm
                 FROM students st
                 JOIN users u ON u.id = st.user_id
                 JOIN classes c ON c.id = st.class_id
                 WHERE st.id = ? LIMIT 1"
            );
            $s->execute([$studentId]);
            $child = $s->fetch() ?: null;
        }

        // Active term
        $term = $db->query("SELECT id FROM terms WHERE is_active=1 LIMIT 1")->fetch();
        $currentTermId = $term['id'] ?? null;

        $results = $payments = $fees = $attendance = [];

        if ($child && $currentTermId) {
            // Results
            $s = $db->prepare(
                "SELECT r.*, sub.name AS subject_name
                 FROM results r JOIN subjects sub ON sub.id = r.subject_id
                 WHERE r.student_id=? AND r.term_id=? ORDER BY sub.name"
            );
            $s->execute([$studentId, $currentTermId]);
            $results = $s->fetchAll();

            // Attendance (this term)
            $termRow = $db->prepare("SELECT start_date, end_date FROM terms WHERE id=?");
            $termRow->execute([$currentTermId]);
            $termDates = $termRow->fetch();
            if ($termDates) {
                $s = $db->prepare(
                    "SELECT date, status FROM attendance
                     WHERE user_id=(SELECT user_id FROM students WHERE id=?)
                     AND date BETWEEN ? AND ?
                     ORDER BY date ASC"
                );
                $s->execute([$studentId, $termDates['start_date'], $termDates['end_date']]);
                $attendance = $s->fetchAll();
            }

            // Fees (net of adjustments for this child)
            $s = $db->prepare(
                "SELECT fee_id AS id, category, net_amount AS amount, term_id, class_id
                 FROM v_student_fees WHERE student_id=? AND term_id=?"
            );
            $s->execute([$studentId, $currentTermId]);
            $fees = $s->fetchAll();

            // Payments
            $s = $db->prepare(
                "SELECT p.*, fs.category, p.payment_method
                 FROM payments p
                 JOIN fee_structures fs ON fs.id = p.fee_id
                 WHERE p.student_id=?
                 ORDER BY p.payment_date DESC"
            );
            $s->execute([$studentId]);
            $payments = $s->fetchAll();
        }

        // Group attendance records by calendar month for the parent dashboard
        $attendanceByMonth = [];
        foreach ($attendance as $a) {
            $key = date('F Y', strtotime($a['date']));
            $attendanceByMonth[$key][] = $a;
        }

        // Subject count from class_subjects (not from results, which may be empty)
        $subjectCount = 0;
        if ($child) {
            $subStmt = $db->prepare("SELECT COUNT(*) FROM class_subjects WHERE class_id=?");
            $subStmt->execute([$child['class_id']]);
            $subjectCount = (int)$subStmt->fetchColumn();
        }

        $timetable = $assignments = [];
        if ($child) {
            $s = $db->prepare(
                "SELECT t.day, t.start_time, t.end_time, sub.name AS subject_name
                 FROM timetable t JOIN subjects sub ON sub.id=t.subject_id
                 WHERE t.class_id=?
                 ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.start_time"
            );
            $s->execute([$child['class_id']]);
            $timetable = $s->fetchAll();

            $s = $db->prepare(
                "SELECT a.title, a.due_date, sub.name AS subject_name
                 FROM assignments a JOIN subjects sub ON sub.id=a.subject_id
                 WHERE a.class_id=? AND a.due_date >= CURDATE()
                 ORDER BY a.due_date LIMIT 10"
            );
            $s->execute([$child['class_id']]);
            $assignments = $s->fetchAll();
        }

        $this->view('parent/dashboard', compact(
            'child', 'results', 'attendance', 'attendanceByMonth', 'fees', 'payments', 'timetable', 'assignments', 'settings', 'currentTermId', 'user', 'subjectCount'
        ));
    }

    private function studentDashboard(array $settings, array $user): void
    {
        $db   = \Database::connect();
        $uid  = (int)$user['id'];
        $role = 'student';

        // Student record + active term
        $stStmt = $db->prepare(
            "SELECT s.*, c.name AS class_name, c.arm, sec.name AS section_name,
                    t.id AS term_id, t.name AS term_name, t.start_date AS term_start, t.end_date AS term_end,
                    sess.name AS session_name
             FROM students s
             LEFT JOIN classes c   ON c.id  = s.class_id
             LEFT JOIN sections sec ON sec.id = s.section_id
             LEFT JOIN terms t     ON t.is_active = 1
             LEFT JOIN academic_sessions sess ON sess.id = t.session_id
             WHERE s.user_id = ? LIMIT 1"
        );
        $stStmt->execute([$uid]);
        $student = $stStmt->fetch() ?: [];

        $classId = (int)($student['class_id'] ?? 0);
        $stId    = (int)($student['id']       ?? 0);
        $termId  = (int)($student['term_id']  ?? 0);

        // Subjects count
        $subCount = 0;
        if ($classId) {
            $s = $db->prepare("SELECT COUNT(*) FROM class_subjects WHERE class_id=?");
            $s->execute([$classId]);
            $subCount = (int)$s->fetchColumn();
        }

        // Assignments: total + pending (not yet submitted)
        $assTotal = 0; $assPending = 0;
        if ($classId && $stId) {
            $s = $db->prepare("SELECT COUNT(*) FROM assignments WHERE class_id=?");
            $s->execute([$classId]);
            $assTotal = (int)$s->fetchColumn();

            $s = $db->prepare(
                "SELECT COUNT(*) FROM assignments a
                 WHERE a.class_id=? AND a.id NOT IN
                   (SELECT assignment_id FROM assignment_submissions WHERE student_id=?)"
            );
            $s->execute([$classId, $stId]);
            $assPending = (int)$s->fetchColumn();
        }

        // Attendance this term
        $attPresent = 0; $attAbsent = 0; $attLate = 0;
        $dateFrom = $student['term_start'] ?? null;
        $dateTo   = $student['term_end']   ?? null;
        if ($uid) {
            $sql = "SELECT status, COUNT(*) AS cnt FROM attendance WHERE user_id=?";
            $params = [$uid];
            if ($dateFrom) { $sql .= " AND date >= ?"; $params[] = $dateFrom; }
            if ($dateTo)   { $sql .= " AND date <= IFNULL(?,CURDATE())"; $params[] = $dateTo; }
            $sql .= " GROUP BY status";
            $s = $db->prepare($sql);
            $s->execute($params);
            foreach ($s->fetchAll() as $row) {
                if ($row['status'] === 'present') $attPresent = (int)$row['cnt'];
                elseif ($row['status'] === 'absent') $attAbsent = (int)$row['cnt'];
                elseif ($row['status'] === 'late')   $attLate   = (int)$row['cnt'];
            }
        }
        $attTotal = $attPresent + $attAbsent + $attLate;
        $attRate  = $attTotal > 0 ? round($attPresent / $attTotal * 100) : null;

        // Average score from approved results this term
        $avgScore = null; $resultCount = 0;
        if ($stId && $termId) {
            $s = $db->prepare(
                "SELECT AVG(total) AS avg_score, COUNT(*) AS cnt
                 FROM results WHERE student_id=? AND term_id=? AND status='approved'"
            );
            $s->execute([$stId, $termId]);
            $row = $s->fetch();
            if ($row && (int)$row['cnt'] > 0) {
                $avgScore    = round((float)$row['avg_score'], 1);
                $resultCount = (int)$row['cnt'];
            }
        }

        // Per-subject results this term (for table)
        $recentResults = [];
        if ($stId && $termId) {
            $s = $db->prepare(
                "SELECT r.total, r.grade, r.remark, r.position, sub.name AS subject_name
                 FROM results r
                 JOIN subjects sub ON sub.id = r.subject_id
                 WHERE r.student_id=? AND r.term_id=?
                 ORDER BY r.total DESC LIMIT 8"
            );
            $s->execute([$stId, $termId]);
            $recentResults = $s->fetchAll();
        }

        // Active CBT exams for this class
        $activeExams = [];
        if ($classId) {
            $s = $db->prepare(
                "SELECT e.id, e.title, e.duration, sub.name AS subject_name
                 FROM exams e
                 JOIN subjects sub ON sub.id = e.subject_id
                 WHERE e.class_id=? AND e.is_active=1"
            );
            $s->execute([$classId]);
            $activeExams = $s->fetchAll();
        }

        // Upcoming assignments (pending, with due date soonest first)
        $upcomingAssignments = [];
        if ($classId && $stId) {
            $s = $db->prepare(
                "SELECT a.id, a.title, a.due_date, a.max_score, sub.name AS subject_name
                 FROM assignments a
                 JOIN subjects sub ON sub.id = a.subject_id
                 WHERE a.class_id=? AND a.id NOT IN
                   (SELECT assignment_id FROM assignment_submissions WHERE student_id=?)
                 ORDER BY a.due_date ASC LIMIT 5"
            );
            $s->execute([$classId, $stId]);
            $upcomingAssignments = $s->fetchAll();
        }

        // Fee balance this term
        $feeTotal = 0; $feePaid = 0;
        if ($stId && $classId && $termId) {
            $s = $db->prepare("SELECT COALESCE(SUM(net_amount),0) FROM v_student_fees WHERE student_id=? AND term_id=?");
            $s->execute([$stId, $termId]);
            $feeTotal = (float)$s->fetchColumn();

            $s = $db->prepare(
                "SELECT COALESCE(SUM(p.amount_paid),0) FROM payments p
                 JOIN fee_structures fs ON fs.id=p.fee_id
                 WHERE p.student_id=? AND fs.term_id=?"
            );
            $s->execute([$stId, $termId]);
            $feePaid = (float)$s->fetchColumn();
        }

        $stats = [
            'subjects'    => $subCount,
            'assignments' => $assTotal,
            'ass_pending' => $assPending,
            'att_rate'    => $attRate,
            'avg_score'   => $avgScore,
            'active_exams'=> count($activeExams),
            'fee_total'   => $feeTotal,
            'fee_paid'    => $feePaid,
        ];

        $this->view('dashboard/student', compact(
            'role', 'settings', 'stats', 'user', 'student',
            'recentResults', 'activeExams', 'upcomingAssignments',
            'attPresent', 'attAbsent', 'attLate', 'attRate'
        ));
    }

    // -------------------------------------------------------
    private function bestStudent(\PDO $db, ?int $sectionId = null): ?string
    {
        $sql = "SELECT u.first_name, u.last_name, AVG(r.total) AS avg_total, c.name, c.arm FROM results r JOIN students st ON st.id = r.student_id JOIN users u ON u.id = st.user_id JOIN classes c ON c.id = st.class_id WHERE r.status = 'approved'";
        $params = [];
        if ($sectionId) { $sql .= " AND c.section_id=?"; $params[] = $sectionId; }
        $sql .= " GROUP BY r.student_id, u.first_name, u.last_name, c.name, c.arm ORDER BY avg_total DESC LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ? $row['first_name'] . ' ' . $row['last_name'] . ' (' . $row['name'] . ' ' . $row['arm'] . ')' : null;
    }

    public function setSection(): void
    {
        Auth::require();
        $sid = (int)$this->input('section_id');
        if ($sid === 0) {
            unset($_SESSION['active_section_id']);
        } else {
            $_SESSION['active_section_id'] = $sid;
        }
        $this->redirect($this->input('redirect', '/dashboard'));
    }
}
