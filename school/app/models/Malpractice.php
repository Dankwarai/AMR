<?php
namespace models;

class Malpractice extends \Model
{
    protected string $table = 'exam_malpractices';

    public function forExam(int $examId): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.*, u.first_name, u.last_name, st.student_id as reg_no,
                    e.title AS exam_title
             FROM exam_malpractices m
             JOIN students st ON st.id = m.student_id
             JOIN users u ON u.id = st.user_id
             JOIN exams e ON e.id = m.exam_id
             WHERE m.exam_id = ?
             ORDER BY m.created_at DESC"
        );
        $stmt->execute([$examId]);
        return $stmt->fetchAll();
    }

    public function allFiltered(string $where = '', array $params = []): array
    {
        $sql = "SELECT m.*, u.first_name, u.last_name, st.student_id as reg_no,
                       e.title AS exam_title, sub.name AS subject_name
                FROM exam_malpractices m
                JOIN students st ON st.id = m.student_id
                JOIN users u ON u.id = st.user_id
                JOIN exams e ON e.id = m.exam_id
                JOIN subjects sub ON sub.id = e.subject_id";
        if ($where) $sql .= " WHERE $where";
        $sql .= " ORDER BY m.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
