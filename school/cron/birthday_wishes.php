<?php
/**
 * Birthday Wishes Cron Script — Amina Royal Academy
 * Run daily: 0 7 * * * php /path/to/school/cron/birthday_wishes.php
 *
 * Sends a birthday email to parents for their children whose birthday is today.
 * Prevents duplicate sends via students.last_birthday_wish_year.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

define('ROOT', dirname(__DIR__));
define('APP',  ROOT . '/app');

// Boot framework essentials
require ROOT . '/autoload.php';
require ROOT . '/config/app.php';  // defines APP_URL, APP_DEBUG, timezone, etc.

use helpers\Mailer;

$db       = \Database::connect();
$thisYear = (int)date('Y');
$today    = date('m-d'); // month-day only for comparison

// Fetch students with birthday today, not yet wished this year
$stmt = $db->prepare("
    SELECT
        st.id        AS student_id,
        st.last_birthday_wish_year,
        su.first_name AS student_first,
        su.last_name  AS student_last,
        st.date_of_birth,
        pu.email      AS parent_email,
        pu.first_name AS parent_first,
        pu.last_name  AS parent_last,
        sp.relation
    FROM students st
    JOIN users su ON su.id = st.user_id
    JOIN student_parents sp ON sp.student_id = st.id
    JOIN parents p  ON p.id  = sp.parent_id
    JOIN users pu   ON pu.id = p.user_id
    WHERE DATE_FORMAT(st.date_of_birth, '%m-%d') = ?
      AND (st.last_birthday_wish_year IS NULL OR st.last_birthday_wish_year < ?)
      AND pu.email IS NOT NULL AND pu.email != ''
      AND su.id IS NOT NULL
");
$stmt->execute([$today, $thisYear]);
$birthdays = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($birthdays)) {
    echo "[" . date('Y-m-d H:i:s') . "] No birthdays today.\n";
    exit(0);
}

$settings = (new class extends \Controller {
    public function run(): array { return $this->settings(); }
    public function index(): void {}
})->run();

$school   = $settings['school_name'] ?? 'Our School';
$currency = $settings['currency']    ?? 'NGN';
$sent = 0;
$failed = 0;

foreach ($birthdays as $b) {
    $studentName = trim($b['student_first'] . ' ' . $b['student_last']);
    $parentName  = trim($b['parent_first']  . ' ' . $b['parent_last']);
    $age         = $b['date_of_birth']
        ? (int)(new \DateTime($b['date_of_birth']))->diff(new \DateTime())->y
        : null;
    $ageStr = $age ? " (turning {$age})" : '';

    $subject = "🎂 Happy Birthday to {$studentName}! — {$school}";
    $body    = "
        <p>Dear <strong>{$parentName}</strong>,</p>
        <p>
          On behalf of the entire <strong>{$school}</strong> family, we warmly wish your
          child <strong>{$studentName}</strong>{$ageStr} a very
          <span style='color:#f59e0b;font-size:1.1em;'>Happy Birthday! 🎂🎉</span>
        </p>
        <p>
          May this new year of life be filled with joy, excellent academic achievements,
          good health, and wonderful memories. We are proud to have {$studentName} as part
          of our school community.
        </p>
        <p style='margin-top:24px;'>
          With warm wishes,<br>
          <strong>The {$school} Team</strong>
        </p>
    ";

    $ok = Mailer::send($b['parent_email'], $subject, $body);

    if ($ok) {
        // Mark year so we don't send again this year
        $db->prepare("UPDATE students SET last_birthday_wish_year = ? WHERE id = ?")
           ->execute([$thisYear, $b['student_id']]);

        // Push in-app notification to the parent
        $parentUserId = $db->prepare(
            "SELECT p.user_id FROM parents p JOIN student_parents sp ON sp.parent_id = p.id WHERE sp.student_id = ? LIMIT 1"
        );
        $parentUserId->execute([$b['student_id']]);
        $puid = $parentUserId->fetchColumn();
        if ($puid) {
            $db->prepare(
                "INSERT INTO notifications (user_id, title, body) VALUES (?, ?, ?)"
            )->execute([
                $puid,
                "🎂 Happy Birthday, {$studentName}!",
                "Today is {$studentName}'s birthday. Wishing them a wonderful day from all of us at {$school}!",
            ]);
        }

        $sent++;
        echo "[" . date('H:i:s') . "] ✓ Sent to {$b['parent_email']} for {$studentName}\n";
    } else {
        $failed++;
        echo "[" . date('H:i:s') . "] ✗ FAILED for {$studentName} → {$b['parent_email']}\n";
    }
}

echo "\n[" . date('Y-m-d H:i:s') . "] Done — Sent: {$sent}, Failed: {$failed}\n";
