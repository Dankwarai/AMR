<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;
use helpers\LedgerService;

class SalaryController extends \Controller
{
    /** Maps a deduction dtype to its liability account code. */
    private const DEDUCTION_ACCOUNTS = [
        'tax'     => '2010',
        'pension' => '2020',
        'loan'    => '2030',
        'other'   => '2030',
    ];

    public function index(): void
    {
        Gate::requireAny('salaries.view', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $salaries = $db->prepare(
            "SELECT s.*, u.first_name, u.last_name, u.email,
                    u.bank_name, u.account_number, u.account_name,
                    COALESCE(t.employee_id, CONCAT('STF-', u.id)) AS employee_id,
                    COALESCE(d.total, 0) AS total_deductions
             FROM salaries s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN teachers t ON t.user_id = u.id
             LEFT JOIN (
                 SELECT salary_id, SUM(amount) AS total FROM salary_deductions GROUP BY salary_id
             ) d ON d.salary_id = s.id"
            . ($sid ? " WHERE u.section_id=?" : "")
            . " ORDER BY s.created_at DESC"
        );
        $sid ? $salaries->execute([$sid]) : $salaries->execute();
        $salaries = $salaries->fetchAll();

        $deductions = [];
        $dRows = $db->query("SELECT * FROM salary_deductions ORDER BY id")->fetchAll();
        foreach ($dRows as $d) {
            $deductions[$d['salary_id']][] = $d;
        }

        $staff = $db->prepare(
            "SELECT u.id, u.first_name, u.last_name, r.display_name
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE r.name NOT IN ('student', 'parent') AND u.is_active = 1"
            . ($sid ? " AND u.section_id=?" : "")
            . " ORDER BY u.first_name"
        );
        $sid ? $staff->execute([$sid]) : $staff->execute();
        $staff = $staff->fetchAll();

        $settings = $this->settings();
        $this->view('finance/salaries', compact('salaries', 'deductions', 'staff', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('salaries.create', 'super_admin', 'accountant', 'proprietor');
        $amount = (float)$this->input('amount');
        if ($amount < 1000 || $amount > 10_000_000) {
            $_SESSION['error'] = 'Amount must be between NGN 1,000 and NGN 10,000,000.';
            $this->redirect('/finance/salaries');
        }
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $userId = (int)$this->input('user_id');
        if ($sid) {
            $check = $db->prepare("SELECT section_id FROM users WHERE id=?");
            $check->execute([$userId]);
            if ((int)$check->fetchColumn() !== $sid) {
                $_SESSION['error'] = 'Staff member does not belong to your section.';
                $this->redirect('/finance/salaries');
            }
        }

        $db->prepare(
            "INSERT INTO salaries (user_id, amount, month, status, recorded_by) VALUES (?,?,?,?,?)"
        )->execute([
            $userId,
            $amount,
            $this->input('month'),
            $this->input('status', 'pending'),
            Auth::user()['id']
        ]);

        $_SESSION['success'] = 'Salary record created.';
        $this->redirect('/finance/salaries');
    }

    // -------------------------------------------------------
    // Deductions (tax, pension, loans) — pending salaries only
    // -------------------------------------------------------

    public function storeDeduction(): void
    {
        Gate::requireAny('salaries.create', 'super_admin', 'accountant', 'proprietor');
        $db       = \Database::connect();
        $salaryId = (int)$this->input('salary_id');
        $dtype    = $this->input('dtype', 'other');
        $label    = trim($this->input('label'));
        $amount   = (float)str_replace(',', '', $this->input('amount'));

        $salary = $this->pendingSalaryOr404($db, $salaryId);

        if (!in_array($dtype, array_keys(self::DEDUCTION_ACCOUNTS), true) || $label === '' || $amount <= 0) {
            $_SESSION['error'] = 'Invalid deduction — check the type, label and amount.';
            $this->redirect('/finance/salaries');
        }

        $sid = Auth::sectionId();
        if ($sid) {
            $uCheck = $db->prepare("SELECT section_id FROM users WHERE id=?");
            $uCheck->execute([$salary['user_id']]);
            if ((int)$uCheck->fetchColumn() !== $sid) {
                $_SESSION['error'] = 'Salary does not belong to your section.';
                $this->redirect('/finance/salaries');
            }
        }

        // Total deductions may not exceed the gross salary
        $existing = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM salary_deductions WHERE salary_id=?");
        $existing->execute([$salaryId]);
        if ((float)$existing->fetchColumn() + $amount > (float)$salary['amount']) {
            $_SESSION['error'] = 'Deductions would exceed the gross salary.';
            $this->redirect('/finance/salaries');
        }

        $db->prepare(
            "INSERT INTO salary_deductions (salary_id, dtype, label, amount) VALUES (?,?,?,?)"
        )->execute([$salaryId, $dtype, $label, $amount]);

        $this->audit('Added salary deduction', 'finance', [
            'salary_id' => $salaryId, 'dtype' => $dtype, 'label' => $label, 'amount' => $amount,
        ]);

        $_SESSION['success'] = 'Deduction added.';
        $this->redirect('/finance/salaries');
    }

    public function deleteDeduction(int $id): void
    {
        Gate::requireAny('salaries.create', 'super_admin', 'accountant', 'proprietor');
        $db  = \Database::connect();
        $row = $db->prepare(
            "SELECT sd.*, s.status, s.user_id FROM salary_deductions sd JOIN salaries s ON s.id = sd.salary_id WHERE sd.id=?"
        );
        $row->execute([$id]);
        $ded = $row->fetch();

        if (!$ded || $ded['status'] !== 'pending') {
            $_SESSION['error'] = 'Deduction not found or salary already paid.';
            $this->redirect('/finance/salaries');
        }

        $sid = Auth::sectionId();
        if ($sid) {
            $uCheck = $db->prepare("SELECT section_id FROM users WHERE id=?");
            $uCheck->execute([$ded['user_id']]);
            if ((int)$uCheck->fetchColumn() !== $sid) {
                $_SESSION['error'] = 'Salary does not belong to your section.';
                $this->redirect('/finance/salaries');
            }
        }

        $db->prepare("DELETE FROM salary_deductions WHERE id=?")->execute([$id]);
        $this->audit('Removed salary deduction', 'finance', $ded);

        $_SESSION['success'] = 'Deduction removed.';
        $this->redirect('/finance/salaries');
    }

    // -------------------------------------------------------

    public function markPaid(int $id): void
    {
        Gate::requireAny('salaries.pay', 'super_admin', 'accountant', 'proprietor');
        $db = \Database::connect();

        $row = $db->prepare("SELECT s.*, u.section_id FROM salaries s JOIN users u ON u.id=s.user_id WHERE s.id=?");
        $row->execute([$id]);
        $salary = $row->fetch();

        if (!$salary || $salary['status'] === 'paid') {
            $_SESSION['error'] = 'Salary not found or already paid.';
            $this->redirect('/finance/salaries');
        }

        $sid = Auth::sectionId();
        if ($sid && (int)$salary['section_id'] !== $sid) {
            $_SESSION['error'] = 'Salary does not belong to your section.';
            $this->redirect('/finance/salaries');
        }

        $db->prepare(
            "UPDATE salaries SET status='paid', payment_date=CURDATE() WHERE id=?"
        )->execute([$id]);

        try {
            $gross = (float)$salary['amount'];
            $lines = [['code' => '5000', 'debit' => $gross, 'credit' => 0]];

            // Credit each deduction to its liability account, remainder (net pay) to Bank
            $dStmt = $db->prepare(
                "SELECT dtype, SUM(amount) AS total FROM salary_deductions WHERE salary_id=? GROUP BY dtype"
            );
            $dStmt->execute([$id]);
            $totalDeductions = 0.0;
            foreach ($dStmt->fetchAll() as $d) {
                $code = self::DEDUCTION_ACCOUNTS[$d['dtype']] ?? '2030';
                $lines[] = ['code' => $code, 'debit' => 0, 'credit' => (float)$d['total']];
                $totalDeductions += (float)$d['total'];
            }
            $lines[] = ['code' => LedgerService::cashOrBankCode('bank'), 'debit' => 0, 'credit' => $gross - $totalDeductions];

            LedgerService::postLines(
                date('Y-m-d'),
                "Salary paid — {$salary['month']}",
                $lines,
                'salary',
                $id,
                $salary['section_id'] !== null ? (int)$salary['section_id'] : null,
                Auth::user()['id']
            );
        } catch (\Throwable $e) {
            error_log('Ledger post (markPaid salary) failed: ' . $e->getMessage());
        }

        $_SESSION['success'] = 'Salary marked as paid.';
        $this->redirect('/finance/salaries');
    }

    // -------------------------------------------------------
    // Payslip PDF
    // -------------------------------------------------------

    public function payslip(int $id): void
    {
        Gate::requireAny('salaries.view', 'super_admin', 'accountant', 'proprietor');
        $db = \Database::connect();

        $stmt = $db->prepare(
            "SELECT s.*, u.first_name, u.last_name, u.email,
                    u.bank_name, u.account_number, u.account_name, u.section_id,
                    COALESCE(t.employee_id, CONCAT('STF-', u.id)) AS employee_id
             FROM salaries s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN teachers t ON t.user_id = u.id
             WHERE s.id = ?"
        );
        $stmt->execute([$id]);
        $salary = $stmt->fetch();
        if (!$salary) $this->redirect('/finance/salaries');

        $sid = Auth::sectionId();
        if ($sid && (int)$salary['section_id'] !== $sid) {
            $_SESSION['error'] = 'Salary does not belong to your section.';
            $this->redirect('/finance/salaries');
        }

        $dStmt = $db->prepare("SELECT * FROM salary_deductions WHERE salary_id=? ORDER BY id");
        $dStmt->execute([$id]);
        $deductions = $dStmt->fetchAll();

        $settings = $this->settings();
        $isPdf    = true;

        ob_start();
        require APP . '/views/finance/payslip-pdf.php';
        $html = ob_get_clean();

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A5', 'portrait');
        $dompdf->render();
        $dompdf->stream('payslip-' . $salary['employee_id'] . '-' . preg_replace('/[^A-Za-z0-9]+/', '_', $salary['month']) . '.pdf', ['Attachment' => false]);
        exit;
    }

    // -------------------------------------------------------
    // Bulk: generate a month's payroll from the previous run
    // -------------------------------------------------------

    public function generateMonth(): void
    {
        Gate::requireAny('salaries.create', 'super_admin', 'accountant', 'proprietor');
        $db    = \Database::connect();
        $sid   = Auth::sectionId();
        $month = trim($this->input('month'));
        if ($month === '') {
            $_SESSION['error'] = 'Please enter the target month (e.g. August 2026).';
            $this->redirect('/finance/salaries');
        }

        // Most recent month that has salary rows (within section), other than the target itself
        $src = $db->prepare(
            "SELECT s.month FROM salaries s"
            . ($sid ? " JOIN users u ON u.id = s.user_id WHERE u.section_id=? AND s.month <> ?" : " WHERE s.month <> ?")
            . " ORDER BY s.id DESC LIMIT 1"
        );
        $sid ? $src->execute([$sid, $month]) : $src->execute([$month]);
        $sourceMonth = $src->fetchColumn();

        if (!$sourceMonth) {
            $_SESSION['error'] = 'No previous payroll month found to copy from.';
            $this->redirect('/finance/salaries');
        }

        $rows = $db->prepare(
            "SELECT s.* FROM salaries s"
            . ($sid ? " JOIN users u ON u.id = s.user_id WHERE u.section_id=?" : " WHERE 1=1")
            . " AND s.month = ?
               AND NOT EXISTS (SELECT 1 FROM salaries s2 WHERE s2.user_id = s.user_id AND s2.month = ?)"
        );
        $params = $sid ? [$sid, $sourceMonth, $month] : [$sourceMonth, $month];
        $rows->execute($params);
        $sourceRows = $rows->fetchAll();

        if (empty($sourceRows)) {
            $_SESSION['error'] = "Every staff member from {$sourceMonth} already has a {$month} record.";
            $this->redirect('/finance/salaries');
        }

        $insertSalary = $db->prepare(
            "INSERT INTO salaries (user_id, amount, month, status, recorded_by) VALUES (?,?,?,'pending',?)"
        );
        $copyDeductions = $db->prepare(
            "INSERT INTO salary_deductions (salary_id, dtype, label, amount)
             SELECT ?, dtype, label, amount FROM salary_deductions WHERE salary_id = ?"
        );

        $created = 0;
        foreach ($sourceRows as $r) {
            $insertSalary->execute([$r['user_id'], $r['amount'], $month, Auth::user()['id']]);
            $copyDeductions->execute([(int)$db->lastInsertId(), $r['id']]);
            $created++;
        }

        $this->audit('Generated payroll month', 'finance', [
            'from' => $sourceMonth, 'to' => $month, 'created' => $created,
        ]);

        $_SESSION['success'] = "Created {$created} pending salary record(s) for {$month} (copied from {$sourceMonth}).";
        $this->redirect('/finance/salaries');
    }

    public function exportCsv(): void
    {
        Gate::requireAny('salaries.view', 'super_admin', 'accountant', 'proprietor');
        $db    = \Database::connect();
        $sid   = Auth::sectionId();
        $month = $this->input('month', date('F Y'));

        $rows = $db->prepare(
            "SELECT u.first_name, u.last_name, u.email,
                    COALESCE(t.employee_id, CONCAT('STF-', u.id)) AS employee_id,
                    u.bank_name, u.account_number, u.account_name,
                    s.amount, s.month, s.status,
                    COALESCE(d.total, 0) AS total_deductions
             FROM salaries s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN teachers t ON t.user_id = u.id
             LEFT JOIN (
                 SELECT salary_id, SUM(amount) AS total FROM salary_deductions GROUP BY salary_id
             ) d ON d.salary_id = s.id
             WHERE s.month = ?"
            . ($sid ? " AND u.section_id=?" : "")
            . " ORDER BY u.first_name"
        );
        $params = $sid ? [$month, $sid] : [$month];
        $rows->execute($params);
        $data = $rows->fetchAll();

        $filename = 'payroll_' . str_replace(' ', '_', $month) . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Employee ID','Full Name','Email','Bank Name','Account Number','Account Name','Gross','Deductions','Net Pay','Month','Status']);
        foreach ($data as $r) {
            fputcsv($out, [
                $r['employee_id'],
                $r['first_name'] . ' ' . $r['last_name'],
                $r['email'],
                $r['bank_name'] ?? '',
                $r['account_number'] ?? '',
                $r['account_name'] ?? '',
                $r['amount'],
                $r['total_deductions'],
                $r['amount'] - $r['total_deductions'],
                $r['month'],
                $r['status'],
            ]);
        }
        fclose($out);
        exit;
    }

    private function pendingSalaryOr404(\PDO $db, int $salaryId): array
    {
        $row = $db->prepare("SELECT * FROM salaries WHERE id=?");
        $row->execute([$salaryId]);
        $salary = $row->fetch();
        if (!$salary || $salary['status'] !== 'pending') {
            $_SESSION['error'] = 'Salary not found or already paid — deductions can only change while pending.';
            $this->redirect('/finance/salaries');
        }
        return $salary;
    }
}
