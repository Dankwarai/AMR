<?php
namespace controllers;

use models\ExamSession;
use middleware\Auth;
use helpers\Gate;

class ExamScheduleController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('exams.view', 'super_admin', 'principal', 'exams_officer');
        $db = \Database::connect();
        $sectionId = (int)($this->input('section_id') ?? Auth::sectionId() ?? 0);
        $startDate = $this->input('start_date') ?? date('Y-m-d');
        $endDate = $this->input('end_date') ?? date('Y-m-d', strtotime('+1 month'));

        $calendar = (new ExamSession)->calendar($sectionId, $startDate, $endDate);
        $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();

        $settings = $this->settings();
        $this->view('exam_schedule/index', compact('calendar', 'sections', 'sectionId', 'startDate', 'endDate', 'settings'));
    }

    public function create(int $examId): void
    {
        Gate::requireAny('exams.create', 'super_admin', 'principal', 'exams_officer');
        $exam = (new \models\Exam)->find($examId);
        if (!$exam) $this->redirect('/exams');

        $db = \Database::connect();
        $teachers = $db->query("SELECT u.id, u.first_name, u.last_name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE r.name='teacher' ORDER BY u.first_name")->fetchAll();
        $sessions = (new ExamSession)->forExam($examId);
        $settings = $this->settings();
        $this->view('exam_schedule/form', compact('exam', 'teachers', 'sessions', 'settings'));
    }

    public function store(int $examId): void
    {
        Gate::requireAny('exams.create', 'super_admin', 'principal', 'exams_officer');
        $exam = (new \models\Exam)->find($examId);
        if (!$exam) $this->redirect('/exams');

        $date = $this->input('date');
        $start = $this->input('start_time');
        $end = $this->input('end_time');

        if ((new ExamSession)->hasClash($exam['class_id'], $date, $start, $end)) {
            $_SESSION['error'] = 'Schedule clash detected! This class already has an exam at this time.';
            $this->redirect("/exam-schedule/$examId");
        }

        (new ExamSession)->insert([
            'exam_id' => $examId,
            'date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'invigilator_id' => (int)$this->input('invigilator_id') ?: null,
            'notes' => $this->input('notes'),
        ]);

        $db = \Database::connect();
        $db->prepare("UPDATE exams SET has_schedule = 1 WHERE id = ?")->execute([$examId]);

        $this->audit("Added exam session for exam #$examId", 'exam_schedule');
        $_SESSION['success'] = 'Exam session scheduled.';
        $this->redirect("/exam-schedule/$examId");
    }

    public function delete(int $id): void
    {
        Gate::requireAny('exams.edit', 'super_admin', 'principal', 'exams_officer');
        $session = (new ExamSession)->find($id);
        if ($session) {
            $examId = $session['exam_id'];
            (new ExamSession)->delete($id);

            $remaining = (new ExamSession)->forExam($examId);
            if (empty($remaining)) {
                \Database::connect()->prepare("UPDATE exams SET has_schedule = 0 WHERE id = ?")->execute([$examId]);
            }

            $this->audit("Deleted exam session #$id", 'exam_schedule');
        }
        $_SESSION['success'] = 'Exam session removed.';
        $this->redirect('/exam-schedule');
    }
}
