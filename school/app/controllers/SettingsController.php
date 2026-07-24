<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class SettingsController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('settings.view', 'super_admin', 'principal', 'head_master', 'proprietor');
        $settings = $this->settings();
        $roles    = \Database::connect()->query(
            "SELECT name, display_name FROM roles WHERE is_active = 1 ORDER BY id"
        )->fetchAll();
        $this->view('settings/index', compact('settings', 'roles'));
    }

    public function save(): void
    {
        Gate::requireAny('settings.edit', 'super_admin', 'proprietor');
        $db  = \Database::connect();
        $tab = $_POST['tab'] ?? 'school';

        // Working days: checkbox array → comma string
        if (isset($_POST['working_days']) && is_array($_POST['working_days'])) {
            $_POST['working_days'] = implode(',', array_map('htmlspecialchars', $_POST['working_days']));
        }

        // Default landing pages per role: role => path map → JSON string
        if (isset($_POST['landing_page']) && is_array($_POST['landing_page'])) {
            $_POST['landing_pages'] = json_encode(array_filter($_POST['landing_page']));
        }

        // Grading scale: upsert rows
        if ($tab === 'grading') {
            $sectionId = (int)($_POST['grade_section_id'] ?? 1);
            $ids     = $_POST['grade_id']     ?? [];
            $letters = $_POST['grade_letter'] ?? [];
            $mins    = $_POST['grade_min']    ?? [];
            $maxs    = $_POST['grade_max']    ?? [];
            $remarks = $_POST['grade_remark'] ?? [];

            // Delete grades for this section not in submitted list
            $keepIds = array_filter($ids, fn($v) => $v !== '');
            if ($keepIds) {
                $placeholders = implode(',', array_fill(0, count($keepIds), '?'));
                $stmt = $db->prepare("DELETE FROM grading_scales WHERE section_id=? AND id NOT IN ($placeholders)");
                $stmt->execute(array_merge([$sectionId], array_map('intval', $keepIds)));
            } else {
                $db->prepare("DELETE FROM grading_scales WHERE section_id=?")->execute([$sectionId]);
            }

            foreach ($letters as $i => $letter) {
                if (trim($letter) === '') continue;
                $id = (int)($ids[$i] ?? 0);
                if ($id) {
                    $db->prepare("UPDATE grading_scales SET grade=?,min_score=?,max_score=?,remark=? WHERE id=?")
                       ->execute([$letter, $mins[$i], $maxs[$i], $remarks[$i] ?? '', $id]);
                } else {
                    $db->prepare("INSERT INTO grading_scales (section_id,grade,min_score,max_score,remark) VALUES (?,?,?,?,?)")
                       ->execute([$sectionId, $letter, $mins[$i], $maxs[$i], $remarks[$i] ?? '']);
                }
            }
            $_SESSION['success'] = 'Grading scale saved.';
            $this->redirect('/settings?tab=grading&grade_section=' . $sectionId);
        }

        // Sessions: add new session
        if ($tab === 'sessions' && !empty($_POST['new_session'])) {
            $db->prepare("INSERT INTO academic_sessions (name) VALUES (?)")
               ->execute([trim($_POST['new_session'])]);
        }

        // Terms: add new term
        if ($tab === 'sessions' && !empty($_POST['term_session_id'])) {
            $db->prepare("INSERT INTO terms (session_id,name,start_date,end_date) VALUES (?,?,?,?)")
               ->execute([$_POST['term_session_id'], $_POST['term_name'], $_POST['term_start'] ?: null, $_POST['term_end'] ?: null]);
        }

        if ($tab === 'sessions') {
            $_SESSION['success'] = 'Sessions updated.';
            $this->redirect('/settings?tab=sessions');
        }

        // All other tabs: save known setting keys only (explicit whitelist)
        $allowed = [
            // School
            'school_name','school_address','school_phone','school_email','school_motto',
            'school_website','school_bank','school_account_no','school_account_name',
            'currency','color_primary','color_white','color_maroon','color_red',
            'color_accent','color_accent2','color_navy',
            // Academic
            'pass_mark','ca_total','exam_total','auto_promote','sport_day',
            // Notifications — SMTP
            'smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from','smtp_from_name','smtp_encryption',
            // Notifications — SMS
            'sms_gateway','sms_api_key','sms_sender_id',
            // Payments
            'paystack_public_key','paystack_secret_key',
            // Timetable / schedule
            'school_start_time','school_end_time','period_duration','break_start','break_end',
            'working_days','school_hours_start','school_hours_end',
            // Attendance
            'attendance_method','attendance_window_start','attendance_window_end',
            'absence_notify_parent','attendance_late_threshold',
            // Results
            'result_approval_required','grading_type',
            'result_remark_excellent','result_remark_good','result_remark_average','result_remark_fail',
            // Fees
            'fee_late_penalty_pct','fee_due_day','fee_reminder_days',
            // System
            'timezone','date_format','language','landing_pages',
            'max_upload_size','session_timeout','maintenance_mode',
        ];

        $stmt = $db->prepare("INSERT INTO system_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");

        foreach ($_POST as $key => $value) {
            if (!in_array($key, $allowed)) continue;
            // Don't overwrite sensitive fields with blank
            if (in_array($key, ['smtp_pass', 'sms_api_key', 'paystack_secret_key']) && $value === '') continue;
            $stmt->execute([$key, is_string($value) ? $value : '']);
        }

        // Handle logo upload
        if (!empty($_FILES['school_logo']['name'])) {
            $ext  = strtolower(pathinfo($_FILES['school_logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['school_logo']['tmp_name']);
                finfo_close($finfo);
                if (in_array($mime, ['image/jpeg','image/png','image/webp'])) {
                    $name = 'logo_' . time() . '.' . $ext;
                    $dest = ROOT . '/public/images/' . $name;
                    if (move_uploaded_file($_FILES['school_logo']['tmp_name'], $dest)) {
                        $db->prepare("INSERT INTO system_settings (`key`,`value`) VALUES ('school_logo',?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")
                           ->execute([$name]);
                    }
                }
            }
        }

        $_SESSION['success'] = 'Settings saved successfully.';
        $this->audit("Settings updated: tab=$tab", 'settings');
        $this->redirect('/settings?tab=' . $tab);
    }

    public function activateSession(int $id): void
    {
        Gate::requireAny('settings.manage_sessions', 'super_admin', 'proprietor');
        $db = \Database::connect();
        $db->exec("UPDATE academic_sessions SET is_active=0");
        $db->prepare("UPDATE academic_sessions SET is_active=1 WHERE id=?")->execute([$id]);
        $_SESSION['success'] = 'Session activated.';
        $this->redirect('/settings?tab=sessions');
    }

    private function myCnfPath(): string
    {
        $config = require ROOT . '/config/database.php';
        $myCnf = tempnam(sys_get_temp_dir(), 'mycnf');
        $content = "[client]\nuser={$config['user']}\npassword={$config['pass']}\nhost={$config['host']}\n";
        file_put_contents($myCnf, $content);
        chmod($myCnf, 0600);
        return $myCnf;
    }

    public function backupDatabase(): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'proprietor');
        $config = require ROOT . '/config/database.php';
        $backupDir = ROOT . '/storage/backups';
        if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

        $filename = 'AminaRA_backup_' . date('Y-m-d_H-i-s') . '.sql';
        $filepath = $backupDir . '/' . $filename;

        $myCnf = $this->myCnfPath();
        $errFile = tempnam(sys_get_temp_dir(), 'db_backup_err');
        $command = sprintf(
            'mysqldump --defaults-extra-file=%s %s > %s 2>%s',
            escapeshellarg($myCnf),
            escapeshellarg($config['db']),
            escapeshellarg($filepath),
            escapeshellarg($errFile)
        );

        exec($command, $output, $returnVar);
        unlink($myCnf);
        $errOutput = file_exists($errFile) ? trim(file_get_contents($errFile)) : '';
        if (file_exists($errFile)) unlink($errFile);

        if ($returnVar === 0 && $errOutput === '') {
            $_SESSION['success'] = 'Database backup created successfully.';
            $this->audit('Created database backup: ' . $filename, 'system');
        } else {
            $_SESSION['error'] = 'Backup failed. Ensure mysqldump is installed.' . ($errOutput ? ' Error: ' . $errOutput : '');
            if (file_exists($filepath)) unlink($filepath);
        }
        $this->redirect('/settings?tab=database');
    }

    public function uploadDatabaseBackup(): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'proprietor');
        $backupDir = ROOT . '/storage/backups';
        if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

        if (empty($_FILES['backup_file']['name'])) {
            $_SESSION['error'] = 'No file selected.';
            $this->redirect('/settings?tab=database');
        }

        $file = $_FILES['backup_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($ext !== 'sql') {
            $_SESSION['error'] = 'Only .sql files are allowed.';
            $this->redirect('/settings?tab=database');
        }

        if (!$this->validateFileSize($file, 50)) {
            $_SESSION['error'] = 'Backup file must not exceed 50 MB.';
            $this->redirect('/settings?tab=database');
        }

        $filename = 'uploaded_' . date('Y-m-d_H-i-s') . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '', basename($file['name']));
        $filepath = $backupDir . '/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Strip any mysqldump warning/error lines that got mixed into the SQL output
            $content = file_get_contents($filepath);
            $cleaned = preg_replace('/^mysqldump:.*\n?/m', '', $content);
            if ($cleaned !== $content) file_put_contents($filepath, $cleaned);

            $_SESSION['success'] = 'Backup uploaded successfully.';
            $this->audit('Uploaded database backup: ' . $filename, 'system');
        } else {
            $_SESSION['error'] = 'Failed to save uploaded file.';
        }
        $this->redirect('/settings?tab=database');
    }

    public function restoreDatabaseBackup(): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'proprietor');
        $filename = $this->input('filename');
        $this->validateBackupFilename($filename);

        $filepath = ROOT . '/storage/backups/' . $filename;
        if (!file_exists($filepath)) {
            $_SESSION['error'] = 'Backup file not found.';
            $this->redirect('/settings?tab=database');
        }

        $config = require ROOT . '/config/database.php';
        
        $myCnf = $this->myCnfPath();
        $errFile = tempnam(sys_get_temp_dir(), 'db_restore_err');
        $command = sprintf(
            'mysql --defaults-extra-file=%s %s < %s 2>%s',
            escapeshellarg($myCnf),
            escapeshellarg($config['db']),
            escapeshellarg($filepath),
            escapeshellarg($errFile)
        );

        exec($command, $output, $returnVar);
        unlink($myCnf);
        $errOutput = file_exists($errFile) ? trim(file_get_contents($errFile)) : '';
        if (file_exists($errFile)) unlink($errFile);

        if ($returnVar === 0 && $errOutput === '') {
            $_SESSION['success'] = 'Database restored successfully from ' . htmlspecialchars($filename) . '.';
            $this->audit('Restored database from backup: ' . $filename, 'system');
        } else {
            $_SESSION['error'] = 'Restore failed. Error: ' . ($errOutput ?: implode("\n", $output));
        }
        $this->redirect('/settings?tab=database');
    }

    public function deleteDatabaseBackup(): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'proprietor');
        $filename = $this->input('filename');
        $this->validateBackupFilename($filename);

        $filepath = ROOT . '/storage/backups/' . $filename;
        if (file_exists($filepath)) {
            if (unlink($filepath)) {
                $_SESSION['success'] = 'Backup deleted.';
                $this->audit('Deleted database backup: ' . $filename, 'system');
            } else {
                $_SESSION['error'] = 'Could not delete backup. Check file permissions.';
            }
        } else {
            $_SESSION['error'] = 'Backup file not found.';
        }
        $this->redirect('/settings?tab=database');
    }

    private function validateBackupFilename(string $filename): void
    {
        if (empty($filename) || str_contains($filename, '/') || str_contains($filename, '\\') || str_contains($filename, '..')) {
            $_SESSION['error'] = 'Invalid file.';
            $this->redirect('/settings?tab=database');
        }
    }

    public function downloadDatabaseBackup(): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'proprietor');
        $filename = $this->input('filename');
        $this->validateBackupFilename($filename);

        $filepath = ROOT . '/storage/backups/' . $filename;
        if (!file_exists($filepath)) {
            $_SESSION['error'] = 'Backup file not found.';
            $this->redirect('/settings?tab=database');
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($filepath).'"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }

    public function resetDatabase(): void
    {
        Gate::requireAny('settings.manage_school_info', 'super_admin', 'proprietor');
        $config = require ROOT . '/config/database.php';
        $backupDir = ROOT . '/storage/backups';
        if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

        // Auto-backup before reset
        $filename = 'pre_reset_' . date('Y-m-d_H-i-s') . '.sql';
        $filepath = $backupDir . '/' . $filename;
        $myCnf = $this->myCnfPath();
        $errFile2 = tempnam(sys_get_temp_dir(), 'db_reset_err');
        $cmd = sprintf(
            'mysqldump --defaults-extra-file=%s %s > %s 2>%s',
            escapeshellarg($myCnf),
            escapeshellarg($config['db']),
            escapeshellarg($filepath),
            escapeshellarg($errFile2)
        );
        exec($cmd, $out, $code);
        unlink($myCnf);
        $errOut2 = file_exists($errFile2) ? trim(file_get_contents($errFile2)) : '';
        if (file_exists($errFile2)) unlink($errFile2);
        if ($code !== 0 && $errOut2 !== '') {
            $_SESSION['error'] = 'Auto-backup failed before reset. Aborted. Error: ' . $errOut2;
            $this->redirect('/settings?tab=database');
        }

        // Tables to fully truncate (data and school-specific config)
        $tables = [
            'exam_results','assignment_submissions','book_borrows','hostel_allocations',
            'bus_allocations','attendance','results','payments','fee_installment_plans',
            'salaries','notifications','messages','audit_logs','certificates',
            'online_registrations','exams','exam_questions','assignments','activities',
            'timetable','timetable_templates','attendance_tokens','student_parents',
            'students','parents','teachers','class_subjects','subjects','classes',
            'fee_structures','books','hostel_rooms','hostels','buses','bus_routes',
            'terms','academic_sessions','sections','grading_scales','email_logs'
        ];

        $db = \Database::connect();
        $db->exec('SET FOREIGN_KEY_CHECKS=0');

        // Get actual tables in DB to avoid errors on missing tables
        $stmt = $db->query("SHOW TABLES");
        $existingTables = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($tables as $t) {
            if (in_array($t, $existingTables)) {
                $db->exec("TRUNCATE TABLE `$t`");
            }
        }

        // Selective delete for users: Keep only Super Admins and Proprietors
        // This prevents the current user from being logged out.
        $db->exec("DELETE FROM users WHERE id NOT IN (
            SELECT user_id FROM (
                SELECT ur.user_id FROM user_roles ur 
                JOIN roles r ON ur.role_id = r.id 
                WHERE r.name IN ('super_admin', 'proprietor')
            ) as admins
        )");

        $db->exec('SET FOREIGN_KEY_CHECKS=1');

        // Ensure missing tables are restored (like salaries/attendance_tokens if they were missing)
        // and default roles/settings are ensured.
        $schemaPath = ROOT . '/database/schema.sql';
        if (file_exists($schemaPath)) {
            $myCnf = $this->myCnfPath();
            $seedCmd = sprintf(
                'mysql -f --defaults-extra-file=%s %s < %s 2>&1',
                escapeshellarg($myCnf),
                escapeshellarg($config['db']),
                escapeshellarg($schemaPath)
            );
            exec($seedCmd);
            unlink($myCnf);
        }

        $this->audit('Database reset (Preserved Admins). Auto-backup saved as: ' . $filename, 'system');
        $_SESSION['success'] = 'Database reset successfully. Administrator accounts were preserved. Auto-backup saved as <strong>' . htmlspecialchars($filename) . '</strong>.';
        
        $this->redirect('/settings?tab=database');
    }
}
