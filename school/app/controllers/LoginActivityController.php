<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class LoginActivityController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('system.activity_log', 'super_admin', 'proprietor');
        $db = \Database::connect();

        $search = trim($this->input('search', ''));
        $page   = max(1, (int)$this->input('page', 1));
        $perPage = 50;
        $offset  = ($page - 1) * $perPage;

        $where  = "al.module = 'auth' AND al.action IN ('login','logout')";
        $params = [];
        if ($search !== '') {
            $where .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR al.ip_address LIKE ?)";
            $like   = "%$search%";
            $params = [$like, $like, $like, $like];
        }

        $stmt = $db->prepare(
            "SELECT al.action, al.ip_address, al.created_at,
                    u.id AS user_id, u.first_name, u.last_name, u.email
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE {$where}
             ORDER BY al.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $logins = $stmt->fetchAll();

        $countStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id WHERE {$where}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Exclude 2FA-code rate-limit entries (identifier "2fa:{user_id}") — those are a
        // different failure mode (wrong TOTP/recovery code, not wrong password).
        $failed = $db->query(
            "SELECT ip_address, identifier, attempted_at FROM login_attempts
             WHERE identifier NOT LIKE '2fa:%' ORDER BY attempted_at DESC LIMIT 50"
        )->fetchAll();

        $settings = $this->settings();
        $this->view('settings/login_activity', compact('logins', 'failed', 'search', 'page', 'perPage', 'total', 'settings'));
    }
}
