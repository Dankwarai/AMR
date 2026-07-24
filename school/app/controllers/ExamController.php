<?php
namespace controllers;

use models\Exam;
use middleware\Auth;
use helpers\Gate;

class ExamController extends \Controller
{
    private function isTeacherOnly(): bool
    {
        $roles = $_SESSION['user']['roles'] ?? [$_SESSION['user']['role'] ?? ''];
        return in_array('teacher', $roles)
            && !array_intersect(['super_admin', 'principal', 'vice_principal', 'exams_officer'], $roles);
    }

    private function ensureTeacherOwnsExam(array $exam): void
    {
        if (!$this->isTeacherOnly()) return;
        $db = \Database::connect();
        $stmt = $db->prepare(
            "SELECT 1 FROM class_subjects WHERE class_id=? AND teacher_id=? LIMIT 1"
        );
        $stmt->execute([$exam['class_id'], $_SESSION['user']['id']]);
        if (!$stmt->fetchColumn()) {
            $_SESSION['error'] = 'You are not assigned to this class.';
            $this->redirect('/exams');
        }
    }
    public function index(): void
    {
        Auth::require();
        $user  = Auth::user();
        $model = new Exam;
        $db    = \Database::connect();

        if (!empty($user['student_id'])) {
            $studentId = (int)$user['student_id'];

            $stmt = $db->prepare("SELECT class_id FROM students WHERE id=?");
            $stmt->execute([$studentId]);
            $classId = $stmt->fetchColumn();
            $exams   = $model->all("e.class_id = ? AND e.is_active = 1", [$classId]);

            // Attach student's own result to each exam
            foreach ($exams as &$e) {
                $e['my_result'] = $model->studentResult($e['id'], $studentId);
            }
            unset($e);
            
            $sections = [];
            $classes  = [];
        } else {
            $where = [];
            $params = [];
            
            $sectionId = (int)($this->input('section_id') ?? 0);
            $classId   = (int)($this->input('class_id') ?? 0);
            
            if ($sectionId > 0) {
                $where[]  = "c.section_id = ?";
                $params[] = $sectionId;
            }
            if ($classId > 0) {
                $where[]  = "e.class_id = ?";
                $params[] = $classId;
            }
            
            $whereClause = implode(' AND ', $where);
            $exams = $model->all($whereClause, $params);
            
            $sid = Auth::sectionId();
            if ($sid) {
                $sections = $db->prepare("SELECT * FROM sections WHERE id=? ORDER BY name");
                $sections->execute([$sid]);
                $sections = $sections->fetchAll();
                $classes  = $db->prepare("SELECT * FROM classes WHERE section_id=? ORDER BY name");
                $classes->execute([$sid]);
                $classes  = $classes->fetchAll();
            } else {
                $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
                $classes  = $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();
            }
        }

        $settings = $this->settings();

        $ajax = $this->input('ajax') === '1';
        if ($ajax) {
            $this->viewPartial('exams/_table', compact('exams', 'sections', 'classes', 'settings'));
        } else {
            $this->view('exams/index', compact('exams', 'sections', 'classes', 'settings'));
        }
    }

    public function create(): void
    {
        Auth::roleOrClassMaster('super_admin','principal','teacher','exams_officer');
        $db       = \Database::connect();
        $user     = Auth::user();
        // Class master only sees their own class
        if (Auth::isClassMaster()) {
            $classId = Auth::classMasterId();
            $classes = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.id=?")->execute([$classId]) ? [] : [];
            $stmt = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.id=?");
            $stmt->execute([$classId]);
            $classes = $stmt->fetchAll();
        } else {
            if ($this->isTeacherOnly()) {
                $teacherId = $user['id'];
                $sid = Auth::sectionId();
                $classes = $db->prepare(
                    "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                     JOIN sections s ON s.id=c.section_id
                     JOIN class_subjects cs ON cs.class_id = c.id
                     WHERE cs.teacher_id=?" . ($sid ? " AND c.section_id=?" : "") . "
                     ORDER BY s.name,c.name"
                );
                $classes->execute($sid ? [$teacherId, $sid] : [$teacherId]);
                $classes = $classes->fetchAll();
                $subjects = $db->prepare(
                    "SELECT DISTINCT s.* FROM subjects s
                     JOIN class_subjects cs ON cs.subject_id = s.id
                     WHERE cs.teacher_id=?" . ($sid ? " AND s.section_id=?" : "") . "
                     ORDER BY s.name"
                );
                $subjects->execute($sid ? [$teacherId, $sid] : [$teacherId]);
                $subjects = $subjects->fetchAll();
            } else {
                $sid = Auth::sectionId();
                if ($sid) {
                    $classes = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
                    $classes->execute([$sid]);
                    $classes = $classes->fetchAll();
                    $subjects = $db->prepare("SELECT * FROM subjects WHERE section_id=? ORDER BY name");
                    $subjects->execute([$sid]);
                    $subjects = $subjects->fetchAll();
                } else {
                    $classes = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name")->fetchAll();
                    $subjects = $db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
                }
            }
        }
        $terms    = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();
        $externalTypes = $db->query("SELECT * FROM external_exam_types WHERE is_active = 1")->fetchAll();
        $settings = $this->settings();
        $this->view('exams/form', compact('classes','subjects','terms','externalTypes','settings'));
    }

