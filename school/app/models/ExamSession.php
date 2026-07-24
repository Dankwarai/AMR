<?php
namespace models;

class ExamSession extends \Model
{
    protected string $table = 'exam_sessions';

    public function forExam(int $examId): array
    {
        $stmt = $this->db->prepare(
            "SELECT es.*, u.first_name, u.last_name
             FROM exam_sessions es
             LEFT JOIN users u ON u.id = es.invigilator_id
             WHERE es.exam_id = ?
             ORDER BY es.date, es.start_time"
        );
        $stmt->execute([$examId]);
        return $stmt->fetchAll();
    }

    public function hasClash(int $classId, string $date, string $start, string $end, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM exam_sessions es
                JOIN exams e ON e.id = es.exam_id
                WHERE e.class_id = ? AND es.date = ?
                AND es.start_time < ? AND es.end_time > ?";
        $params = [$classId, $date, $end, $start];
        if ($excludeId) {
            $sql .= " AND es.id != ?";
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    public function calendar(int $sectionId = 0, string $startDate = '', string $endDate = ''): array
    {
        $sql = "SELECT es.*, e.title AS exam_title, sub.name AS subject_name,
                       c.name AS class_name, c.arm,
                       invg.first_name AS invigilator_first, invg.last_name AS invigilator_last
                FROM exam_sessions es
                JOIN exams e ON e.id = es.exam_id
                JOIN subjects sub ON sub.id = e.subject_id
                JOIN classes c ON c.id = e.class_id
                LEFT JOIN users invg ON invg.id = es.invigilator_id
                WHERE 1=1";
        $params = [];
        if ($sectionId > 0) {
            $sql .= " AND c.section_id = ?";
            $params[] = $sectionId;
        }
        if ($startDate) {
            $sql .= " AND es.date >= ?";
            $params[] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND es.date <= ?";
            $params[] = $endDate;
        }
        $sql .= " ORDER BY es.date, es.start_time";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
