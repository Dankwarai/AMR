<?php
namespace models;

class Finance extends \Model
{
    protected string $table = 'payments';

    public function allPayments(string $where = '', array $params = []): array
    {
        $sql = "SELECT p.*, u.first_name, u.last_name, st.student_id,
                       f.category, f.amount AS fee_amount, c.name AS class_name
                FROM payments p
                JOIN students st ON st.id = p.student_id
                JOIN users u     ON u.id  = st.user_id
                JOIN fee_structures f ON f.id = p.fee_id
                JOIN classes c   ON c.id  = st.class_id";
        if ($where) $sql .= " WHERE {$where}";
        $sql .= " ORDER BY p.payment_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function feeStructures(): array
    {
        $stmt = $this->db->query(
            "SELECT f.*, c.name AS class_name, c.arm, t.name AS term_name
             FROM fee_structures f
             JOIN classes c ON c.id = f.class_id
             JOIN terms t   ON t.id = f.term_id
             ORDER BY c.name, f.category"
        );
        return $stmt->fetchAll();
    }

    public function studentBalance(int $studentId, int $termId): array
    {
        $stmt = $this->db->prepare(
            "SELECT vsf.category, vsf.net_amount AS owed,
                    COALESCE(SUM(p.amount_paid), 0) AS paid
             FROM v_student_fees vsf
             LEFT JOIN payments p ON p.fee_id = vsf.fee_id AND p.student_id = vsf.student_id
             WHERE vsf.student_id = ? AND vsf.term_id = ?
             GROUP BY vsf.fee_id, vsf.category, vsf.net_amount"
        );
        $stmt->execute([$studentId, $termId]);
        return $stmt->fetchAll();
    }

    public function totalCollected(): float
    {
        return (float)$this->db->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();
    }

    public function debtors(int $termId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.first_name, u.last_name, st.student_id, c.name AS class_name,
                    SUM(vsf.net_amount) AS total_owed,
                    COALESCE(SUM(paid.amt),0) AS total_paid
             FROM v_student_fees vsf
             JOIN students st ON st.id = vsf.student_id
             JOIN users u ON u.id = st.user_id
             JOIN classes c ON c.id = st.class_id
             LEFT JOIN (
                 SELECT student_id, fee_id, SUM(amount_paid) AS amt
                 FROM payments GROUP BY student_id, fee_id
             ) paid ON paid.student_id = vsf.student_id AND paid.fee_id = vsf.fee_id
             WHERE vsf.term_id = ?
             GROUP BY st.id
             HAVING total_paid < total_owed
             ORDER BY (total_owed - total_paid) DESC"
        );
        $stmt->execute([$termId]);
        return $stmt->fetchAll();
    }
}