    public function store(): void
    {
        Auth::roleOrClassMaster('super_admin','principal','teacher','exams_officer');
        $examType = in_array($this->input('exam_type'), ['cbt','pen_paper']) ? $this->input('exam_type') : 'cbt';
        
        $paperPath = null;
        if ($examType === 'pen_paper' && !empty($_FILES['question_paper']['name'])) {
            $uploadDir = __DIR__ . '/../../public/uploads/exams/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            if (!$this->validateFileSize($_FILES['question_paper'], 20)) {
                $_SESSION['error'] = 'Question paper must not exceed 20 MB.';
                $this->redirect('/exams/create');
            }
            $ext = strtolower(pathinfo($_FILES['question_paper']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf','jpg','jpeg','png'])) {
                $_SESSION['error'] = 'Question paper must be PDF or image.';
                $this->redirect('/exams/create');
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['question_paper']['tmp_name']);
            finfo_close($finfo);
            if (!in_array($mime, ['application/pdf','image/jpeg','image/png'])) {
                $_SESSION['error'] = 'Invalid file type for question paper.';
                $this->redirect('/exams/create');
            }
            $filename = 'exam_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['question_paper']['tmp_name'], $uploadDir . $filename)) {
                $paperPath = 'uploads/exams/' . $filename;
            }
        }

        $externalTypeId = (int)$this->input('external_type_id') ?: null;
        $id = (new Exam)->insert([
            'subject_id' => (int)$this->input('subject_id'),
            'class_id'   => (int)$this->input('class_id'),
            'term_id'    => (int)$this->input('term_id'),
            'title'      => $this->input('title'),
            'exam_type'  => $examType,
            'duration'   => (int)$this->input('duration'),
            'max_score'  => (int)($this->input('max_score') ?? 100),
            'start_at'   => $this->input('start_at') ?: null,
            'question_paper_path' => $paperPath,
            'external_type_id' => $externalTypeId,
            'is_active'  => 0,
            'status'     => 'draft',
        ]);
        
