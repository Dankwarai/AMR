<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;
use helpers\Mailer;

class EmailController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('settings.view', 'super_admin', 'principal');
        $db = \Database::connect();

        // Stats
        $stats = $db->query("
            SELECT
                COUNT(*) as total,
                SUM(status='sent') as sent,
                SUM(status='failed') as failed,
                SUM(type='draft') as drafts,
                SUM(recipient_count) as total_recipients
            FROM email_logs
        ")->fetch();

        // Filters
        $status = $_GET['status'] ?? '';
        $type   = $_GET['type']   ?? '';
        $search = trim($_GET['q'] ?? '');

        $where = ['1=1'];
        $params = [];
        if ($status) { $where[] = 'e.status = ?'; $params[] = $status; }
        if ($type)   { $where[] = 'e.type = ?';   $params[] = $type; }
        if ($search) { $where[] = '(e.subject LIKE ? OR e.recipient_email LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

        $sql = "SELECT e.*, u.first_name, u.last_name
                FROM email_logs e
                LEFT JOIN users u ON u.id = e.sender_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY e.sent_at DESC
                LIMIT 100";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $emails = $stmt->fetchAll();

        $settings = $this->settings();
        $this->view('emails/index', compact('emails', 'stats', 'settings'));
    }

    public function compose(): void
    {
        Gate::requireAny('settings.view', 'super_admin', 'principal');
        $db = \Database::connect();

        $roles   = $db->query("SELECT id, display_name FROM roles WHERE is_active=1 ORDER BY display_name")->fetchAll();
        $classes = $db->query("SELECT id, name, arm FROM classes ORDER BY name, arm")->fetchAll();

        // Load draft if editing
        $draft = null;
        if (!empty($_GET['draft'])) {
            $stmt = $db->prepare("SELECT * FROM email_logs WHERE id=? AND type='draft'");
            $stmt->execute([(int)$_GET['draft']]);
            $draft = $stmt->fetch();
        }

        $settings = $this->settings();
        $this->view('emails/compose', compact('roles', 'classes', 'draft', 'settings'));
    }

    public function send(): void
    {
        Gate::requireAny('settings.view', 'super_admin', 'principal');

        $recipientType = $this->input('recipient_type');
        $subject       = trim($this->input('subject'));
        $message       = $_POST['body'] ?? '';
        $action        = $this->input('action', 'send'); // send or draft
        $senderId      = Auth::user()['id'];
        $db            = \Database::connect();

        // Save as draft
        if ($action === 'draft') {
            $db->prepare("INSERT INTO email_logs (sender_id, recipient_email, subject, body, status, recipient_type, type) VALUES (?,?,?,?,?,?,?)")
               ->execute([$senderId, $this->input('email') ?: '', $subject, $message, 'sent', $recipientType, 'draft']);
            $_SESSION['success'] = 'Draft saved.';
            $this->redirect('/emails');
        }

        // Resolve recipients
        $recipients = $this->resolveRecipients($db, $recipientType);

        if (empty($recipients)) {
            $_SESSION['error'] = 'No valid recipients found.';
            $this->redirect('/emails/compose');
        }

        $successCount = 0;
        $failCount    = 0;
        $total        = count($recipients);

        foreach ($recipients as $email) {
            if (empty(trim($email))) continue;
            $status = Mailer::send($email, $subject, $message) ? 'sent' : 'failed';
            $db->prepare("INSERT INTO email_logs (sender_id, recipient_email, subject, body, status, recipient_type, recipient_count, type) VALUES (?,?,?,?,?,?,?,?)")
               ->execute([$senderId, $email, $subject, $message, $status, $recipientType, $total, 'sent']);
            $status === 'sent' ? $successCount++ : $failCount++;
        }

        $_SESSION['success'] = "Sent: {$successCount}" . ($failCount ? ", Failed: {$failCount}" : '') . " — Email broadcast complete.";
        $this->redirect('/emails');
    }

    public function resend(int $id): void
    {
        Gate::requireAny('settings.view', 'super_admin', 'principal');
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT * FROM email_logs WHERE id=?");
        $stmt->execute([$id]);
        $log  = $stmt->fetch();

        if (!$log) {
            $_SESSION['error'] = 'Email not found.';
            $this->redirect('/emails');
        }

        $ok = Mailer::send($log['recipient_email'], $log['subject'], $log['body']);
        $db->prepare("INSERT INTO email_logs (sender_id, recipient_email, subject, body, status, recipient_type, type) VALUES (?,?,?,?,?,?,?)")
           ->execute([Auth::user()['id'], $log['recipient_email'], $log['subject'], $log['body'], $ok ? 'sent' : 'failed', $log['recipient_type'], 'sent']);

        $_SESSION[$ok ? 'success' : 'error'] = $ok ? 'Email resent successfully.' : 'Resend failed. Check SMTP settings.';
        $this->redirect('/emails');
    }

    public function delete(int $id): void
    {
        Gate::requireAny('settings.view', 'super_admin', 'principal');
        $db = \Database::connect();
        $db->prepare("DELETE FROM email_logs WHERE id=?")->execute([$id]);
        $_SESSION['success'] = 'Email log deleted.';
        $this->redirect('/emails');
    }

    public function preview(int $id): void
    {
        Gate::requireAny('settings.view', 'super_admin', 'principal');
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT e.*, u.first_name, u.last_name FROM email_logs e LEFT JOIN users u ON u.id=e.sender_id WHERE e.id=?");
        $stmt->execute([$id]);
        $email = $stmt->fetch();
        if (!$email) { $_SESSION['error'] = 'Not found.'; $this->redirect('/emails'); }
        $this->json($email);
    }

    private function resolveRecipients(\PDO $db, string $type): array
    {
        switch ($type) {
            case 'individual':
                $email = trim($this->input('email'));
                return $email ? [$email] : [];

            case 'role':
                $roleId = (int)$this->input('role_id');
                $stmt   = $db->prepare("SELECT email FROM users WHERE role_id=? AND is_active=1 AND email IS NOT NULL AND email != ''");
                $stmt->execute([$roleId]);
                return $stmt->fetchAll(\PDO::FETCH_COLUMN);

            case 'class':
                $classId = (int)$this->input('class_id');
                $stmt    = $db->prepare("SELECT u.email FROM users u JOIN students st ON st.user_id=u.id WHERE st.class_id=? AND u.is_active=1 AND u.email IS NOT NULL AND u.email != ''");
                $stmt->execute([$classId]);
                return $stmt->fetchAll(\PDO::FETCH_COLUMN);

            case 'all':
                return $db->query("SELECT email FROM users WHERE is_active=1 AND email IS NOT NULL AND email != ''")->fetchAll(\PDO::FETCH_COLUMN);

            default:
                return [];
        }
    }
}
