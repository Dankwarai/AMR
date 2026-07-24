<?php
namespace controllers;

use models\QuestionBank;
use middleware\Auth;
use helpers\Gate;

class QuestionBankController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $db = \Database::connect();
        $sectionId = Auth::sectionId();
        $user = Auth::user();

        $isTeacher = in_array('teacher', $user['roles'] ?? [$user['role'] ?? ''])
            && !array_intersect(['super_admin', 'principal', 'vice_principal', 'exams_officer'], $user['roles'] ?? [$user['role'] ?? '']);

        if ($isTeacher) {
            $subjects = $db->prepare(
                "SELECT DISTINCT s.*, sec.name AS section_name FROM subjects s
                 JOIN sections sec ON sec.id = s.section_id
                 JOIN class_subjects cs ON cs.subject_id = s.id
                 WHERE cs.teacher_id=?" . ($sectionId ? " AND s.section_id=?" : "") . "
                 ORDER BY s.name"
            );
            $subjects->execute($sectionId ? [$user['id'], $sectionId] : [$user['id']]);
            $subjects = $subjects->fetchAll();
        } else {
            $where = '';
            $params = [];
            if ($sectionId) {
                $where = 's.section_id = ?';
                $params[] = $sectionId;
            }
            $subjects = $db->prepare(
                "SELECT s.*, sec.name AS section_name FROM subjects s
                 JOIN sections sec ON sec.id = s.section_id"
                . ($where ? " WHERE $where" : '') . " ORDER BY s.name"
            );
            $subjects->execute($params);
            $subjects = $subjects->fetchAll();
        }

        $selectedSubject = (int)($this->input('subject_id') ?? 0);
        $selectedDifficulty = $this->input('difficulty') ?? '';

        $questions = [];
        if ($selectedSubject) {
            $qModel = new QuestionBank;
            $questions = $qModel->findBySubject($selectedSubject, $selectedDifficulty);
        }

        $settings = $this->settings();
        $this->view('question_bank/index', compact('subjects', 'selectedSubject', 'selectedDifficulty', 'questions', 'settings'));
    }

    public function create(): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $db = \Database::connect();
        $sectionId = Auth::sectionId();
        $user = Auth::user();

        $isTeacher = in_array('teacher', $user['roles'] ?? [$user['role'] ?? ''])
            && !array_intersect(['super_admin', 'principal', 'vice_principal', 'exams_officer'], $user['roles'] ?? [$user['role'] ?? '']);

        if ($isTeacher) {
            $subjects = $db->prepare(
                "SELECT DISTINCT s.* FROM subjects s
                 JOIN class_subjects cs ON cs.subject_id = s.id
                 WHERE cs.teacher_id=?" . ($sectionId ? " AND s.section_id=?" : "") . "
                 ORDER BY s.name"
            );
            $subjects->execute($sectionId ? [$user['id'], $sectionId] : [$user['id']]);
            $subjects = $subjects->fetchAll();
        } else {
            $where = $sectionId ? 'WHERE section_id = ?' : '';
            $params = $sectionId ? [$sectionId] : [];
            $subjects = $db->prepare("SELECT * FROM subjects $where ORDER BY name");
            $subjects->execute($params);
            $subjects = $subjects->fetchAll();
        }

        $settings = $this->settings();
        $this->view('question_bank/form', compact('subjects', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $model = new QuestionBank;
        $questions = $this->input('question');
        $count = 0;

        if (is_array($questions)) {
            $optionsA = $this->input('option_a');
            $optionsB = $this->input('option_b');
            $optionsC = $this->input('option_c');
            $optionsD = $this->input('option_d');
            $answers = $this->input('answer');
            $difficulties = $this->input('difficulty');
            $topics = $this->input('topic');

            for ($i = 0; $i < count($questions); $i++) {
                if (!empty(trim($questions[$i]))) {
                    $model->insert([
                        'subject_id' => (int)$this->input('subject_id'),
                        'topic' => $topics[$i] ?? '',
                        'difficulty' => in_array($difficulties[$i] ?? '', ['easy', 'medium', 'hard']) ? $difficulties[$i] : 'medium',
                        'question' => $questions[$i],
                        'option_a' => $optionsA[$i] ?? '',
                        'option_b' => $optionsB[$i] ?? '',
                        'option_c' => $optionsC[$i] ?? '',
                        'option_d' => $optionsD[$i] ?? '',
                        'answer' => $answers[$i] ?? 'a',
                        'created_by' => Auth::user()['id'],
                    ]);
                    $count++;
                }
            }
        }

        $this->audit("Added $count question(s) to bank", 'question_bank', ['subject_id' => $this->input('subject_id'), 'count' => $count]);
        $_SESSION['success'] = "$count question(s) added to bank.";
        $this->redirect('/question-bank?subject_id=' . (int)$this->input('subject_id'));
    }

    public function delete(int $id): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $q = (new QuestionBank)->find($id);
        if ($q) {
            (new QuestionBank)->delete($id);
            $this->audit("Deleted question #$id from bank", 'question_bank');
        }
        $_SESSION['success'] = 'Question deleted.';
        $this->redirect('/question-bank?subject_id=' . ($q['subject_id'] ?? 0));
    }

    public function importToExam(int $examId): void
    {
        Gate::requireAny('exams.manage_questions', 'super_admin', 'principal', 'teacher', 'exams_officer');
        $exam = (new \models\Exam)->find($examId);
        if (!$exam) $this->redirect('/exams');

        $questionIds = $this->input('question_ids') ?? [];
        if (is_array($questionIds) && count($questionIds)) {
            $qModel = new QuestionBank;
            $qModel->linkToExam($examId, array_map('intval', $questionIds));
            $_SESSION['success'] = count($questionIds) . ' question(s) imported from bank.';
        } else {
            $_SESSION['error'] = 'No questions selected.';
        }

        $this->redirect('/exams/' . $examId . '/questions');
    }
}
