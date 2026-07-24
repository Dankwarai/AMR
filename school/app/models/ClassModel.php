<?php
namespace models;

class ClassModel extends \Model
{
    protected string $table = 'classes';

    public function all(string $where = '', array $params = []): array
    {
        $sql = "SELECT c.*, s.name AS section_name,
                       COUNT(DISTINCT st.id) AS student_count,
                       COUNT(DISTINCT cs.subject_id) AS subject_count,
                       CONCAT(cm.first_name,' ',cm.last_name) AS class_master_name
                FROM classes c
                JOIN sections s ON s.id = c.section_id
                LEFT JOIN students st ON st.class_id = c.id
                LEFT JOIN class_subjects cs ON cs.class_id = c.id
                LEFT JOIN users cm ON cm.id = c.class_master_id";
        if ($where) $sql .= " WHERE {$where}";
        $sql .= " GROUP BY c.id ORDER BY s.name, c.name, c.arm";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function subjects(int $classId): array
    {
        $stmt = $this->db->prepare(
            "SELECT cs.*, sub.name AS subject_name, sub.code,
                    u.first_name, u.last_name
             FROM class_subjects cs
             JOIN subjects sub ON sub.id = cs.subject_id
             LEFT JOIN users u ON u.id = cs.teacher_id
             WHERE cs.class_id = ?"
        );
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }
}