        if ($examType === 'cbt') {
            $_SESSION['success'] = 'Exam created. Add questions now.';
            $this->redirect('/exams/' . $id . '/questions');
        } else {
            $_SESSION['success'] = 'Pen & Paper exam created successfully.';
            $this->redirect('/exams');
        }
    }

    public function edit(int $id): void
    {
        Auth::roleOrClassMaster('super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');

        $db       = \Database::connect();
        if ($this->isTeacherOnly()) {
            $teacherId = $_SESSION['user']['id'];
            $sid = Auth::sectionId();
            $classes = $db->prepare(
                "SELECT DISTINCT c.*, s.name AS section_name FROM classes c
                 JOIN sections s ON s.id=c.section_id
                 JOIN class_subjects cs ON cs.class_id = c.id
                 WHERE cs.teacher_id=?" . ($sid ? " AND c.section_id=?" : "") . "
                 ORDER BY s.name,c.name"
            );
            $classes->execute($sid ? [$teacherId, $sid] : [$teacherId]);
            $classes = $classes->fetchAll();
            $subjects = $db->prepare(
                "SELECT DISTINCT s.* FROM subjects s
                 JOIN class_subjects cs ON cs.subject_id = s.id
                 WHERE cs.teacher_id=?" . ($sid ? " AND s.section_id=?" : "") . "
                 ORDER BY s.name"
            );
            $subjects->execute($sid ? [$teacherId, $sid] : [$teacherId]);
            $subjects = $subjects->fetchAll();
        } else {
            $sid = Auth::sectionId();
            if ($sid) {
                $classes = $db->prepare("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id WHERE c.section_id=? ORDER BY c.name");
                $classes->execute([$sid]);
                $classes = $classes->fetchAll();
                $subjects = $db->prepare("SELECT * FROM subjects WHERE section_id=? ORDER BY name");
                $subjects->execute([$sid]);
                $subjects = $subjects->fetchAll();
            } else {
                $classes  = $db->query("SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id ORDER BY s.name,c.name")->fetchAll();
                $subjects = $db->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
            }
        }
        $terms    = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();
        $externalTypes = $db->query("SELECT * FROM external_exam_types WHERE is_active = 1")->fetchAll();
        $settings = $this->settings();
        $this->view('exams/form', compact('exam','classes','subjects','terms','externalTypes','settings'));
    }

    public function update(int $id): void
    {
        Auth::roleOrClassMaster('super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');

        $data = [
            'subject_id' => (int)$this->input('subject_id'),
            'class_id'   => (int)$this->input('class_id'),
            'term_id'    => (int)$this->input('term_id'),
            'title'      => $this->input('title'),
            'duration'   => (int)$this->input('duration'),
            'start_at'   => $this->input('start_at') ?: null,
        ];

        if ($exam['exam_type'] === 'pen_paper') {
            $data['max_score'] = (int)$this->input('max_score');
            
            if (!empty($_FILES['question_paper']['name'])) {
                $uploadDir = __DIR__ . '/../../public/uploads/exams/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                if (!$this->validateFileSize($_FILES['question_paper'], 20)) {
                    $_SESSION['error'] = 'Question paper must not exceed 20 MB.';
                    $this->redirect('/exams/edit/' . $id);
                }
                $ext = strtolower(pathinfo($_FILES['question_paper']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['pdf','jpg','jpeg','png'])) {
                    $_SESSION['error'] = 'Question paper must be PDF or image.';
                    $this->redirect('/exams/edit/' . $id);
                }
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['question_paper']['tmp_name']);
                finfo_close($finfo);
                if (!in_array($mime, ['application/pdf','image/jpeg','image/png'])) {
                    $_SESSION['error'] = 'Invalid file type for question paper.';
                    $this->redirect('/exams/edit/' . $id);
                }
                $filename = 'exam_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['question_paper']['tmp_name'], $uploadDir . $filename)) {
                    $data['question_paper_path'] = 'uploads/exams/' . $filename;
                    // Delete old file if exists
                    if ($exam['question_paper_path'] && file_exists(__DIR__ . '/../../public/' . $exam['question_paper_path'])) {
                        unlink(__DIR__ . '/../../public/' . $exam['question_paper_path']);
                    }
                }
            }
        }

        $externalTypeId = (int)$this->input('external_type_id') ?: null;
        $data['external_type_id'] = $externalTypeId;

        (new Exam)->update($id, $data);
        $_SESSION['success'] = 'Exam updated successfully.';
        $this->redirect('/exams');
    }

    public function markEntry(int $id): void
    {
        Gate::requireAny('exams.grade', 'super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam || $exam['exam_type'] !== 'pen_paper') $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);

        $db = \Database::connect();
        $stmt = $db->prepare("
            SELECT st.id as student_id, st.student_id as reg_no, u.first_name, u.last_name, er.score
            FROM students st
            JOIN users u ON u.id = st.user_id
            LEFT JOIN exam_results er ON er.exam_id = ? AND er.student_id = st.id
            WHERE st.class_id = ?
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->execute([$id, $exam['class_id']]);
        $students = $stmt->fetchAll();

        $settings = $this->settings();
        $this->view('exams/mark_entry', compact('exam', 'students', 'settings'));
    }

    public function saveMarks(int $id): void
    {
        Gate::requireAny('exams.grade', 'super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam || $exam['exam_type'] !== 'pen_paper') $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);

        $db = \Database::connect();
        $scores = $_POST['scores'] ?? [];
        
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("INSERT INTO exam_results (exam_id, student_id, score) VALUES (?,?,?) 
                                 ON DUPLICATE KEY UPDATE score = VALUES(score)");
            foreach ($scores as $studentId => $score) {
                if ($score === '') continue;
                $scoreValue = min((int)$score, $exam['max_score']);
                $stmt->execute([$id, $studentId, $scoreValue]);
            }
            $db->commit();
            $_SESSION['success'] = 'Marks saved successfully.';
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Exam Save Marks Error: " . $e->getMessage());
            $_SESSION['error'] = 'Failed to save marks. Please try again.';
        }

        $this->redirect('/exams/' . $id . '/mark-entry');
    }

    public function attendanceSheet(int $id): void
    {
        Gate::requireAny('exams.view', 'super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);

        $db = \Database::connect();
        $stmt = $db->prepare("
            SELECT st.student_id as reg_no, u.first_name, u.last_name, u.avatar
            FROM students st
            JOIN users u ON u.id = st.user_id
            WHERE st.class_id = ?
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->execute([$exam['class_id']]);
        $students = $stmt->fetchAll();

        $settings = $this->settings();
        // In a real app, this would be a PDF generation or a clean print view
        // For this demo, we'll use a clean HTML print view
        extract(compact('exam', 'students', 'settings'));
        include __DIR__ . '/../views/exams/attendance_print.php';
    }

    public function questions(int $id): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin','principal','teacher','exams_officer');
        $exam     = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);
        $questions = (new Exam)->questions($id);
        $bankQuestions = (new \models\QuestionBank)->findBySubject($exam['subject_id']);
        $linkedBankIds = array_column((new \models\QuestionBank)->forExam($id), 'id');
        $settings  = $this->settings();
        $this->view('exams/questions', compact('exam','questions','bankQuestions','linkedBankIds','settings'));
    }

    public function addQuestion(int $examId): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin','principal','teacher','exams_officer');

        $exam = (new Exam)->find($examId);
        if (!$exam) $this->redirect('/exams');

        // Teachers may only add questions to exams for their own class
        $user = Auth::user();
        if (in_array('teacher', $user['roles'] ?? []) && !Auth::hasAnyRole('super_admin','principal','exams_officer')) {
            $db = \Database::connect();
            $isTeacher = $db->prepare("SELECT 1 FROM class_subjects WHERE class_id=? AND teacher_id=(SELECT id FROM teachers WHERE user_id=? LIMIT 1) LIMIT 1");
            $isTeacher->execute([$exam['class_id'], $user['id']]);
            if (!$isTeacher->fetchColumn()) {
                $_SESSION['error'] = 'You are not assigned to this class.';
                $this->redirect('/exams');
            }
        }

        $questions = $this->input('question');
        
        if (is_array($questions)) {
            $stmt = \Database::connect()->prepare(
                "INSERT INTO exam_questions (exam_id, question, option_a, option_b, option_c, option_d, answer)
                 VALUES (?,?,?,?,?,?,?)"
            );
            
            $optionsA = $this->input('option_a');
            $optionsB = $this->input('option_b');
            $optionsC = $this->input('option_c');
            $optionsD = $this->input('option_d');
            $answers  = $this->input('answer');
            
            $count = count($questions);
            for ($i = 0; $i < $count; $i++) {
                if (!empty(trim($questions[$i]))) {
                    $stmt->execute([
                        $examId,
                        $questions[$i],
                        $optionsA[$i] ?? '',
                        $optionsB[$i] ?? '',
                        $optionsC[$i] ?? '',
                        $optionsD[$i] ?? '',
                        $answers[$i] ?? 'a'
                    ]);
                }
            }
            $_SESSION['success'] = "$count question(s) added successfully.";
        }
        
        $this->redirect('/exams/' . $examId . '/questions');
    }

    public function deleteQuestion(int $id): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin','principal','teacher','exams_officer');
        $db = \Database::connect();
        $stmt = $db->prepare("SELECT exam_id FROM exam_questions WHERE id=?");
        $stmt->execute([$id]);
        $examId = $stmt->fetchColumn();
        if (!$examId) $this->redirect('/exams');
        if ($this->isTeacherOnly()) {
            $exam = (new Exam)->find($examId);
            $this->ensureTeacherOwnsExam($exam);
        }
        $db->prepare("DELETE FROM exam_questions WHERE id=?")->execute([$id]);
        $this->redirect('/exams/' . $examId . '/questions');
    }

    public function toggleActive(int $id): void
    {
        Gate::requireAny('exams.edit', 'super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);
        (new Exam)->update($id, ['is_active' => $exam['is_active'] ? 0 : 1]);
        $_SESSION['success'] = 'Exam status updated.';
        $this->redirect('/exams');
    }

    public function take(int $id): void
    {
        Gate::requireAny('exams.view', 'student');
        $exam = (new Exam)->find($id);
        if (!$exam || !$exam['is_active']) $this->redirect('/exams');

        // Enforce start_at scheduling
        if (!empty($exam['start_at']) && strtotime($exam['start_at']) > time()) {
            $_SESSION['error'] = 'This exam has not started yet. It starts at ' . date('d M Y H:i', strtotime($exam['start_at'])) . '.';
            $this->redirect('/exams');
        }

        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT id, class_id FROM students WHERE user_id=?");
        $stmt->execute([Auth::user()['id']]);
        $studentRow = $stmt->fetch();
        $studentId  = $studentRow ? (int)$studentRow['id'] : 0;

        // Verify student is enrolled in the exam's class
        if (!$studentRow || (int)$studentRow['class_id'] !== (int)$exam['class_id']) {
            $_SESSION['error'] = 'This exam is not assigned to your class.';
            $this->redirect('/exams');
        }

        // Already submitted?
        if ((new Exam)->studentResult($id, $studentId)) {
            $_SESSION['error'] = 'You have already submitted this exam.';
            $this->redirect('/exams');
        }

        $questions = (new Exam)->questions($id, true); // randomized
        $settings  = $this->settings();
        $this->view('exams/take', compact('exam','questions','studentId','settings'));
    }

    public function submit(int $id): void
    {
        Gate::requireAny('exams.view', 'student');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');

        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT id, class_id FROM students WHERE user_id=?");
        $stmt->execute([Auth::user()['id']]);
        $studentRow = $stmt->fetch();
        $studentId  = $studentRow ? (int)$studentRow['id'] : 0;

        // Verify student is enrolled in the exam's class
        if (!$studentRow || (int)$studentRow['class_id'] !== (int)$exam['class_id']) {
            $_SESSION['error'] = 'This exam is not assigned to your class.';
            $this->redirect('/exams');
        }

        // Already submitted?
        if ((new Exam)->studentResult($id, $studentId)) {
            $this->redirect('/exams');
        }

        $questions = (new Exam)->questions($id);
        $answers   = $_POST['answers'] ?? [];
        $score     = 0;
        foreach ($questions as $q) {
            if (isset($answers[$q['id']]) && $answers[$q['id']] === $q['answer']) {
                $score++;
            }
        }

        $db->prepare(
            "INSERT INTO exam_results (exam_id, student_id, score) VALUES (?,?,?)"
        )->execute([$id, $studentId, $score]);

        if ($exam['external_type_id']) {
            $externalGrade = (new \models\ExternalExamType)->computeExternalGrade($exam['external_type_id'], $score);
            if ($externalGrade) {
                $db->prepare("UPDATE exam_results SET external_grade = ? WHERE exam_id = ? AND student_id = ?")
                    ->execute([$externalGrade['grade'], $id, $studentId]);
            }
        }

        $this->redirect('/exams/' . $id . '/my-result');
    }

    public function myResult(int $id): void
    {
        Gate::requireAny('exams.view', 'student');
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT id FROM students WHERE user_id=?");
        $stmt->execute([Auth::user()['id']]);
        $studentId = (int)$stmt->fetchColumn();

        $exam   = (new Exam)->find($id);
        $result = (new Exam)->studentResult($id, $studentId);
        if (!$exam || !$result) $this->redirect('/exams');

        $questions = (new Exam)->questions($id);
        $answers   = []; // no stored per-question answers — show score summary only
        $settings  = $this->settings();
        $this->view('exams/my_result', compact('exam','result','questions','settings'));
    }

    public function results(int $id): void
    {
        Gate::requireAny('exams.view', 'super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);

        $leaderboard = (new Exam)->leaderboard($id);

        // Check for external grading
        $externalType = null;
        if ($exam['external_type_id']) {
            $externalType = (new \models\ExternalExamType)->find($exam['external_type_id']);
        }
        
        // --- Modern Analytics Section ---
        $scores = array_column($leaderboard, 'score');
        $totalStudents = count($scores);
        $avgScore = $totalStudents ? array_sum($scores) / $totalStudents : 0;
        $maxScore = $exam['exam_type'] === 'cbt' ? (new Exam)->questions($id) : $exam['max_score'];
        if (is_array($maxScore)) $maxScore = count($maxScore);
        
        $passCount = 0;
        foreach ($scores as $s) if ($s >= ($maxScore * 0.4)) $passCount++;
        $passRate = $totalStudents ? ($passCount / $totalStudents) * 100 : 0;
        
        $stats = [
            'avg' => round($avgScore, 1),
            'max' => $scores ? max($scores) : 0,
            'min' => $scores ? min($scores) : 0,
            'pass_rate' => round($passRate, 1),
            'total' => $totalStudents,
            'max_possible' => $maxScore
        ];

        $settings = $this->settings();
        $this->view('exams/results', compact('exam','leaderboard','stats','externalType','settings'));
    }

    public function checkIn(int $id): void
    {
        Gate::requireAny('exams.view', 'super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);

        $db = \Database::connect();
        $stmt = $db->prepare("
            SELECT st.id as student_id, st.student_id as reg_no, u.first_name, u.last_name, u.avatar,
                   ea.status, ea.check_in_time
            FROM students st
            JOIN users u ON u.id = st.user_id
            LEFT JOIN exam_attendance ea ON ea.exam_id = ? AND ea.student_id = st.id
            WHERE st.class_id = ?
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->execute([$id, $exam['class_id']]);
        $students = $stmt->fetchAll();

        $settings = $this->settings();
        $this->view('exams/check_in', compact('exam', 'students', 'settings'));
    }

    public function toggleAttendance(int $id): void
    {
        Gate::requireAny('exams.grade', 'super_admin','principal','teacher','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');
        $this->ensureTeacherOwnsExam($exam);
        $studentId = (int)$this->input('student_id');
        $status    = $this->input('status') ?? 'present';
        
        $db = \Database::connect();
        $db->prepare("
            INSERT INTO exam_attendance (exam_id, student_id, status, check_in_time, recorded_by)
            VALUES (?,?,?, NOW(), ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), check_in_time = NOW(), recorded_by = VALUES(recorded_by)
        ")->execute([$id, $studentId, $status, Auth::user()['id']]);

        if ($this->isAjax()) {
            echo json_encode(['success' => true]);
            exit;
        }
        $this->redirect("/exams/$id/check-in");
    }

    public function pushToTerm(int $id): void
    {
        Gate::requireAny('exams.grade', 'super_admin','principal','exams_officer');
        $exam = (new Exam)->find($id);
        if (!$exam) $this->redirect('/exams');

        $db = \Database::connect();
        // Get all results for this exam
        $stmt = $db->prepare("SELECT student_id, score FROM exam_results WHERE exam_id = ?");
        $stmt->execute([$id]);
        $results = $stmt->fetchAll();

        $db->beginTransaction();
        try {
            $upsertStmt = $db->prepare("
                INSERT INTO results (student_id, subject_id, class_id, term_id, exam, status)
                VALUES (?, ?, ?, ?, ?, 'draft')
                ON DUPLICATE KEY UPDATE exam = VALUES(exam)
            ");

            foreach ($results as $r) {
                $upsertStmt->execute([
                    $r['student_id'],
                    $exam['subject_id'],
                    $exam['class_id'],
                    $exam['term_id'],
                    $r['score']
                ]);
            }
            $db->commit();
            $_SESSION['success'] = count($results) . ' scores pushed to term result sheets.';
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Exam Push to Term Error: " . $e->getMessage());
            $_SESSION['error'] = 'Failed to push scores to term. Please try again.';
        }

        $this->redirect("/exams/$id/results");
    }

    public function examCard(int $id): void
    {
        Gate::requireAny('exams.view', 'student');
        $user  = Auth::user();
        $db    = \Database::connect();

        $stmt = $db->prepare("
            SELECT st.*, u.first_name, u.last_name, u.avatar, c.name as class_name, c.arm
            FROM students st
            JOIN users u ON u.id = st.user_id
            JOIN classes c ON c.id = st.class_id
            WHERE u.id = ?
        ");
        $stmt->execute([$user['id']]);
        $student = $stmt->fetch();

        $exam = (new Exam)->find($id);
        if (!$exam || !$student) $this->redirect('/exams');

        // Verify exam belongs to student's class
        if ((int)$exam['class_id'] !== (int)$student['class_id']) {
            $_SESSION['error'] = 'This exam is not assigned to your class.';
            $this->redirect('/exams');
        }

        $settings = $this->settings();
        $this->view('exams/card', compact('exam', 'student', 'settings'));
    }
}
