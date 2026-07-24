<?php
namespace models;

class Result extends \Model
{
    protected string $table = 'results';

    public function forClass(int $classId, int $termId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.first_name, u.last_name, st.student_id,
                    sub.name AS subject_name
             FROM results r
             JOIN students st  ON st.id  = r.student_id
             JOIN users u      ON u.id   = st.user_id
             JOIN subjects sub ON sub.id = r.subject_id
             WHERE r.class_id = ? AND r.term_id = ?
             ORDER BY u.first_name, sub.name"
        );
        $stmt->execute([$classId, $termId]);
        return $stmt->fetchAll();
    }

    public function forStudent(int $studentId, int $termId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, sub.name AS subject_name
             FROM results r
             JOIN subjects sub ON sub.id = r.subject_id
             WHERE r.student_id = ? AND r.term_id = ?
             ORDER BY sub.name"
        );
        $stmt->execute([$studentId, $termId]);
        return $stmt->fetchAll();
    }

    public function upsert(array $data): void
    {
        $status = $data['status'] ?? 'draft';
        $this->db->prepare(
            "INSERT INTO results (student_id, subject_id, class_id, term_id, ca1, ca2, assignment, midterm, exam, grade, remark, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
               ca1=VALUES(ca1), ca2=VALUES(ca2), assignment=VALUES(assignment),
               midterm=VALUES(midterm), exam=VALUES(exam),
               grade=VALUES(grade), remark=VALUES(remark),
               status=IF(status='approved', status, VALUES(status))"
        )->execute([
            $data['student_id'], $data['subject_id'], $data['class_id'], $data['term_id'],
            $data['ca1'], $data['ca2'], $data['assignment'], $data['midterm'], $data['exam'],
            $data['grade'], $data['remark'], $status,
        ]);
    }

    public function autoGrade(int $total, array $scale): array
    {
        foreach ($scale as $row) {
            if ($total >= $row['min_score'] && $total <= $row['max_score']) {
                return ['grade' => $row['grade'], 'remark' => $row['remark']];
            }
        }
        return ['grade' => 'F', 'remark' => 'Fail'];
    }

    public function computePositions(int $classId, int $termId): void
    {
        // Rank by average total across subjects
        $stmt = $this->db->prepare(
            "SELECT student_id, AVG(total) AS avg_total
             FROM results WHERE class_id = ? AND term_id = ?
             GROUP BY student_id ORDER BY avg_total DESC"
        );
        $stmt->execute([$classId, $termId]);
        $rows = $stmt->fetchAll();
        
        $upd  = $this->db->prepare(
            "UPDATE results SET position = ? WHERE student_id = ? AND class_id = ? AND term_id = ?"
        );

        $rank = 0;
        $prevAvg = -1;
        $count = 0;

        foreach ($rows as $index => $row) {
            $count++;
            $currentAvg = (float)$row['avg_total'];
            
            if ($currentAvg !== $prevAvg) {
                $rank = $count;
            }
            
            $upd->execute([$rank, $row['student_id'], $classId, $termId]);
            $prevAvg = $currentAvg;
        }
    }

    public function approveAll(int $classId, int $termId): void
    {
        $this->db->prepare(
            "UPDATE results SET is_approved = 1 WHERE class_id = ? AND term_id = ?"
        )->execute([$classId, $termId]);
    }
}
