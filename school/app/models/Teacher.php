<?php
namespace models;

class Teacher extends \Model
{
    protected string $table = 'teachers';

    public function all(string $where = '', array $params = []): array
    {
        $sql = "SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.avatar, u.is_active, u.created_at,
                       s.name AS section_name
                FROM teachers t
                JOIN users u ON u.id = t.user_id
                LEFT JOIN sections s ON s.id = u.section_id";
        if ($where) $sql .= " WHERE {$where}";
        $sql .= " ORDER BY u.first_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findWithUser(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.avatar, u.is_active, u.section_id,
                    s.name AS section_name
             FROM teachers t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN sections s ON s.id = u.section_id
             WHERE t.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function assignedSubjects(int $teacherUserId): array
    {
        $stmt = $this->db->prepare(
            "SELECT cs.class_id, c.name AS class_name, s.name AS subject_name
             FROM class_subjects cs
             JOIN classes c ON c.id = cs.class_id
             JOIN subjects s ON s.id = cs.subject_id
             WHERE cs.teacher_id = ?"
        );
        $stmt->execute([$teacherUserId]);
        return $stmt->fetchAll();
    }

    public function countBySection(): array
    {
        $stmt = $this->db->query(
            "SELECT s.name AS section, COUNT(t.id) AS total
             FROM teachers t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN sections s ON s.id = u.section_id
             GROUP BY s.name"
        );
        return $stmt->fetchAll();
    }
}
