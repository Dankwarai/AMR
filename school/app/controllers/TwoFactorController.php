<?php
namespace controllers;

use middleware\Auth;
use helpers\Totp;

class TwoFactorController extends \Controller
{
    public function setup(): void
    {
        Auth::require();
        $secret = Totp::generateSecret();
        $_SESSION['2fa_setup_secret'] = $secret;

        $user = Auth::user();
        $settings = $this->settings();
        $issuer = $settings['school_name'] ?? APP_NAME;
        $uri    = Totp::provisioningUri($secret, $user['email'], $issuer);

        $this->view('profile/2fa_setup', [
            'secret'   => $secret,
            'uri'      => $uri,
            'settings' => $settings,
        ]);
    }

    public function enable(): void
    {
        Auth::require();
        $secret = $_SESSION['2fa_setup_secret'] ?? '';
        if (!$secret) {
            $_SESSION['error'] = 'Your setup session expired. Please start again.';
            $this->redirect('/profile/2fa/setup');
        }

        $code = $this->input('code');
        if (!Totp::verify($secret, $code)) {
            $_SESSION['error'] = 'That code did not match. Check your authenticator app and try again.';
            $this->redirect('/profile/2fa/setup');
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $hashed = array_map(fn($c) => password_hash($c, PASSWORD_BCRYPT, ['cost' => 10]), $recoveryCodes);

        \Database::connect()->prepare(
            "UPDATE users SET totp_secret=?, totp_enabled=1, totp_recovery_codes=? WHERE id=?"
        )->execute([$secret, json_encode($hashed), Auth::user()['id']]);

        unset($_SESSION['2fa_setup_secret']);
        $this->audit('Enabled two-factor authentication', 'auth');

        $_SESSION['2fa_recovery_codes'] = $recoveryCodes; // shown once, then cleared
        $_SESSION['success'] = 'Two-factor authentication is now enabled.';
        $this->redirect('/profile/2fa/recovery-codes');
    }

    public function showRecoveryCodes(): void
    {
        Auth::require();
        $codes = $_SESSION['2fa_recovery_codes'] ?? null;
        unset($_SESSION['2fa_recovery_codes']);
        if (!$codes) {
            $this->redirect('/profile');
        }
        $settings = $this->settings();
        $this->view('profile/2fa_recovery_codes', compact('codes', 'settings'));
    }

    public function disable(): void
    {
        Auth::require();
        $db  = \Database::connect();
        $row = $db->prepare("SELECT password_hash FROM users WHERE id=?");
        $row->execute([Auth::user()['id']]);
        $row = $row->fetch();

        if (!password_verify($this->input('password'), $row['password_hash'])) {
            $_SESSION['error'] = 'Incorrect password.';
            $this->redirect('/profile');
        }

        $db->prepare("UPDATE users SET totp_secret=NULL, totp_enabled=0, totp_recovery_codes=NULL WHERE id=?")
           ->execute([Auth::user()['id']]);
        $this->audit('Disabled two-factor authentication', 'auth');
        $_SESSION['success'] = 'Two-factor authentication has been disabled.';
        $this->redirect('/profile');
    }

    public function regenerateRecoveryCodes(): void
    {
        Auth::require();
        $db  = \Database::connect();
        $row = $db->prepare("SELECT password_hash, totp_enabled FROM users WHERE id=?");
        $row->execute([Auth::user()['id']]);
        $row = $row->fetch();

        if (!$row['totp_enabled']) {
            $this->redirect('/profile');
        }
        if (!password_verify($this->input('password'), $row['password_hash'])) {
            $_SESSION['error'] = 'Incorrect password.';
            $this->redirect('/profile');
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $hashed = array_map(fn($c) => password_hash($c, PASSWORD_BCRYPT, ['cost' => 10]), $recoveryCodes);
        $db->prepare("UPDATE users SET totp_recovery_codes=? WHERE id=?")
           ->execute([json_encode($hashed), Auth::user()['id']]);

        $this->audit('Regenerated 2FA recovery codes', 'auth');
        $_SESSION['2fa_recovery_codes'] = $recoveryCodes;
        $this->redirect('/profile/2fa/recovery-codes');
    }

    /** @return string[] 8 codes, format XXXX-XXXX */
    private function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
        }
        return $codes;
    }
}
