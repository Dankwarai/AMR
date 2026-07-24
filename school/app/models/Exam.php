<?php
namespace models;

class Exam extends \Model
{
    protected string $table = 'exams';

    /** Override find() to always include subject/class/term names */
    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, sub.name AS subject_name, c.name AS class_name, c.arm,
                    t.name AS term_name
             FROM exams e
             JOIN subjects sub ON sub.id = e.subject_id
             JOIN classes c    ON c.id   = e.class_id
             JOIN terms t      ON t.id   = e.term_id
             WHERE e.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function all(string $where = '', array $params = []): array
    {
        $sql = "SELECT e.*, sub.name AS subject_name, c.name AS class_name, c.arm, t.name AS term_name,
                       COUNT(q.id) AS question_count
                FROM exams e
                JOIN subjects sub ON sub.id = e.subject_id
                JOIN classes c    ON c.id   = e.class_id
                JOIN terms t      ON t.id   = e.term_id
                LEFT JOIN exam_questions q ON q.exam_id = e.id";
        if ($where) $sql .= " WHERE {$where}";
        $sql .= " GROUP BY e.id ORDER BY e.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function questions(int $examId, bool $randomize = false): array
    {
        $sql  = "SELECT * FROM exam_questions WHERE exam_id = ?";
        if ($randomize) $sql .= " ORDER BY RAND()";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$examId]);
        return $stmt->fetchAll();
    }

    public function studentResult(int $examId, int $studentId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT er.*, e.external_type_id FROM exam_results er
             JOIN exams e ON e.id = er.exam_id
             WHERE er.exam_id = ? AND er.student_id = ?"
        );
        $stmt->execute([$examId, $studentId]);
        return $stmt->fetch();
    }

    public function leaderboard(int $examId): array
    {
        $stmt = $this->db->prepare(
            "SELECT er.score, er.external_grade, u.first_name, u.last_name, st.student_id
             FROM exam_results er
             JOIN students st ON st.id = er.student_id
             JOIN users u     ON u.id  = st.user_id
             WHERE er.exam_id = ?
             ORDER BY er.score DESC"
        );
        $stmt->execute([$examId]);
        return $stmt->fetchAll();
    }
}
