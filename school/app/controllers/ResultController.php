<?php
namespace controllers;

use models\Result;
use middleware\Auth;
use helpers\Gate;

class ResultController extends \Controller
{
    private function isTeacherOnly(): bool
    {
        $roles = $_SESSION['user']['roles'] ?? [$_SESSION['user']['role'] ?? ''];
        return in_array('teacher', $roles)
            && !array_intersect(['super_admin', 'principal', 'vice_principal', 'exams_officer'], $roles);
    }

    public function index(): void
    {
        Auth::require();
        $db      = \Database::connect();
        $classId = (int)$this->input('class_id');
        $termId  = (int)$this->input('term_id');
        $sid     = \middleware\Auth::sectionId();
        $user    = \middleware\Auth::user();

        if ($this->isTeacherOnly()) {
            $classQ = $sid
                ? "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                   JOIN sections s ON s.id=c.section_id
                   JOIN class_subjects cs ON cs.class_id = c.id
                   WHERE cs.teacher_id = ? AND c.section_id = ?
                   ORDER BY c.name"
                : "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                   JOIN sections s ON s.id=c.section_id
                   JOIN class_subjects cs ON cs.class_id = c.id
                   WHERE cs.teacher_id = ?
                   ORDER BY s.name,c.name";
            $stmt = $db->prepare($classQ);
            $stmt->execute($sid ? [$user['id'], $sid] : [$user['id']]);
        } else {
            $classQ = $sid
                ? "SELECT c.*, s.name AS section_name FROM classes c
                   JOIN sections s ON s.id=c.section_id WHERE c.section_id = ?
                   ORDER BY c.name"
                : "SELECT c.*, s.name AS section_name FROM classes c
                   JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name";
            $stmt = $db->prepare($classQ);
            $stmt->execute($sid ? [$sid] : []);
        }
        $classes  = $stmt->fetchAll();
        $terms    = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();
        $results  = ($classId && $termId) ? (new Result)->forClass($classId, $termId) : [];
        $settings = $this->settings();

        $grouped = [];
        foreach ($results as $r) {
            $grouped[$r['student_id']]['info'] = ['name' => $r['first_name'].' '.$r['last_name'], 'student_id' => $r['student_id'], 'position' => $r['position']];
            $grouped[$r['student_id']]['subjects'][] = $r;
        }

        $gpas = [];
        $classAvgGpa = 'N/A';
        $maxGpa = 'N/A';
        $minGpa = 'N/A';
        if ($classId && $termId) {
            $gpaStmt = $db->prepare("SELECT student_id, gpa FROM cumulative_gpa WHERE term_id = ? AND student_id IN (SELECT id FROM students WHERE class_id = ?)");
            $gpaStmt->execute([$termId, $classId]);
            foreach ($gpaStmt->fetchAll() as $g) {
                $gpas[(int)$g['student_id']] = $g['gpa'];
            }
            if ($gpas) {
                $gpaVals = array_values($gpas);
                $classAvgGpa = round(array_sum($gpaVals) / count($gpaVals), 2);
                $maxGpa = max($gpaVals);
                $minGpa = min($gpaVals);
            }
        }

        $ajax = $this->input('ajax') === '1';
        if ($ajax) {
            $this->viewPartial('results/_table', compact('classes', 'terms', 'grouped', 'classId', 'termId', 'gpas', 'classAvgGpa', 'maxGpa', 'minGpa', 'settings'));
        } else {
            $this->view('results/index', compact('classes', 'terms', 'grouped', 'classId', 'termId', 'gpas', 'classAvgGpa', 'maxGpa', 'minGpa', 'settings'));
        }
    }

