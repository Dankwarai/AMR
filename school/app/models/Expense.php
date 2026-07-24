<?php
namespace models;

class Expense extends \Model
{
    protected string $table = 'expenses';

    public function allWithAccount(?int $sectionId = null): array
    {
        $sql = "SELECT e.*, coa.name AS account_name, coa.code AS account_code,
                       CONCAT(ru.first_name,' ',ru.last_name) AS recorded_by_name,
                       CONCAT(au.first_name,' ',au.last_name) AS approved_by_name
                FROM expenses e
                JOIN chart_of_accounts coa ON coa.id = e.account_id
                LEFT JOIN users ru ON ru.id = e.recorded_by
                LEFT JOIN users au ON au.id = e.approved_by";
        $params = [];
        if ($sectionId !== null) { $sql .= " WHERE e.section_id=?"; $params[] = $sectionId; }
        $sql .= " ORDER BY e.expense_date DESC, e.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function totalsByStatus(?int $sectionId = null): array
    {
        $sql = "SELECT status, COALESCE(SUM(amount),0) AS total FROM expenses";
        $params = [];
        if ($sectionId !== null) { $sql .= " WHERE section_id=?"; $params[] = $sectionId; }
        $sql .= " GROUP BY status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function totalByCategory(string $from, string $to, ?int $sectionId = null): array
    {
        $sql = "SELECT coa.name AS category, COALESCE(SUM(e.amount),0) AS total
                FROM expenses e
                JOIN chart_of_accounts coa ON coa.id = e.account_id
                WHERE e.status='paid' AND e.expense_date BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($sectionId !== null) { $sql .= " AND e.section_id=?"; $params[] = $sectionId; }
        $sql .= " GROUP BY coa.id, coa.name ORDER BY total DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
