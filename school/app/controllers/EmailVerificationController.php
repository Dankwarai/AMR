<?php
namespace controllers;

use middleware\Auth;
use helpers\Mailer;

class EmailVerificationController extends \Controller
{
    public function verify(): void
    {
        $token = $this->input('token') ?? '';
        $hash  = hash('sha256', $token);
        $db    = \Database::connect();

        $stmt = $db->prepare(
            "SELECT ev.*, u.email FROM email_verifications ev
             JOIN users u ON u.id = ev.user_id
             WHERE ev.token_hash = ? AND ev.expires_at > NOW()"
        );
        $stmt->execute([$hash]);
        $row = $stmt->fetch();

        if (!$row) {
            $_SESSION['error'] = 'That verification link is invalid or has expired.';
            $this->redirect(Auth::check() ? '/profile' : '/login');
        }

        $db->prepare("UPDATE users SET email_verified_at = NOW() WHERE id = ?")->execute([$row['user_id']]);
        $db->prepare("DELETE FROM email_verifications WHERE user_id = ?")->execute([$row['user_id']]);

        $_SESSION['success'] = 'Your email address has been verified.';
        $this->redirect(Auth::check() ? '/profile' : '/login');
    }

    public function resend(): void
    {
        Auth::require();
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT id, email, email_verified_at FROM users WHERE id = ?");
        $stmt->execute([Auth::user()['id']]);
        $user = $stmt->fetch();

        if (!empty($user['email_verified_at'])) {
            $_SESSION['success'] = 'Your email is already verified.';
            $this->redirect('/profile');
        }

        self::sendVerificationEmail((int)$user['id'], $user['email'])
            ? $_SESSION['success'] = 'Verification email sent. Please check your inbox.'
            : $_SESSION['error']   = 'Could not send the verification email. Please try again later.';

        $this->redirect('/profile');
    }

    /**
     * Issues a fresh verification token and emails the link. Called on new
     * account creation (models\User::createWithRole()) and from resend().
     * Best-effort: returns false on mail failure but never throws.
     */
    public static function sendVerificationEmail(int $userId, string $email): bool
    {
        try {
            $db    = \Database::connect();
            $token = bin2hex(random_bytes(32));

            $db->prepare("DELETE FROM email_verifications WHERE user_id = ?")->execute([$userId]);
            $db->prepare(
                "INSERT INTO email_verifications (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 24 HOUR))"
            )->execute([$userId, hash('sha256', $token)]);

            $settings = self::fetchSettings();
            $schoolName = $settings['school_name'] ?? APP_NAME;
            $link = APP_URL . '/verify-email?token=' . $token;

            $body = "Hi,<br><br>Please confirm your email address for <strong>" . htmlspecialchars($schoolName) . "</strong> by clicking the link below:"
                . "<br><br><a href=\"{$link}\">{$link}</a>"
                . "<br><br>This link expires in 24 hours. If you didn't request this, you can ignore this email.";

            $sent = Mailer::send($email, 'Verify your email address', $body);

            $db->prepare(
                "INSERT INTO email_logs (sender_id, recipient_email, subject, body, status, recipient_type, type) VALUES (NULL,?,?,?,?,?,?)"
            )->execute([$email, 'Verify your email address', $body, $sent ? 'sent' : 'failed', 'individual', 'sent']);

            return $sent;
        } catch (\Throwable $e) {
            error_log('sendVerificationEmail failed: ' . $e->getMessage());
            return false;
        }
    }

    private static function fetchSettings(): array
    {
        $rows = \Database::connect()->query("SELECT `key`, `value` FROM system_settings")->fetchAll();
        return array_column($rows, 'value', 'key');
    }
}