    public function enter(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $classId = (int)$this->input('class_id');
        $termId  = (int)$this->input('term_id');

        if (!$classId || !$termId) {
            $_SESSION['error'] = 'Please select a class and term from the Results page.';
            $this->redirect('/results');
        }

        $db       = \Database::connect();

        // Enforce section boundary
        $allowed = Auth::sectionId();
        if ($allowed) {
            $classCheck = $db->prepare("SELECT section_id FROM classes WHERE id=?");
            $classCheck->execute([$classId]);
            if ((int)$classCheck->fetchColumn() !== $allowed) {
                $_SESSION['error'] = 'Access denied to this class.';
                $this->redirect('/results');
            }
        }

        $stmt     = $db->prepare("SELECT st.id, u.first_name, u.last_name FROM students st JOIN users u ON u.id=st.user_id WHERE st.class_id=? ORDER BY u.first_name");
        $stmt->execute([$classId]);
        $students = $stmt->fetchAll();

        $subStmt  = $db->prepare("SELECT s.id, s.name FROM class_subjects cs JOIN subjects s ON s.id=cs.subject_id WHERE cs.class_id=?");
        $subStmt->execute([$classId]);
        $subjects = $subStmt->fetchAll();

        // Existing scores
        $existing = [];
        foreach ((new Result)->forClass($classId, $termId) as $r) {
            $existing[$r['student_id']][$r['subject_id']] = $r;
        }

        $stmt2    = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.id=?");
        $stmt2->execute([$classId]);
        $class    = $stmt2->fetch();

        $stmt3    = $db->prepare("SELECT * FROM terms WHERE id=?");
        $stmt3->execute([$termId]);
        $term     = $stmt3->fetch();

        $settings = $this->settings();

        // Teacher can only enter results for classes they teach
        if ($this->isTeacherOnly()) {
            $ownCheck = $db->prepare("SELECT 1 FROM class_subjects WHERE class_id=? AND teacher_id=? LIMIT 1");
            $ownCheck->execute([$classId, $_SESSION['user']['id']]);
            if (!$ownCheck->fetchColumn()) {
                $_SESSION['error'] = 'You can only enter results for classes you teach.';
                $this->redirect('/results');
            }
        }

        $this->view('results/enter', compact('students', 'subjects', 'existing', 'class', 'term', 'classId', 'termId', 'settings'));
    }

