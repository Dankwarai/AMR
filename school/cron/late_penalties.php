<?php
/**
 * Late Payment Penalties Cron Script — Amina Royal Academy
 * Run daily: 30 7 * * * php /path/to/school/cron/late_penalties.php
 *
 * Once the active term's fee due date (fee_due_day setting) has passed,
 * applies a one-time penalty of fee_late_penalty_pct % of each student's
 * outstanding balance per fee. Idempotent: the (student_id, fee_id, kind)
 * unique key on fee_adjustments means a student is never penalised twice
 * for the same fee.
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

$pct = (float)($settings['fee_late_penalty_pct'] ?? 0);
if ($pct <= 0) {
    echo "[" . date('Y-m-d H:i:s') . "] fee_late_penalty_pct is 0 — penalties disabled.\n";
    exit(0);
}

$dueDate = FeeReminderService::dueDate($term['start_date'] ?: null, (int)($settings['fee_due_day'] ?? 15));
if (!$dueDate || date('Y-m-d') <= $dueDate) {
    echo "[" . date('Y-m-d H:i:s') . "] Due date " . ($dueDate ?: 'unknown') . " not yet passed — nothing to do.\n";
    exit(0);
}

// Outstanding balance per (student, fee) for active students, no penalty yet
$stmt = $db->prepare("
    SELECT vsf.student_id, vsf.fee_id, vsf.category,
           vsf.net_amount - COALESCE(SUM(p.amount_paid), 0) AS balance
    FROM v_student_fees vsf
    JOIN students st ON st.id = vsf.student_id
    JOIN users u ON u.id = st.user_id AND u.is_active = 1
    LEFT JOIN payments p ON p.fee_id = vsf.fee_id AND p.student_id = vsf.student_id
    WHERE vsf.term_id = ?
      AND NOT EXISTS (
          SELECT 1 FROM fee_adjustments fa
          WHERE fa.student_id = vsf.student_id AND fa.fee_id = vsf.fee_id AND fa.kind = 'penalty'
      )
    GROUP BY vsf.student_id, vsf.fee_id, vsf.category, vsf.net_amount
    HAVING balance > 0
");
$stmt->execute([$termId]);
$rows = $stmt->fetchAll();

if (empty($rows)) {
    echo "[" . date('Y-m-d H:i:s') . "] No unpenalised outstanding balances.\n";
    exit(0);
}

$insert = $db->prepare("
    INSERT IGNORE INTO fee_adjustments (student_id, fee_id, kind, adjust_type, value, reason, created_by)
    VALUES (?,?,'penalty','fixed',?,?,NULL)
");

$applied = 0;
$totalPenalty = 0.0;
foreach ($rows as $r) {
    $penalty = round((float)$r['balance'] * $pct / 100, 2);
    if ($penalty <= 0) continue;
    $insert->execute([
        $r['student_id'], $r['fee_id'], $penalty,
        "Late payment penalty ({$pct}%) — due " . date('d M Y', strtotime($dueDate)),
    ]);
    if ($insert->rowCount() > 0) {
        $applied++;
        $totalPenalty += $penalty;
        echo "[" . date('H:i:s') . "] ✓ Student #{$r['student_id']} — {$r['category']}: penalty " . number_format($penalty, 2) . "\n";
    }
}

if ($applied > 0) {
    $db->prepare(
        "INSERT INTO audit_logs (user_id, action, module, payload, ip_address) VALUES (NULL,?,?,?,NULL)"
    )->execute([
        'Applied late payment penalties (auto)', 'finance',
        json_encode(['term_id' => $termId, 'count' => $applied, 'pct' => $pct, 'total' => $totalPenalty]),
    ]);
}

echo "\n[" . date('Y-m-d H:i:s') . "] Done — Applied: {$applied}, Total penalties: " . number_format($totalPenalty, 2) . "\n";
