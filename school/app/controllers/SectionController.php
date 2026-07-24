<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class SectionController extends \Controller
{
    /** Tables that CASCADE-delete their rows when a section is removed. */
    private const CASCADE_CHECKS = [
        'classes'             => 'classes',
        'subjects'            => 'subjects',
        'grading_scales'      => 'grading scale entries',
        'timetable_templates' => 'timetable template slots',
    ];

    public function index(): void
    {
        Gate::requireAny('sections.manage', 'super_admin', 'proprietor');
        $db = \Database::connect();
        $sections = $db->query(
            "SELECT s.*, u.first_name AS head_first_name, u.last_name AS head_last_name,
                    (SELECT COUNT(*) FROM users WHERE section_id = s.id) AS user_count,
                    (SELECT COUNT(*) FROM classes WHERE section_id = s.id) AS class_count
             FROM sections s
             LEFT JOIN users u ON u.id = s.head_id
             ORDER BY s.name"
        )->fetchAll();
        $staff = $db->query(
            "SELECT id, first_name, last_name FROM users WHERE is_active = 1 ORDER BY first_name"
        )->fetchAll();
        $settings = $this->settings();
        $this->view('settings/sections', compact('sections', 'staff', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('sections.manage', 'super_admin', 'proprietor');
        $db      = \Database::connect();
        $headId  = $this->input('head_id');
        $db->prepare("INSERT INTO sections (name, head_id) VALUES (?,?)")
           ->execute([$this->input('name'), $headId !== '' ? (int)$headId : null]);
        $this->audit('Created section: ' . $this->input('name'), 'sections');
        $_SESSION['success'] = 'Section created.';
        $this->redirect('/settings/sections');
    }

    public function update(int $id): void
    {
        Gate::requireAny('sections.manage', 'super_admin', 'proprietor');
        $db     = \Database::connect();
        $headId = $this->input('head_id');
        $db->prepare("UPDATE sections SET name=?, head_id=? WHERE id=?")
           ->execute([$this->input('name'), $headId !== '' ? (int)$headId : null, $id]);
        $this->audit("Updated section ID {$id}", 'sections');
        $_SESSION['success'] = 'Section updated.';
        $this->redirect('/settings/sections');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('sections.manage', 'super_admin', 'proprietor');
        $db = \Database::connect();

        $blockers = [];
        foreach (self::CASCADE_CHECKS as $table => $label) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE section_id = ?");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $blockers[] = $label;
            }
        }
        // users.section_id is ON DELETE SET NULL (non-destructive), but still worth warning about.
        $userStmt = $db->prepare("SELECT COUNT(*) FROM users WHERE section_id = ?");
        $userStmt->execute([$id]);
        $userCount = (int)$userStmt->fetchColumn();

        if (!empty($blockers)) {
            $_SESSION['error'] = 'Cannot delete: this section still has ' . implode(', ', $blockers)
                . '. Remove or reassign those first.';
            $this->redirect('/settings/sections');
        }
        if ($userCount > 0) {
            $_SESSION['error'] = "Cannot delete: {$userCount} user(s) are still assigned to this section. Reassign them first.";
            $this->redirect('/settings/sections');
        }

        $db->prepare("DELETE FROM sections WHERE id=?")->execute([$id]);
        $this->audit("Deleted section ID {$id}", 'sections');
        $_SESSION['success'] = 'Section deleted.';
        $this->redirect('/settings/sections');
    }
}
