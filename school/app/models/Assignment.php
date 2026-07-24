<?php
namespace models;

class Assignment extends \Model
{
    protected string $table = 'assignments';

    public function all(string $where = '', array $params = []): array
    {
        $sql = "SELECT a.*, sub.name AS subject_name, c.name AS class_name, c.arm,
                       u.first_name, u.last_name,
                       COUNT(s.id) AS submission_count
                FROM assignments a
                JOIN subjects sub ON sub.id = a.subject_id
                JOIN classes c    ON c.id   = a.class_id
                JOIN users u      ON u.id   = a.teacher_id
                LEFT JOIN assignment_submissions s ON s.assignment_id = a.id";
        if ($where) $sql .= " WHERE {$where}";
        $sql .= " GROUP BY a.id ORDER BY a.due_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function submissions(int $assignmentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, u.first_name, u.last_name, st.student_id
             FROM assignment_submissions s
             JOIN students st ON st.id = s.student_id
             JOIN users u     ON u.id  = st.user_id
             WHERE s.assignment_id = ?
             ORDER BY s.submitted_at DESC"
        );
        $stmt->execute([$assignmentId]);
        return $stmt->fetchAll();
    }
}
