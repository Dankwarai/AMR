-- Optional TOTP-based 2FA (RFC 6238), see app/helpers/Totp.php and TwoFactorController.
-- Note: plain MySQL (unlike MariaDB) does not support "ADD COLUMN IF NOT EXISTS";
-- the migrations table already guarantees this file only runs once.
ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) DEFAULT NULL;
ALTER TABLE users ADD COLUMN totp_enabled TINYINT(1) DEFAULT 0;
ALTER TABLE users ADD COLUMN totp_recovery_codes TEXT DEFAULT NULL;
