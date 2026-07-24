<?php
/**
 * Automated Fee Reminders Cron Script — Amina Royal Academy
 * Run daily: 0 8 * * * php /path/to/school/cron/fee_reminders.php
 *
 * Emails every debtor of the active term who hasn't been reminded in the
 * last `fee_reminder_days` (system_settings, default 7). Throttling is
 * tracked in fee_reminder_log via helpers\FeeReminderService.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

define('ROOT', dirname(__DIR__));
define('APP',  ROOT . '/app');

$envFile = ROOT . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $val] = explode('=', $line, 2) + [null, ''];
        $key = trim($key); $val = trim($val);
        if ($key && !getenv($key)) { putenv("$key=$val"); $_ENV[$key] = $val; }
    }
}

require ROOT . '/autoload.php';
require ROOT . '/config/app.php';
require ROOT . '/app/Database.php';

use helpers\FeeReminderService;

$db = \Database::connect();

$term = $db->query("SELECT id, start_date FROM terms WHERE is_active = 1 LIMIT 1")->fetch();
if (!$term) {
    echo "[" . date('Y-m-d H:i:s') . "] No active term — nothing to do.\n";
    exit(0);
}
$termId = (int)$term['id'];

$settings = (new class extends \Controller {
    public function run(): array { return $this->settings(); }
    public function index(): void {}
})->run();

$reminderDays = max(1, (int)($settings['fee_reminder_days'] ?? 7));

// Every student in the active term with an outstanding balance
// (net of discounts/scholarships/waivers/penalties via v_student_fees)
$stmt = $db->prepare("
    SELECT vsf.student_id
    FROM v_student_fees vsf
    JOIN students st ON st.id = vsf.student_id
    JOIN users u ON u.id = st.user_id AND u.is_active = 1
    LEFT JOIN (
        SELECT student_id, fee_id, SUM(amount_paid) AS amt
        FROM payments GROUP BY student_id, fee_id
    ) p ON p.student_id = vsf.student_id AND p.fee_id = vsf.fee_id
    WHERE vsf.term_id = ?
    GROUP BY vsf.student_id
    HAVING SUM(vsf.net_amount) > COALESCE(SUM(p.amt), 0)
");
$stmt->execute([$termId]);
$debtorIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($debtorIds)) {
    echo "[" . date('Y-m-d H:i:s') . "] No debtors for the active term.\n";
    exit(0);
}

$sent = $failed = $skipped = 0;

foreach ($debtorIds as $studentId) {
    $studentId = (int)$studentId;
    $lastSent  = FeeReminderService::lastReminderSent($studentId, $termId);
    if ($lastSent && (time() - strtotime($lastSent)) < $reminderDays * 86400) {
        $skipped++;
        continue;
    }

    if (FeeReminderService::isOnTrackWithPlan($studentId, $termId)) {
        $skipped++;
        echo "[" . date('H:i:s') . "] – Student #{$studentId}: on installment plan, on track — skipped.\n";
        continue;
    }

    $result = FeeReminderService::sendForStudent($studentId, $termId, $settings, null);

    if ($result['type'] !== 'attempted') {
        // no parent email on file, or balance cleared between query and send
        $skipped++;
        echo "[" . date('H:i:s') . "] – Student #{$studentId}: {$result['message']}\n";
        continue;
    }

    if ($result['sent']) {
        $sent++;
        echo "[" . date('H:i:s') . "] ✓ Sent to {$result['email']} (student #{$studentId}, balance " . number_format($result['balance'], 2) . ")\n";
        $db->prepare(
            "INSERT INTO audit_logs (user_id, action, module, payload, ip_address) VALUES (NULL,?,?,?,NULL)"
        )->execute([
            'Sent fee reminder (auto)', 'finance',
            json_encode(['student_id' => $studentId, 'term_id' => $termId, 'email' => $result['email'], 'balance' => $result['balance']]),
        ]);
    } else {
        $failed++;
        echo "[" . date('H:i:s') . "] ✗ FAILED for student #{$studentId} → {$result['email']}\n";
    }
}

echo "\n[" . date('Y-m-d H:i:s') . "] Done — Sent: {$sent}, Failed: {$failed}, Skipped (throttled/no email): {$skipped}\n";
