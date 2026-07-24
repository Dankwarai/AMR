<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class ActivityController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('settings.manage_sections', 'super_admin', 'principal', 'proprietor');
        $db = \Database::connect();
        $activities = $db->query(
            "SELECT a.*, s.name AS section_name FROM activities a
             LEFT JOIN sections s ON s.id = a.section_id
             ORDER BY FIELD(a.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), a.start_time"
        )->fetchAll();
        $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
        $settings = $this->settings();
        $this->view('settings/activities', compact('activities', 'sections', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('settings.manage_sections', 'super_admin', 'principal', 'proprietor');
        $db = \Database::connect();
        $sectionId = $this->input('section_id');
        $db->prepare(
            "INSERT INTO activities (section_id, name, day, start_time, end_time, is_recurring) VALUES (?,?,?,?,?,?)"
        )->execute([
            $sectionId !== '' ? (int)$sectionId : null,
            $this->input('name'),
            $this->input('day'),
            $this->input('start_time') ?: null,
            $this->input('end_time') ?: null,
            $this->input('is_recurring') ? 1 : 0,
        ]);
        $this->audit('Created activity: ' . $this->input('name'), 'activities');
        $_SESSION['success'] = 'Activity created.';
        $this->redirect('/settings/activities');
    }

    public function update(int $id): void
    {
        Gate::requireAny('settings.manage_sections', 'super_admin', 'principal', 'proprietor');
        $db = \Database::connect();
        $sectionId = $this->input('section_id');
        $db->prepare(
            "UPDATE activities SET section_id=?, name=?, day=?, start_time=?, end_time=?, is_recurring=? WHERE id=?"
        )->execute([
            $sectionId !== '' ? (int)$sectionId : null,
            $this->input('name'),
            $this->input('day'),
            $this->input('start_time') ?: null,
            $this->input('end_time') ?: null,
            $this->input('is_recurring') ? 1 : 0,
            $id,
        ]);
        $this->audit("Updated activity ID {$id}", 'activities');
        $_SESSION['success'] = 'Activity updated.';
        $this->redirect('/settings/activities');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('settings.manage_sections', 'super_admin', 'principal', 'proprietor');
        \Database::connect()->prepare("DELETE FROM activities WHERE id=?")->execute([$id]);
        $this->audit("Deleted activity ID {$id}", 'activities');
        $_SESSION['success'] = 'Activity deleted.';
        $this->redirect('/settings/activities');
    }
}
