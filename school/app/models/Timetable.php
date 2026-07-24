<?php
namespace models;

class Timetable extends \Model
{
    protected string $table = 'timetable';

    public function forClass(int $classId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, sub.name AS subject_name, u.first_name, u.last_name
             FROM timetable t
             JOIN subjects sub ON sub.id = t.subject_id
             JOIN users u      ON u.id   = t.teacher_id
             WHERE t.class_id = ?
             ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.start_time"
        );
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }

    public function forTeacher(int $teacherUserId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, sub.name AS subject_name, c.name AS class_name, c.arm
             FROM timetable t
             JOIN subjects sub ON sub.id = t.subject_id
             JOIN classes c    ON c.id   = t.class_id
             WHERE t.teacher_id = ?
             ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.start_time"
        );
        $stmt->execute([$teacherUserId]);
        return $stmt->fetchAll();
    }

    public function hasConflict(int $classId, string $day, string $start, string $end, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM timetable
                WHERE class_id = ? AND day = ?
                AND start_time < ? AND end_time > ?";
        $params = [$classId, $day, $end, $start];
        if ($excludeId) { $sql .= " AND id != ?"; $params[] = $excludeId; }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }
}
