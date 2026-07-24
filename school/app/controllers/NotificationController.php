<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class NotificationController extends \Controller
{
    public function index(): void
    {
        Auth::require();
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC");
        $stmt->execute([Auth::user()['id']]);
        $notifications = $stmt->fetchAll();
        // Mark all read
        $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([Auth::user()['id']]);
        $settings = $this->settings();
        $this->view('messages/notifications', compact('notifications','settings'));
    }

    public function broadcast(): void
    {
        Gate::requireAny('system.email_templates', 'super_admin','principal');
        $db    = \Database::connect();
        $title = $this->input('title');
        $body  = $this->input('body');
        $role  = $this->input('role');

        $sql    = "SELECT DISTINCT u.id FROM users u LEFT JOIN user_roles ur ON ur.user_id = u.id LEFT JOIN roles r ON r.id = ur.role_id WHERE u.is_active=1";
        $params = [];
        if ($role) { $sql .= " AND r.name=?"; $params[] = $role; }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        $ins = $db->prepare("INSERT INTO notifications (user_id, title, body) VALUES (?,?,?)");
        foreach ($users as $u) {
            $ins->execute([$u['id'], $title, $body]);
        }

        $_SESSION['success'] = 'Announcement sent to ' . count($users) . ' users.';
        $this->redirect('/notifications');
    }

    public function apiList(): void
    {
        Auth::require();
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT id, title, body, is_read, created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([Auth::user()['id']]);
        $this->json($stmt->fetchAll());
    }
}
