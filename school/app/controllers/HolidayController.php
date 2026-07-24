<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class HolidayController extends \Controller
{
    public function index(): void
    {
        Auth::require();
        $db   = \Database::connect();
        $month = $this->input('month', date('m'));
        $year  = $this->input('year', date('Y'));

        $holidays = $db->prepare(
            "SELECT h.*, s.name AS section_name
             FROM holidays h
             LEFT JOIN sections s ON s.id = h.section_id
             WHERE MONTH(h.date) = ? AND YEAR(h.date) = ?
             ORDER BY h.date"
        );
        $holidays->execute([$month, $year]);
        $holidays = $holidays->fetchAll();

        $sections = $db->query("SELECT id, name FROM sections ORDER BY name")->fetchAll();

        $termsStmt = $db->prepare(
            "SELECT t.id, t.name, t.start_date, t.end_date, a.name AS session_name
             FROM terms t
             JOIN academic_sessions a ON a.id = t.session_id
             WHERE (YEAR(t.start_date) = ? OR YEAR(t.end_date) = ?)
             ORDER BY t.start_date"
        );
        $termsStmt->execute([$year, $year]);
        $terms = $termsStmt->fetchAll();

        $examSessions = $db->prepare(
            "SELECT es.date, e.name AS exam_name
             FROM exam_sessions es
             JOIN exams e ON e.id = es.exam_id
             WHERE YEAR(es.date) = ? AND MONTH(es.date) = ?
             ORDER BY es.date"
        );
        $examSessions->execute([$year, $month]);
        $examSessions = $examSessions->fetchAll();

        $firstDay = mktime(0, 0, 0, (int)$month, 1, (int)$year);
        $daysInMonth = (int)date('t', $firstDay);
        $startDow = (int)date('w', $firstDay);

        $settings = $this->settings();
        $this->view('holidays/index', compact(
            'holidays', 'sections', 'terms', 'examSessions',
            'month', 'year', 'firstDay', 'daysInMonth', 'startDow', 'settings'
        ));
    }

    public function all(): void
    {
        Auth::require();
        $db   = \Database::connect();
        $year = $this->input('year', date('Y'));
        $holidays = $db->prepare(
            "SELECT h.*, s.name AS section_name
             FROM holidays h
             LEFT JOIN sections s ON s.id = h.section_id
             WHERE YEAR(h.date) = ?
             ORDER BY h.date"
        );
        $holidays->execute([$year]);
        $holidays = $holidays->fetchAll();
        $settings = $this->settings();
        $this->view('holidays/all', compact('holidays', 'year', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'principal');
        $db = \Database::connect();
        $db->prepare(
            "INSERT INTO holidays (section_id, name, date, is_recurring) VALUES (?,?,?,?)"
        )->execute([
            $this->input('section_id') ?: null,
            $this->input('name'),
            $this->input('date'),
            (int)(bool)$this->input('is_recurring'),
        ]);
        $_SESSION['success'] = 'Holiday added.';
        $this->redirect('/holidays');
    }

    public function update(int $id): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'principal');
        $db = \Database::connect();
        $db->prepare(
            "UPDATE holidays SET section_id=?, name=?, date=?, is_recurring=? WHERE id=?"
        )->execute([
            $this->input('section_id') ?: null,
            $this->input('name'),
            $this->input('date'),
            (int)(bool)$this->input('is_recurring'),
            $id,
        ]);
        $_SESSION['success'] = 'Holiday updated.';
        $this->redirect('/holidays');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'principal');
        \Database::connect()->prepare("DELETE FROM holidays WHERE id=?")->execute([$id]);
        $_SESSION['success'] = 'Holiday deleted.';
        $this->redirect('/holidays');
    }
}
