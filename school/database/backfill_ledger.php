<?php
/**
 * One-time CLI script: posts existing payments and paid salaries into the
 * general ledger (chart_of_accounts / journal_entries / journal_lines),
 * so the new Finance Dashboard and P&L report reflect historical data.
 *
 * Safe to re-run — skips any payment/salary that already has a journal entry.
 *
 * Usage: php database/backfill_ledger.php
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    die("This script must be run from the command line.\n");
}

define('ROOT', dirname(__DIR__));
define('APP',  ROOT . '/app');

$envFile = ROOT . '/.env';
if (!file_exists($envFile)) {
    die("Missing .env file at {$envFile}.\n");
}
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (str_starts_with(trim($line), '#')) continue;
    [$key, $val] = explode('=', $line, 2) + [null, ''];
    $key = trim($key); $val = trim($val);
    if ($key && !getenv($key)) { putenv("$key=$val"); $_ENV[$key] = $val; }
}

require ROOT . '/autoload.php';
require ROOT . '/config/app.php';
require ROOT . '/app/Database.php';

use helpers\LedgerService;

$db = Database::connect();

// ── Payments ────────────────────────────────────────────────
$payments = $db->query(
    "SELECT p.id, p.amount_paid, p.payment_date, p.payment_method, p.recorded_by,
            fs.category, c.section_id
     FROM payments p
     JOIN fee_structures fs ON fs.id = p.fee_id
     JOIN students st ON st.id = p.student_id
     JOIN classes c ON c.id = st.class_id
     ORDER BY p.id"
)->fetchAll();

$postedPayments = 0;
foreach ($payments as $p) {
    if (LedgerService::alreadyPosted('payment', (int)$p['id'])) continue;
    LedgerService::post(
        $p['payment_date'],
        'Fee payment (backfill)',
        LedgerService::cashOrBankCode($p['payment_method'] ?? 'cash'),
        LedgerService::mapFeeCategoryToAccount($p['category']),
        (float)$p['amount_paid'],
        'payment',
        (int)$p['id'],
        $p['section_id'] !== null ? (int)$p['section_id'] : null,
        $p['recorded_by'] !== null ? (int)$p['recorded_by'] : null
    );
    $postedPayments++;
}

// ── Salaries (paid only) ───────────────────────────────────
$salaries = $db->query(
    "SELECT s.id, s.amount, s.month, s.payment_date, s.recorded_by, u.section_id
     FROM salaries s
     JOIN users u ON u.id = s.user_id
     WHERE s.status = 'paid'
     ORDER BY s.id"
)->fetchAll();

$postedSalaries = 0;
foreach ($salaries as $s) {
    if (LedgerService::alreadyPosted('salary', (int)$s['id'])) continue;
    LedgerService::post(
        $s['payment_date'] ?: date('Y-m-d'),
        "Salary paid — {$s['month']} (backfill)",
        '5000',
        LedgerService::cashOrBankCode('bank'),
        (float)$s['amount'],
        'salary',
        (int)$s['id'],
        $s['section_id'] !== null ? (int)$s['section_id'] : null,
        $s['recorded_by'] !== null ? (int)$s['recorded_by'] : null
    );
    $postedSalaries++;
}

echo "Backfill complete.\n";
echo "  Payments posted: {$postedPayments} (of " . count($payments) . " total)\n";
echo "  Salaries posted: {$postedSalaries} (of " . count($salaries) . " paid)\n";
