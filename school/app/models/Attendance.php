<?php
namespace models;

class Attendance extends \Model
{
    protected string $table = 'attendance';

    public function forClass(int $classId, string $date): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS user_id, u.first_name, u.last_name, st.student_id, st.id AS student_db_id,
                    a.status, a.id AS attendance_id
             FROM students st
             JOIN users u ON u.id = st.user_id
             LEFT JOIN attendance a ON a.user_id = u.id AND a.date = ?
             WHERE st.class_id = ?
             ORDER BY u.first_name"
        );
        $stmt->execute([$date, $classId]);
        return $stmt->fetchAll();
    }

    public function summary(int $userId, string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT status, COUNT(*) AS total
             FROM attendance
             WHERE user_id = ? AND date BETWEEN ? AND ?
             GROUP BY status"
        );
        $stmt->execute([$userId, $from, $to]);
        $rows = $stmt->fetchAll();
        $out  = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
        foreach ($rows as $r) $out[$r['status']] = $r['total'];
        return $out;
    }

    public function classReport(int $classId, string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.first_name, u.last_name, st.student_id,
                    SUM(a.status='present') AS present,
                    SUM(a.status='absent')  AS absent,
                    SUM(a.status='late')    AS late,
                    COUNT(a.id)             AS total_days
             FROM students st
             JOIN users u ON u.id = st.user_id
             LEFT JOIN attendance a ON a.user_id = u.id AND a.date BETWEEN ? AND ?
             WHERE st.class_id = ?
             GROUP BY st.id ORDER BY u.first_name"
        );
        $stmt->execute([$from, $to, $classId]);
        return $stmt->fetchAll();
    }
}
