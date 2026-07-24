<?php
namespace controllers;

use models\User;
use middleware\Auth;

class AuthController extends \Controller
{
    public function loginPage(): void
    {
        if (Auth::check()) $this->redirect('/dashboard');
        $settings = $this->settings();
        require APP . '/views/auth/login.php';
    }

    public function login(): void
    {
        $identifier = $this->input('email');
        $password   = $_POST['password'] ?? '';
        $ip         = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db         = \Database::connect();

        // Auto-create login_attempts table if missing
        $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            identifier VARCHAR(255) NOT NULL,
            attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ip_identifier (ip_address, identifier),
            INDEX idx_attempted_at (attempted_at)
        )");

        // Rate limit: 5 attempts per 15 minutes per IP+identifier
        $attemptStmt = $db->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = ? AND identifier = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
        );
        $attemptStmt->execute([$ip, $identifier]);
        if ((int)$attemptStmt->fetchColumn() >= 5) {
            $_SESSION['error'] = 'Too many login attempts. Please try again in 15 minutes.';
            $this->redirect('/login');
        }

        $user = (new User)->findByIdentifier($identifier);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $db->prepare("INSERT INTO login_attempts (ip_address, identifier) VALUES (?,?)")
               ->execute([$ip, $identifier]);
            $_SESSION['error'] = 'Invalid email/ID or password.';
            $this->redirect('/login');
        }

        if (!$user['is_active']) {
            $_SESSION['error'] = 'Your account is inactive or pending approval. Please contact the administrator.';
            $this->redirect('/login');
        }

        // Password verified — clear failed attempts regardless of whether 2FA follows.
        $db->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND identifier = ?")
           ->execute([$ip, $identifier]);

        if (!empty($user['totp_enabled'])) {
            $_SESSION['2fa_pending'] = [
                'user_id'             => $user['id'],
                'identified_by_email' => filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false,
                'remember'            => (bool)$this->input('remember'),
                'expires_at'          => time() + 300,
            ];
            $this->redirect('/login/2fa');
        }

        $this->establishSession($user, filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false);

        if ($this->input('remember')) {
            $this->issueRememberCookie($user['id']);
        }

        $this->redirectAfterLogin();
    }

    public function twoFactorChallengePage(): void
    {
        $this->requirePending2fa();
        $settings = $this->settings();
        require APP . '/views/auth/two_factor.php';
    }

    public function twoFactorVerify(): void
    {
        $pending = $this->requirePending2fa();
        $ip      = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $rateKey = '2fa:' . $pending['user_id'];
        $db      = \Database::connect();

        if ($this->tooManyTwoFactorAttempts($db, $ip, $rateKey)) {
            $_SESSION['error'] = 'Too many attempts. Please try again in 15 minutes.';
            $this->redirect('/login/2fa');
        }

        $user = (new User)->findById((int)$pending['user_id']);
        if (!$user || empty($user['totp_enabled']) || !\helpers\Totp::verify($user['totp_secret'], $this->input('code'))) {
            $db->prepare("INSERT INTO login_attempts (ip_address, identifier) VALUES (?,?)")->execute([$ip, $rateKey]);
            $_SESSION['error'] = 'Invalid code. Please try again.';
            $this->redirect('/login/2fa');
        }

        $this->completeTwoFactorLogin($user, $pending);
    }

    public function twoFactorRecovery(): void
    {
        $pending = $this->requirePending2fa();
        $ip      = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $rateKey = '2fa:' . $pending['user_id'];
        $db      = \Database::connect();

        if ($this->tooManyTwoFactorAttempts($db, $ip, $rateKey)) {
            $_SESSION['error'] = 'Too many attempts. Please try again in 15 minutes.';
            $this->redirect('/login/2fa');
        }

        $user  = (new User)->findById((int)$pending['user_id']);
        $codes = $user ? (json_decode($user['totp_recovery_codes'] ?? '', true) ?: []) : [];
        $input = trim($this->input('recovery_code'));

        $matchIndex = null;
        foreach ($codes as $i => $hash) {
            if (password_verify($input, $hash)) {
                $matchIndex = $i;
                break;
            }
        }

        if ($matchIndex === null) {
            $db->prepare("INSERT INTO login_attempts (ip_address, identifier) VALUES (?,?)")->execute([$ip, $rateKey]);
            $_SESSION['error'] = 'Invalid or already-used recovery code.';
            $this->redirect('/login/2fa');
        }

        // Consume the code (single use).
        unset($codes[$matchIndex]);
        $db->prepare("UPDATE users SET totp_recovery_codes=? WHERE id=?")
           ->execute([json_encode(array_values($codes)), $user['id']]);

        $this->completeTwoFactorLogin($user, $pending);
    }

    private function requirePending2fa(): array
    {
        $pending = $_SESSION['2fa_pending'] ?? null;
        if (!$pending || $pending['expires_at'] < time()) {
            unset($_SESSION['2fa_pending']);
            $_SESSION['error'] = 'Your login session expired. Please sign in again.';
            $this->redirect('/login');
        }
        return $pending;
    }

    private function tooManyTwoFactorAttempts(\PDO $db, string $ip, string $rateKey): bool
    {
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = ? AND identifier = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
        );
        $stmt->execute([$ip, $rateKey]);
        return (int)$stmt->fetchColumn() >= 5;
    }

    private function completeTwoFactorLogin(array $user, array $pending): void
    {
        \Database::connect()->prepare("DELETE FROM login_attempts WHERE identifier = ?")
            ->execute(['2fa:' . $pending['user_id']]);

        $this->establishSession($user, $pending['identified_by_email']);
        unset($_SESSION['2fa_pending']);

        if (!empty($pending['remember'])) {
            $this->issueRememberCookie($user['id']);
        }

        $this->redirectAfterLogin();
    }

    /**
     * Per-role default landing page, configured in Settings > System > Default
     * Landing Page Per Role (stored as JSON under the "landing_pages" key).
     */
    private function landingPageFor(string $role): string
    {
        $pages = json_decode($this->settings()['landing_pages'] ?? '', true) ?: [];
        $path  = $pages[$role] ?? '';
        return $path !== '' ? $path : '/dashboard';
    }

    /**
     * Where to send the user right after a successful login. Resumes a
     * pending QR attendance scan (see AttendanceController::scan()) if the
     * student was bounced to /login mid-scan; otherwise their configured
     * landing page.
     */
    private function redirectAfterLogin(): void
    {
        if (!empty($_SESSION['pending_qr_scan'])) {
            $token = $_SESSION['pending_qr_scan'];
            unset($_SESSION['pending_qr_scan']);
            $this->redirect('/attendance/scan/' . $token);
        }
        $this->redirect($this->landingPageFor($_SESSION['user']['role'] ?? ''));
    }

    /**
     * Builds $_SESSION['user'] from a users-table row (with joined role/student_id
     * as returned by User::findByIdentifier()/findById()). Shared by password login
     * and remember-me cookie restoration.
     */
    private function establishSession(array $user, bool $identifiedByEmail): void
    {
        $db = \Database::connect();

        // 1. Resolve all roles from user_roles pivot (only active ones)
        $rolesStmt = $db->prepare(
            "SELECT r.id, r.name FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? AND r.is_active = 1 ORDER BY r.id"
        );
        $rolesStmt->execute([$user['id']]);
        $roleRows  = $rolesStmt->fetchAll();
        $roleNames = array_column($roleRows, 'name');
        $roleIds   = array_column($roleRows, 'id');

        // Fallback to legacy role column
        if (empty($roleNames)) {
            $roleNames = [$user['role'] ?? 'student'];
            $roleIds   = [$user['role_id'] ?? 7]; // Default student ID
        }

        // 1b. Fetch all permissions for these roles
        $permissions = [];
        if (!empty($roleIds)) {
            $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
            $permStmt = $db->prepare("
                SELECT DISTINCT p.name
                FROM permissions p
                JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id IN ($placeholders)
            ");
            $permStmt->execute($roleIds);
            $permissions = $permStmt->fetchAll(\PDO::FETCH_COLUMN);
        }

        $primaryRole = $roleNames[0];

        // 1c. Feature 16.1: Parent Login via Child Credentials
        // If the credentials match a student AND login was via email, transform to Parent session
        // BUT only if this user actually has a parent-child relationship recorded.
        if ($primaryRole === 'student' && $identifiedByEmail) {
            // Verify parent-child relationship exists before transformation
            $parentCheck = $db->prepare(
                "SELECT 1 FROM parents p
                 JOIN student_parents sp ON sp.parent_id = p.id
                 WHERE p.user_id = ? LIMIT 1"
            );
            $parentCheck->execute([$user['id']]);
            if ($parentCheck->fetchColumn()) {
                $primaryRole = 'parent';
            }
        }

        // 2. Specialized Session Data for Parents and Students
    $sessionData = [
        'id'              => $user['id'],
        'name'            => $user['first_name'] . ' ' . $user['last_name'],
        'email'           => $user['email'],
        'role'            => $primaryRole,
        'roles'           => ($primaryRole === 'parent' && !in_array('parent', $roleNames)) ? array_merge(['parent'], $roleNames) : $roleNames,
        'permissions'     => $permissions,
        'avatar'          => $user['avatar'],
        'theme'           => $user['theme'] ?? '',
        'section_id'      => $user['section_id'],
        'student_id'      => null,
        'class_master_id' => null,
    ];

        if ($primaryRole === 'student') {
            // Resolve own student record ID
            $stStmt = $db->prepare("SELECT s.id FROM students s WHERE s.user_id = ? LIMIT 1");
            $stStmt->execute([$user['id']]);
            $sessionData['student_id'] = $stStmt->fetchColumn() ?: null;
        } elseif ($primaryRole === 'parent') {
            // If it's a student user transformed to parent, scope to THIS student
            if (in_array('student', $roleNames)) {
                $stStmt = $db->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
                $stStmt->execute([$user['id']]);
                $sessionData['student_id'] = $stStmt->fetchColumn() ?: null;
                $sessionData['students']   = [[
                    'id'   => $sessionData['student_id'],
                    'name' => $sessionData['name']
                ]];
            } else {
                // Normal Parent User: Find ALL linked children
                $stStmt = $db->prepare(
                    "SELECT st.id, u.first_name, u.last_name FROM students st
                     JOIN users u ON u.id = st.user_id
                     JOIN student_parents sp ON sp.student_id = st.id
                     JOIN parents p ON p.id = sp.parent_id
                     WHERE p.user_id = ?"
                );
                $stStmt->execute([$user['id']]);
                $children = $stStmt->fetchAll();

                $sessionData['students']   = array_map(fn($c) => [
                    'id'   => $c['id'],
                    'name' => $c['first_name'] . ' ' . $c['last_name']
                ], $children);

                $sessionData['student_id'] = !empty($children) ? $children[0]['id'] : null;
            }
        }

        // Check for Class Master role
        $cmRow = $db->prepare("SELECT id FROM classes WHERE class_master_id = ? LIMIT 1");
        $cmRow->execute([$user['id']]);
        $sessionData['class_master_id'] = $cmRow->fetchColumn() ?: null;

        // Load per-role section assignments (multi-section support)
        $rsStmt = $db->prepare(
            "SELECT urs.section_id, s.name AS section_name
             FROM user_role_sections urs
             JOIN sections s ON s.id = urs.section_id
             WHERE urs.user_id = ?"
        );
        $rsStmt->execute([$user['id']]);
        $sessionData['role_sections'] = $rsStmt->fetchAll();

        session_regenerate_id(true);
        $_SESSION['user'] = $sessionData;

        (new User)->updateLastLogin($user['id']);
        $this->logAction('login');
    }

    /**
     * Restores a session from the "remember_token" cookie when no active session
     * exists. Called from index.php before routing. Rotates the token on every
     * use (single-use validator) so a stolen cookie can't be replayed after the
     * legitimate owner's next visit.
     */
    public function attemptRememberLogin(): void
    {
        if (empty($_COOKIE['remember_token']) || !str_contains($_COOKIE['remember_token'], ':')) {
            return;
        }
        [$selector, $validator] = explode(':', $_COOKIE['remember_token'], 2);
        if ($selector === '' || $validator === '') {
            $this->clearRememberCookie();
            return;
        }

        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()");
        $stmt->execute([$selector]);
        $row = $stmt->fetch();

        if (!$row || !hash_equals($row['validator_hash'], hash('sha256', $validator))) {
            $this->clearRememberCookie();
            return;
        }

        // Rotate immediately: this selector is now spent regardless of outcome below.
        $db->prepare("DELETE FROM remember_tokens WHERE id = ?")->execute([$row['id']]);

        $user = (new User)->findById((int)$row['user_id']);
        if (!$user || !$user['is_active']) {
            $this->clearRememberCookie();
            return;
        }

        $this->establishSession($user, filter_var($user['email'], FILTER_VALIDATE_EMAIL) !== false);
        $this->issueRememberCookie($user['id']);
    }

    private function issueRememberCookie(int $userId): void
    {
        $selector  = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $ttl       = 60 * 60 * 24 * 30; // 30 days

        \Database::connect()->prepare(
            "INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 30 DAY))"
        )->execute([$userId, $selector, hash('sha256', $validator)]);

        setcookie('remember_token', "{$selector}:{$validator}", [
            'expires'  => time() + $ttl,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearRememberCookie(): void
    {
        if (!empty($_COOKIE['remember_token']) && str_contains($_COOKIE['remember_token'], ':')) {
            [$selector] = explode(':', $_COOKIE['remember_token'], 2);
            \Database::connect()->prepare("DELETE FROM remember_tokens WHERE selector = ?")->execute([$selector]);
        }
        setcookie('remember_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE['remember_token']);
    }

    public function logout(): void
    {
        $this->logAction('logout');
        $this->clearRememberCookie();
        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
        $this->redirect('/login');
    }

    public function forgotPasswordPage(): void
    {
        if (Auth::check()) $this->redirect('/dashboard');
        $settings = $this->settings();
        require APP . '/views/auth/forgot_password.php';
    }

    public function forgotPassword(): void
    {
        $email = trim($this->input('email'));
        $db    = \Database::connect();
        $user  = $db->prepare("SELECT id FROM users WHERE email=? AND is_active=1");
        $user->execute([$email]);
        $user = $user->fetch();

        // Always show success to prevent email enumeration
        if ($user) {
            $token     = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $db->prepare("DELETE FROM password_resets WHERE email=?")->execute([$email]);
            $db->prepare("INSERT INTO password_resets (email,token,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))")
               ->execute([$email, $tokenHash]);
            // In production: send email with raw $token (not hash) in the reset link.
        }
        $_SESSION['success'] = 'If that email exists, a reset link has been sent.';
        $this->redirect('/forgot-password');
    }

    public function resetPasswordPage(): void
    {
        $token     = $this->input('token') ?? '';
        $tokenHash = hash('sha256', $token);
        $db        = \Database::connect();
        $row       = $db->prepare("SELECT * FROM password_resets WHERE token=? AND expires_at > NOW()");
        $row->execute([$tokenHash]);
        if (!$row->fetch()) {
            $_SESSION['error'] = 'Invalid or expired reset link.';
            $this->redirect('/forgot-password');
        }
        $settings = $this->settings();
        require APP . '/views/auth/reset_password.php';
    }

    public function resetPassword(): void
    {
        $token     = $this->input('token');
        $tokenHash = hash('sha256', $token);
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['password_confirm'] ?? '';
        $db        = \Database::connect();

        $row = $db->prepare("SELECT * FROM password_resets WHERE token=? AND expires_at > NOW()");
        $row->execute([$tokenHash]);
        $reset = $row->fetch();

        if (!$reset) {
            $_SESSION['error'] = 'Invalid or expired reset link.';
            $this->redirect('/forgot-password');
        }
        if (strlen($password) < 8 || $password !== $confirm) {
            $_SESSION['error'] = 'Passwords must match and be at least 8 characters.';
            $this->redirect('/reset-password?token=' . urlencode($token));
        }

        $db->prepare("UPDATE users SET password_hash=? WHERE email=?")
           ->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $reset['email']]);
        $db->prepare("DELETE FROM password_resets WHERE email=?")->execute([$reset['email']]);

        $_SESSION['success'] = 'Password updated. Please log in.';
        $this->redirect('/login');
    }

    private function logAction(string $action): void
    {
        try {
            \Database::connect()->prepare(
                "INSERT INTO audit_logs (user_id, action, module, ip_address) VALUES (?,?,?,?)"
            )->execute([
                $_SESSION['user']['id'] ?? null,
                $action,
                'auth',
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable) {}
    }
}
