<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class NotificationTemplateController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('system.email_templates', 'super_admin', 'proprietor');
        $templates = \Database::connect()->query(
            "SELECT * FROM notification_templates ORDER BY label"
        )->fetchAll();
        $settings = $this->settings();
        $this->view('settings/notification_templates', compact('templates', 'settings'));
    }

    public function update(int $id): void
    {
        Gate::requireAny('system.email_templates', 'super_admin', 'proprietor');
        \Database::connect()->prepare(
            "UPDATE notification_templates SET title_template=?, body_template=?, is_active=? WHERE id=?"
        )->execute([
            $this->input('title_template'),
            $this->input('body_template'),
            $this->input('is_active') ? 1 : 0,
            $id,
        ]);
        $this->audit("Updated notification template ID {$id}", 'notification_templates');
        $_SESSION['success'] = 'Notification template saved.';
        $this->redirect('/settings/notification-templates');
    }
}
