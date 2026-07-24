<?php
namespace helpers;

class LedgerService
{
    private static array $accountIds = [];

    /**
     * Posts a balanced double-entry journal entry (one debit line, one credit line).
     * Failures are caught by the caller — ledger posting must never block the
     * underlying payment/salary/expense action.
     */
    public static function post(
        string $entryDate,
        string $description,
        string $debitCode,
        string $creditCode,
        float $amount,
        string $sourceType,
        ?int $sourceId,
        ?int $sectionId,
        ?int $userId
    ): int {
        if ($amount <= 0) return 0;
        return self::postLines($entryDate, $description, [
            ['code' => $debitCode,  'debit' => $amount, 'credit' => 0],
            ['code' => $creditCode, 'debit' => 0, 'credit' => $amount],
        ], $sourceType, $sourceId, $sectionId, $userId);
    }

    /**
     * Posts a balanced multi-line journal entry. Each line is
     * ['code' => account code, 'debit' => x, 'credit' => y].
     * Total debits must equal total credits (to the cent) or the post throws.
     */
    public static function postLines(
        string $entryDate,
        string $description,
        array $lines,
        string $sourceType,
        ?int $sourceId,
        ?int $sectionId,
        ?int $userId
    ): int {
        $lines = array_values(array_filter($lines, fn($l) =>
            round((float)($l['debit'] ?? 0), 2) > 0 || round((float)($l['credit'] ?? 0), 2) > 0
        ));
        if (empty($lines)) return 0;

        $totalDebit  = round(array_sum(array_map(fn($l) => (float)($l['debit'] ?? 0), $lines)), 2);
        $totalCredit = round(array_sum(array_map(fn($l) => (float)($l['credit'] ?? 0), $lines)), 2);
        if ($totalDebit !== $totalCredit) {
            throw new \RuntimeException("Unbalanced journal entry: debit {$totalDebit} vs credit {$totalCredit}");
        }

        $db = \Database::connect();
        // Resolve account codes before opening the transaction
        foreach ($lines as &$l) {
            $l['account_id'] = self::accountId($db, (string)$l['code']);
        }
        unset($l);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "INSERT INTO journal_entries (entry_date, description, source_type, source_id, section_id, created_by)
                 VALUES (?,?,?,?,?,?)"
            );
            $stmt->execute([$entryDate, $description, $sourceType, $sourceId, $sectionId, $userId]);
            $entryId = (int)$db->lastInsertId();

            $line = $db->prepare(
                "INSERT INTO journal_lines (journal_entry_id, account_id, debit, credit) VALUES (?,?,?,?)"
            );
            foreach ($lines as $l) {
                $line->execute([$entryId, $l['account_id'], round((float)($l['debit'] ?? 0), 2), round((float)($l['credit'] ?? 0), 2)]);
            }

            $db->commit();
            return $entryId;
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log("LedgerService::postLines error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * True if a journal entry already exists for this source (used by the
     * one-time backfill script to stay idempotent on re-run).
     */
    public static function alreadyPosted(string $sourceType, int $sourceId): bool
    {
        $stmt = \Database::connect()->prepare(
            "SELECT id FROM journal_entries WHERE source_type=? AND source_id=? LIMIT 1"
        );
        $stmt->execute([$sourceType, $sourceId]);
        return (bool)$stmt->fetchColumn();
    }

    public static function mapFeeCategoryToAccount(string $category): string
    {
        $cat = strtolower($category);
        if (str_contains($cat, 'tuition'))  return '4000';
        if (str_contains($cat, 'transport')) return '4010';
        if (str_contains($cat, 'hostel'))    return '4020';
        return '4030';
    }

    public static function cashOrBankCode(string $paymentMethod): string
    {
        return $paymentMethod === 'cash' ? '1000' : '1010';
    }

    private static function accountId(\PDO $db, string $code): int
    {
        if (isset(self::$accountIds[$code])) {
            return self::$accountIds[$code];
        }
        $stmt = $db->prepare("SELECT id FROM chart_of_accounts WHERE code=?");
        $stmt->execute([$code]);
        $id = $stmt->fetchColumn();
        if (!$id) {
            throw new \RuntimeException("Unknown chart of accounts code: {$code}");
        }
        return self::$accountIds[$code] = (int)$id;
    }
}
