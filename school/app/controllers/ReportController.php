<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class ReportController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('reports.view', 'super_admin','principal','vice_principal','exams_officer');
        $db       = \Database::connect();
        $settings = $this->settings();
        $sid      = Auth::sectionId();

        $stats = [];
        $s = $db->prepare("SELECT COUNT(*) FROM students st JOIN users u ON u.id=st.user_id WHERE u.is_active=1" . ($sid ? " AND st.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['students'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id=t.user_id WHERE u.is_active=1" . ($sid ? " AND u.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['teachers'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM classes" . ($sid ? " WHERE section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['classes'] = $s->fetchColumn();

        $s = $db->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM payments p" . ($sid ? " JOIN students st ON st.id=p.student_id WHERE st.section_id=?" : ""));
        $s->execute($sid ? [$sid] : []);
        $stats['collected'] = $s->fetchColumn();

        // Students per section
        $secSql = "SELECT s.name AS section, COUNT(st.id) AS total FROM students st JOIN users u ON u.id=st.user_id JOIN sections s ON s.id=st.section_id WHERE u.is_active=1";
        $secParams = [];
        if ($sid) { $secSql .= " AND s.id=?"; $secParams[] = $sid; }
        $secSql .= " GROUP BY s.id, s.name";
        $secStmt = $db->prepare($secSql);
        $secStmt->execute($secParams);
        $bySection = $secStmt->fetchAll();

        // Attendance rate (last 30 days)
        $attSql = "SELECT a.status, COUNT(*) AS total FROM attendance a JOIN users u ON u.id=a.user_id WHERE u.is_active=1 AND a.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $attParams = [];
        if ($sid) { $attSql .= " AND u.section_id=?"; $attParams[] = $sid; }
        $attSql .= " GROUP BY a.status";
        $attStmt = $db->prepare($attSql);
        $attStmt->execute($attParams);
        $attRate = $attStmt->fetchAll();

        // Top 5 students by avg result
        $topSql = "SELECT u.first_name, u.last_name, st.student_id, c.name AS class_name, ROUND(AVG(r.total),1) AS avg_score FROM results r JOIN students st ON st.id = r.student_id JOIN users u ON u.id = st.user_id JOIN classes c ON c.id = st.class_id WHERE u.is_active=1";
        $topParams = [];
        if ($sid) { $topSql .= " AND c.section_id=?"; $topParams[] = $sid; }
        $topSql .= " GROUP BY st.id, u.first_name, u.last_name, st.student_id, c.name ORDER BY avg_score DESC LIMIT 5";
        $topStmt = $db->prepare($topSql);
        $topStmt->execute($topParams);
        $topStudents = $topStmt->fetchAll();

        // Monthly fee collection
        $feeSql = "SELECT DATE_FORMAT(p.payment_date,'%Y-%m') AS month_key, DATE_FORMAT(MIN(p.payment_date),'%b %Y') AS month, SUM(p.amount_paid) AS total FROM payments p";
        $feeParams = [];
        if ($sid) { $feeSql .= " JOIN students st ON st.id=p.student_id"; }
        $feeSql .= " WHERE p.payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
        if ($sid) { $feeSql .= " AND st.section_id=?"; $feeParams[] = $sid; }
        $feeSql .= " GROUP BY month_key ORDER BY month_key";
        $feeStmt = $db->prepare($feeSql);
        $feeStmt->execute($feeParams);
        $monthlyFees = $feeStmt->fetchAll();

        $this->view('reports/index', compact('stats','bySection','attRate','topStudents','monthlyFees','settings'));
    }
}
