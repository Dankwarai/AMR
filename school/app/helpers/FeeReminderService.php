<?php
namespace helpers;

class FeeReminderService
{
    /**
     * Builds and sends the outstanding-fee reminder email for one student/term,
     * and logs it to fee_reminder_log on success. Shared by the manual
     * "Send Reminder" button (FinanceController::sendFeeReminder) and the
     * automated cron/fee_reminders.php script.
     *
     * @return array{type:string, sent:bool, message:string, balance:float, email:?string}
     */
    public static function sendForStudent(int $studentId, int $termId, array $settings, ?int $actorUserId = null): array
    {
        $db = \Database::connect();

        $row = $db->prepare("
            SELECT su.first_name, su.last_name, st.student_id AS sid,
                   pu.email AS parent_email, pu.phone AS parent_phone,
                   pu.first_name AS parent_first, pu.last_name AS parent_last
            FROM students st
            JOIN users su ON su.id = st.user_id
            LEFT JOIN student_parents sp ON sp.student_id = st.id
            LEFT JOIN parents p ON p.id = sp.parent_id
            LEFT JOIN users pu ON pu.id = p.user_id
            WHERE st.id = ?
            LIMIT 1
        ");
        $row->execute([$studentId]);
        $student = $row->fetch();

        if (!$student || empty($student['parent_email'])) {
            return ['type' => 'no_email', 'sent' => false, 'message' => 'No parent email found for this student.', 'balance' => 0.0, 'email' => null];
        }

        $balRow = $db->prepare("
            SELECT vsf.category, vsf.net_amount AS amount,
                   COALESCE(SUM(p.amount_paid), 0) AS paid,
                   vsf.net_amount - COALESCE(SUM(p.amount_paid), 0) AS balance
            FROM v_student_fees vsf
            LEFT JOIN payments p ON p.fee_id = vsf.fee_id AND p.student_id = vsf.student_id
            WHERE vsf.student_id = ? AND vsf.term_id = ?
            GROUP BY vsf.fee_id, vsf.category, vsf.net_amount
            HAVING balance > 0
        ");
        $balRow->execute([$studentId, $termId]);
        $outstanding = $balRow->fetchAll();

        if (empty($outstanding)) {
            return ['type' => 'no_balance', 'sent' => false, 'message' => 'No outstanding balance — reminder not sent.', 'balance' => 0.0, 'email' => $student['parent_email']];
        }

        $termRow   = $db->prepare("SELECT start_date FROM terms WHERE id=?");
        $termRow->execute([$termId]);
        $termStart = $termRow->fetchColumn();
        $dueDate   = self::dueDate($termStart ?: null, (int)($settings['fee_due_day'] ?? 15));

        $currency    = $settings['currency'] ?? 'NGN';
        $school      = $settings['school_name'] ?? 'Our School';
        $studentName = trim($student['first_name'] . ' ' . $student['last_name']);
        $parentName  = trim($student['parent_first'] . ' ' . $student['parent_last']);

        $rows = '';
        $totalBalance = 0;
        foreach ($outstanding as $o) {
            $rows .= "<tr>
                <td style='padding:6px 12px;border-bottom:1px solid #eee;'>{$o['category']}</td>
                <td style='padding:6px 12px;border-bottom:1px solid #eee;'>{$currency} " . number_format($o['amount'], 2) . "</td>
                <td style='padding:6px 12px;border-bottom:1px solid #eee;'>{$currency} " . number_format($o['paid'], 2) . "</td>
                <td style='padding:6px 12px;border-bottom:1px solid #eee;color:#dc2626;font-weight:600;'>{$currency} " . number_format($o['balance'], 2) . "</td>
            </tr>";
            $totalBalance += $o['balance'];
        }

        $dueLine = $dueDate
            ? "<p>Payment is due by <strong>" . date('d M Y', strtotime($dueDate)) . "</strong>.</p>"
            : '';

        $subject = "School Fees Reminder — {$studentName} | {$school}";
        $body    = "
            <p>Dear <strong>{$parentName}</strong>,</p>
            <p>This is a friendly reminder that the following school fees for <strong>{$studentName}</strong>
               remain outstanding for the current term.</p>
            <table style='width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;'>
              <thead>
                <tr style='background:#f3f4f6;'>
                  <th style='padding:8px 12px;text-align:left;'>Category</th>
                  <th style='padding:8px 12px;text-align:left;'>Total</th>
                  <th style='padding:8px 12px;text-align:left;'>Paid</th>
                  <th style='padding:8px 12px;text-align:left;'>Balance</th>
                </tr>
              </thead>
              <tbody>{$rows}</tbody>
              <tfoot>
                <tr>
                  <td colspan='3' style='padding:8px 12px;font-weight:600;'>Total Outstanding</td>
                  <td style='padding:8px 12px;color:#dc2626;font-weight:700;'>{$currency} " . number_format($totalBalance, 2) . "</td>
                </tr>
              </tfoot>
            </table>
            {$dueLine}
            <p>Please make payment at the school finance office at your earliest convenience.
               If you have already made arrangements with our accountant, please disregard this notice.</p>
            <p>Thank you for your continued support.</p>
            <p><strong>The {$school} Finance Office</strong></p>
        ";

        $ok = \helpers\Mailer::send($student['parent_email'], $subject, $body);

        if ($ok) {
            $db->prepare("INSERT INTO fee_reminder_log (student_id, term_id, sent_by) VALUES (?,?,?)")
               ->execute([$studentId, $termId, $actorUserId]);

            // SMS is best-effort: only when a gateway is configured, never fatal
            if (!empty($student['parent_phone']) && trim($settings['sms_gateway'] ?? '') !== '') {
                $smsText = ($settings['school_name'] ?? 'School') . ": {$currency} "
                    . number_format($totalBalance, 2) . " school fees outstanding for {$studentName}"
                    . ($dueDate ? ', due ' . date('d M Y', strtotime($dueDate)) : '') . '.';
                Sms::send($student['parent_phone'], $smsText, $settings);
            }
        }

        return [
            'type'    => 'attempted',
            'sent'    => $ok,
            'message' => $ok
                ? "Fee reminder sent to {$student['parent_email']}."
                : 'Failed to send email — check SMTP settings.',
            'balance' => $totalBalance,
            'email'   => $student['parent_email'],
        ];
    }

    /**
     * The feeDueDay-th day of the term's start month (clamped to that month's length).
     */
    public static function dueDate(?string $termStartDate, int $feeDueDay): ?string
    {
        if (!$termStartDate) return null;
        $ts      = strtotime($termStartDate);
        if ($ts === false) return null;
        $year    = (int)date('Y', $ts);
        $month   = (int)date('n', $ts);
        $lastDay = (int)date('t', $ts);
        $day     = max(1, min($feeDueDay, $lastDay));
        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    /**
     * True if the student has an installment plan covering this term's fees
     * and their payments are keeping pace with it. The plan's installments
     * are spread evenly between the term's start and end dates; the student
     * is "on track" when total paid >= net owed × (elapsed periods / installments).
     */
    public static function isOnTrackWithPlan(int $studentId, int $termId): bool
    {
        $db = \Database::connect();

        $term = $db->prepare("SELECT start_date, end_date FROM terms WHERE id=?");
        $term->execute([$termId]);
        $term = $term->fetch();
        if (!$term || !$term['start_date'] || !$term['end_date']) return false;

        $plan = $db->prepare("
            SELECT MAX(fip.installments) AS installments
            FROM fee_installment_plans fip
            JOIN fee_structures fs ON fs.id = fip.fee_id
            WHERE fip.student_id = ? AND fs.term_id = ?
        ");
        $plan->execute([$studentId, $termId]);
        $installments = (int)$plan->fetchColumn();
        if ($installments < 2) return false;

        $start = strtotime($term['start_date']);
        $end   = strtotime($term['end_date']);
        if ($end <= $start) return false;

        $elapsed = max(0.0, min(1.0, (time() - $start) / ($end - $start)));
        $periodsDue = min($installments, (int)ceil($elapsed * $installments));

        $owed = $db->prepare("SELECT COALESCE(SUM(net_amount),0) FROM v_student_fees WHERE student_id=? AND term_id=?");
        $owed->execute([$studentId, $termId]);
        $totalOwed = (float)$owed->fetchColumn();
        if ($totalOwed <= 0) return true;

        $paid = $db->prepare("
            SELECT COALESCE(SUM(p.amount_paid),0)
            FROM payments p
            JOIN fee_structures fs ON fs.id = p.fee_id
            WHERE p.student_id = ? AND fs.term_id = ?
        ");
        $paid->execute([$studentId, $termId]);
        $totalPaid = (float)$paid->fetchColumn();

        $expectedByNow = $totalOwed * $periodsDue / $installments;
        return $totalPaid >= $expectedByNow;
    }

    public static function lastReminderSent(int $studentId, int $termId): ?string
    {
        $stmt = \Database::connect()->prepare(
            "SELECT MAX(sent_at) FROM fee_reminder_log WHERE student_id=? AND term_id=?"
        );
        $stmt->execute([$studentId, $termId]);
        $val = $stmt->fetchColumn();
        return $val ?: null;
    }
}