    public function save(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $classId = (int)$_POST['class_id'];
        $termId  = (int)$_POST['term_id'];

        $db    = \Database::connect();

        // Teacher can only save results for classes they teach
        if ($this->isTeacherOnly()) {
            $check = $db->prepare("SELECT 1 FROM class_subjects WHERE class_id=? AND teacher_id=? LIMIT 1");
            $check->execute([$classId, $_SESSION['user']['id']]);
            if (!$check->fetchColumn()) {
                $_SESSION['error'] = 'You can only save results for classes you teach.';
                $this->redirect('/results');
            }
        }

        // Enforce section boundary
        $allowed = Auth::sectionId();
        if ($allowed) {
            $classCheck = $db->prepare("SELECT section_id FROM classes WHERE id=?");
            $classCheck->execute([$classId]);
            if ((int)$classCheck->fetchColumn() !== $allowed) {
                $_SESSION['error'] = 'Access denied to this class.';
                $this->redirect('/results');
            }
        }

        $scale = $db->query("SELECT * FROM grading_scales ORDER BY min_score DESC")->fetchAll();
        $model = new Result;
        $count = 0;

        foreach ($_POST['scores'] ?? [] as $studentId => $subjects) {
            foreach ($subjects as $subjectId => $scores) {
                $ca1   = min((int)($scores['ca1']   ?? 0), 10);
                $ca2   = min((int)($scores['ca2']   ?? 0), 10);
                $asgn  = min((int)($scores['assignment'] ?? 0), 10);
                $mid   = min((int)($scores['midterm'] ?? 0), 10);
                $exam  = min((int)($scores['exam']  ?? 0), 60);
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

        // Compute GPA for all students in this class/term
        $students = \Database::connect()->prepare("SELECT id FROM students WHERE class_id=?");
        $students->execute([$classId]);
        $gpaModel = new \models\CumulativeGpa;
        foreach ($students->fetchAll() as $s) {
            $gpaModel->computeGpa((int)$s['id'], $termId);
        }

        $this->audit("Approved results", 'results', [
            'class_id' => $classId, 'term_id' => $termId
        ]);

        $_SESSION['success'] = 'Results approved and locked. GPA computed.';
        $this->redirect("/results?class_id={$classId}&term_id={$termId}");
    }

    public function saveOne(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal', 'teacher', 'exams_officer');
        if (!$this->isAjax()) { $this->json(['ok' => false, 'error' => 'AJAX only'], 400); }

        $studentId = (int)($_POST['student_id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $classId   = (int)($_POST['class_id']   ?? 0);
        $termId    = (int)($_POST['term_id']     ?? 0);
        if (!$studentId || !$subjectId || !$classId || !$termId) {
            $this->json(['ok' => false, 'error' => 'Missing fields'], 422);
        }

        $db    = \Database::connect();
        $scale = $db->query("SELECT * FROM grading_scales ORDER BY min_score DESC")->fetchAll();
        $model = new Result;

        $ca1   = min((int)($_POST['ca1']        ?? 0), 10);
        $ca2   = min((int)($_POST['ca2']        ?? 0), 10);
        $asgn  = min((int)($_POST['assignment'] ?? 0), 10);
        $mid   = min((int)($_POST['midterm']    ?? 0), 10);
        $exam  = min((int)($_POST['exam']       ?? 0), 60);
        $total = $ca1 + $ca2 + $asgn + $mid + $exam;
        $graded = $scale ? $model->autoGrade($total, $scale) : ['grade' => '', 'remark' => ''];

        $model->upsert([
            'student_id' => $studentId, 'subject_id' => $subjectId,
            'class_id'   => $classId,   'term_id'    => $termId,
            'ca1' => $ca1, 'ca2' => $ca2, 'assignment' => $asgn,
            'midterm' => $mid, 'exam' => $exam,
            'grade'  => $graded['grade'],
            'remark' => $graded['remark'],
        ]);

        $this->json(['ok' => true, 'total' => $total, 'grade' => $graded['grade']]);
    }

    public function approve(): void
    {
        Gate::requireAny('results.approve', 'super_admin', 'principal', 'exams_officer');
        $classId = (int)$this->input('class_id');
        $termId  = (int)$this->input('term_id');

        $db = \Database::connect();

        // Enforce section boundary
        $allowed = Auth::sectionId();
        if ($allowed) {
            $classCheck = $db->prepare("SELECT section_id FROM classes WHERE id=?");
            $classCheck->execute([$classId]);
            if ((int)$classCheck->fetchColumn() !== $allowed) {
                $_SESSION['error'] = 'Access denied to this class.';
                $this->redirect('/results');
            }
        }

        $db->prepare(
            "UPDATE results SET is_approved=1, status='approved', approved_by=? WHERE class_id=? AND term_id=?"
        )->execute([Auth::user()['id'], $classId, $termId]);

        $this->audit("Approved results", 'results', [
            'class_id' => $classId, 'term_id' => $termId
        ]);

        $_SESSION['success'] = 'Results approved and locked.';
        $this->redirect("/results?class_id={$classId}&term_id={$termId}");
    }

    // ── CSV template download ──────────────────────────────────────────────
    public function csvTemplate(int $classId, int $termId): void
    {
        Gate::requireAny('results.export', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $db = \Database::connect();

        $students = $db->prepare("SELECT st.id, u.first_name, u.last_name FROM students st JOIN users u ON u.id=st.user_id WHERE st.class_id=? ORDER BY u.first_name");
        $students->execute([$classId]);
        $students = $students->fetchAll();

        $subjects = $db->prepare("SELECT s.id, s.name FROM class_subjects cs JOIN subjects s ON s.id=cs.subject_id WHERE cs.class_id=?");
        $subjects->execute([$classId]);
        $subjects = $subjects->fetchAll();

        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"AminaRA_scores_class{$classId}_term{$termId}.csv\"");
        $out = fopen('php://output', 'w');

        // Header row: student_id, name, then per-subject columns
        $header = ['student_id', 'student_name'];
        foreach ($subjects as $sub) {
            $n = $sub['name'];
            array_push($header, "{$n}_ca1", "{$n}_ca2", "{$n}_assignment", "{$n}_midterm", "{$n}_exam");
        }
        fputcsv($out, $header);

        foreach ($students as $s) {
            $row = [$s['id'], $s['first_name'] . ' ' . $s['last_name']];
            foreach ($subjects as $sub) $row = array_merge($row, [0, 0, 0, 0, 0]);
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    // ── Upload filled CSV ──────────────────────────────────────────────────
    public function uploadCsv(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $classId = (int)$this->input('class_id');
        $termId  = (int)$this->input('term_id');

        if (empty($_FILES['csv']['tmp_name'])) {
            $_SESSION['error'] = 'No file uploaded.';
            $this->redirect("/results/enter/{$classId}/{$termId}");
        }

        $db    = \Database::connect();
        $scale = $db->query("SELECT * FROM grading_scales ORDER BY min_score DESC")->fetchAll();
        $model = new Result;

        $subjects = $db->prepare("SELECT s.id, s.name FROM class_subjects cs JOIN subjects s ON s.id=cs.subject_id WHERE cs.class_id=?");
        $subjects->execute([$classId]);
        $subjectMap = array_column($subjects->fetchAll(), 'id', 'name'); // name => id

        $handle = fopen($_FILES['csv']['tmp_name'], 'r');
        $headers = fgetcsv($handle); // skip header row

        // Build subject column index map from header
        // Format: SubjectName_ca1, SubjectName_ca2, etc.
        $colMap = []; // index => [subject_name, score_type]
        foreach ($headers as $i => $h) {
            if ($i < 2) continue; // skip student_id, student_name
            if (preg_match('/^(.+)_(ca1|ca2|assignment|midterm|exam)$/', $h, $m)) {
                $colMap[$i] = ['subject' => $m[1], 'type' => $m[2]];
            }
        }

        $saved = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $studentId = (int)($row[0] ?? 0);
            if (!$studentId) continue;

            // Collect scores per subject
            $scores = [];
            foreach ($colMap as $i => $meta) {
                $subId = $subjectMap[$meta['subject']] ?? null;
                if (!$subId) continue;
                $scores[$subId][$meta['type']] = (int)($row[$i] ?? 0);
            }

            foreach ($scores as $subjectId => $s) {
                $ca1   = min($s['ca1']        ?? 0, 10);
                $ca2   = min($s['ca2']        ?? 0, 10);
                $asgn  = min($s['assignment'] ?? 0, 10);
                $mid   = min($s['midterm']    ?? 0, 10);
                $exam  = min($s['exam']       ?? 0, 60);
                $total = $ca1 + $ca2 + $asgn + $mid + $exam;
                $graded = $scale ? $model->autoGrade($total, $scale) : ['grade' => '', 'remark' => ''];

                $model->upsert([
                    'student_id' => $studentId,
                    'subject_id' => $subjectId,
                    'class_id'   => $classId,
                    'term_id'    => $termId,
                    'ca1' => $ca1, 'ca2' => $ca2, 'assignment' => $asgn,
                    'midterm' => $mid, 'exam' => $exam,
                    'grade'  => $graded['grade'],
                    'remark' => $graded['remark'],
                    'status' => 'draft',
                ]);
                $saved++;
            }
        }
        fclose($handle);

        $model->computePositions($classId, $termId);
        
        $this->audit('Uploaded CSV results', 'results', [
            'class_id' => $classId, 'term_id' => $termId, 'records_count' => $saved
        ]);

        $_SESSION['success'] = "CSV imported: {$saved} score(s) saved. Review and push to admin when ready.";
        $this->redirect("/results/enter/{$classId}/{$termId}");
    }

    // ── Push results to admin for approval ────────────────────────────────
    public function pushToAdmin(): void
    {
        Gate::requireAny('results.create', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $classId = (int)$this->input('class_id');
        $termId  = (int)$this->input('term_id');
        \Database::connect()->prepare(
            "UPDATE results SET status='pending_approval', pushed_at=NOW() WHERE class_id=? AND term_id=? AND status='draft'"
        )->execute([$classId, $termId]);
        $_SESSION['success'] = 'Results pushed to admin for approval.';
        $this->redirect("/results?class_id={$classId}&term_id={$termId}");
    }

    public function reportCard(int $studentId, int $termId): void
    {
        Auth::require();
        $user = \middleware\Auth::user();
        $role = $user['role'] ?? '';

        // Ownership enforcement for student and parent roles
        if ($role === 'student') {
            if ((int)($user['student_id'] ?? 0) !== $studentId) {
                http_response_code(403); require APP . '/views/403.php'; exit;
            }
        } elseif ($role === 'parent') {
            $linkedIds = array_column($user['students'] ?? [], 'id');
            if (!in_array($studentId, $linkedIds, true)) {
                http_response_code(403); require APP . '/views/403.php'; exit;
            }
        }

        $db      = \Database::connect();
        $stmt    = $db->prepare("SELECT st.*, u.first_name, u.last_name, u.avatar, c.name AS class_name, sec.name AS section_name FROM students st JOIN users u ON u.id=st.user_id JOIN classes c ON c.id=st.class_id JOIN sections sec ON sec.id=st.section_id WHERE st.id=?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();

        $stmt2   = $db->prepare("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id WHERE t.id=?");
        $stmt2->execute([$termId]);
        $term    = $stmt2->fetch();

        if (!$student || !$term) {
            $this->notFound();
        }

        $results  = (new Result)->forStudent($studentId, $termId);

        $gpaRow = (new \models\CumulativeGpa)->forStudent($studentId);
        $currentGpa = null;
        foreach ($gpaRow as $g) {
            if ((int)$g['term_id'] === $termId) {
                $currentGpa = $g;
                break;
            }
        }
        $affectiveScores = (new \models\AffectiveScore)->forStudent($studentId, $termId);
        $cgpa = (new \models\CumulativeGpa)->computeCgpa($studentId);

        $settings = $this->settings();
        $this->view('results/report_card', compact('student', 'term', 'results', 'currentGpa', 'affectiveScores', 'cgpa', 'settings'));
    }

    public function studentGpa(int $studentId): void
    {
        Auth::require();
        $user = \middleware\Auth::user();
        $role = $user['role'] ?? '';
        if ($role === 'student' && (int)($user['student_id'] ?? 0) !== $studentId) {
            http_response_code(403); require APP . '/views/403.php'; exit;
        }

        $db = \Database::connect();
        $stmt = $db->prepare("SELECT st.*, u.first_name, u.last_name, c.name AS class_name FROM students st JOIN users u ON u.id=st.user_id LEFT JOIN classes c ON c.id=st.class_id WHERE st.id=?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        if (!$student) $this->notFound();

        $gpaHistory = (new \models\CumulativeGpa)->forStudent($studentId);
        $cgpa = (new \models\CumulativeGpa)->computeCgpa($studentId);

        $settings = $this->settings();
        $this->view('results/gpa', compact('student', 'gpaHistory', 'cgpa', 'settings'));
    }
}
