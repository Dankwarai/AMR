<?php
namespace controllers;

use models\Finance;
use middleware\Auth;
use helpers\Gate;
use helpers\LedgerService;

class FinanceController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('finance.view_payments', 'super_admin','principal','head_master','accountant');
        $db      = \Database::connect();
        $sid     = Auth::sectionId();

        $paySql = "SELECT p.*, u.first_name, u.last_name, st.student_id AS sid, c.name AS class_name, fs.category FROM payments p JOIN students st ON st.id = p.student_id JOIN users u ON u.id = st.user_id JOIN classes c ON c.id = st.class_id JOIN fee_structures fs ON fs.id = p.fee_id WHERE 1=1";
        $payParams = [];
        if ($sid) { $paySql .= " AND c.section_id=?"; $payParams[] = $sid; }
        $paySql .= " ORDER BY p.created_at DESC";
        $payStmt = $db->prepare($paySql);
        $payStmt->execute($payParams);
        $payments = $payStmt->fetchAll();

        $totSql = "SELECT COALESCE(SUM(p.amount_paid),0) FROM payments p JOIN students st ON st.id = p.student_id JOIN classes c ON c.id = st.class_id WHERE 1=1";
        $totParams = [];
        if ($sid) { $totSql .= " AND c.section_id=?"; $totParams[] = $sid; }
        $totStmt = $db->prepare($totSql);
        $totStmt->execute($totParams);
        $total = $totStmt->fetchColumn();

        $terms    = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();
        $settings = $this->settings();
        $this->view('finance/index', compact('payments','total','terms','settings'));
    }

    public function fees(): void
    {
        Gate::requireAny('finance.view_fees', 'super_admin','principal','head_master','accountant');
        $db   = \Database::connect();
        $sid  = Auth::sectionId();

        $feeSql = "SELECT fs.*, c.name AS class_name, c.arm, s.name AS section_name, t.name AS term_name FROM fee_structures fs JOIN classes c ON c.id = fs.class_id JOIN sections s ON s.id = c.section_id JOIN terms t ON t.id = fs.term_id";
        $feeParams = [];
        if ($sid) { $feeSql .= " WHERE c.section_id=?"; $feeParams[] = $sid; }
        $feeSql .= " ORDER BY s.name, c.name, t.id";
        $feeStmt = $db->prepare($feeSql);
        $feeStmt->execute($feeParams);
        $fees = $feeStmt->fetchAll();

        $clsSql = "SELECT c.*, s.name AS section_name FROM classes c JOIN sections s ON s.id=c.section_id";
        $clsParams = [];
        if ($sid) { $clsSql .= " WHERE c.section_id=?"; $clsParams[] = $sid; }
        $clsSql .= " ORDER BY " . ($sid ? "c.name" : "s.name, c.name");
        $clsStmt = $db->prepare($clsSql);
        $clsStmt->execute($clsParams);
        $classes = $clsStmt->fetchAll();
        $terms   = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();
        $settings = $this->settings();
        $this->view('finance/fees', compact('fees','classes','terms','settings'));
    }

    public function storeFee(): void
    {
        Gate::requireAny('finance.manage_fees', 'super_admin','principal','head_master','accountant');
        $db      = \Database::connect();
        $classId = (int)$this->input('class_id');
        $termId  = (int)$this->input('term_id');
        $cat     = $this->input('category');
        $amount  = (float)str_replace(',', '', $this->input('amount'));

        // Boundary check
        $allowed = Auth::sectionId();
        if ($allowed !== null) {
            $sec = $db->prepare("SELECT section_id FROM classes WHERE id=?");
            $sec->execute([$classId]);
            if ((int)$sec->fetchColumn() !== $allowed) {
                $_SESSION['error'] = 'Class does not belong to your section.';
                $this->redirect('/finance/fees');
            }
        }

        // Fetch old value for auditing
        $old = $db->prepare("SELECT amount FROM fee_structures WHERE class_id=? AND term_id=? AND category=?");
        $old->execute([$classId, $termId, $cat]);
        $oldAmount = $old->fetchColumn();

        $db->prepare(
            "INSERT INTO fee_structures (class_id, term_id, category, amount) VALUES (?,?,?,?)
             ON DUPLICATE KEY UPDATE amount=VALUES(amount)"
        )->execute([$classId, $termId, $cat, $amount]);

        if ($oldAmount !== false && (float)$oldAmount !== $amount) {
            $this->audit('Updated fee structure', 'finance', [
                'class_id' => $classId, 'category' => $cat, 'from' => $oldAmount, 'to' => $amount
            ]);
        } else if ($oldAmount === false) {
            $this->audit('Created fee structure', 'finance', [
                'class_id' => $classId, 'category' => $cat, 'amount' => $amount
            ]);
        }

        $_SESSION['success'] = 'Fee structure saved.';
        $this->redirect('/finance/fees');
    }

    /**
     * Copies every fee_structures row from one term to another — bootstraps
     * a new term's billing from the previous one instead of re-typing it.
     * Never overwrites a (class_id, category) combo that already exists in
     * the target term.
     */
    public function copyFeeStructure(): void
    {
        Gate::requireAny('finance.manage_fees', 'super_admin', 'principal', 'head_master', 'accountant');
        $db       = \Database::connect();
        $fromTerm = (int)$this->input('from_term_id');
        $toTerm   = (int)$this->input('to_term_id');

        if (!$fromTerm || !$toTerm || $fromTerm === $toTerm) {
            $_SESSION['error'] = 'Please select two different terms.';
            $this->redirect('/finance/fees');
        }

        $allowed = Auth::sectionId();
        $sql = "SELECT fs.class_id, fs.category, fs.amount FROM fee_structures fs
                JOIN classes c ON c.id = fs.class_id WHERE fs.term_id = ?";
        $params = [$fromTerm];
        if ($allowed !== null) { $sql .= " AND c.section_id = ?"; $params[] = $allowed; }
        $rows = $db->prepare($sql);
        $rows->execute($params);
        $sourceRows = $rows->fetchAll();

        if (empty($sourceRows)) {
            $_SESSION['error'] = 'No fee structure found for the source term.';
            $this->redirect('/finance/fees');
        }

        $existing = $db->prepare("SELECT CONCAT(class_id,'|',category) FROM fee_structures WHERE term_id=?");
        $existing->execute([$toTerm]);
        $existingKeys = array_flip($existing->fetchAll(\PDO::FETCH_COLUMN));

        $insert = $db->prepare("INSERT INTO fee_structures (class_id, term_id, category, amount) VALUES (?,?,?,?)");
        $copied = $skipped = 0;
        foreach ($sourceRows as $r) {
            $key = $r['class_id'] . '|' . $r['category'];
            if (isset($existingKeys[$key])) { $skipped++; continue; }
            $insert->execute([$r['class_id'], $toTerm, $r['category'], $r['amount']]);
            $copied++;
        }

        $this->audit('Copied fee structure', 'finance', [
            'from_term' => $fromTerm, 'to_term' => $toTerm, 'copied' => $copied, 'skipped' => $skipped,
        ]);

        $_SESSION['success'] = "Copied {$copied} fee item(s) to the selected term."
            . ($skipped ? " {$skipped} already existed and were left unchanged." : '');
        $this->redirect('/finance/fees');
    }

    // -------------------------------------------------------
    // Fee Adjustments (discounts, scholarships, waivers)
    // -------------------------------------------------------

    public function adjustments(): void
    {
        Gate::requireAny('finance.manage_fees', 'super_admin','principal','head_master','accountant');
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $sql = "SELECT fa.*, u.first_name, u.last_name, st.student_id AS sid_code,
                       fs.category, fs.amount AS fee_amount, c.name AS class_name, c.arm,
                       t.name AS term_name,
                       CONCAT(cu.first_name,' ',cu.last_name) AS created_by_name
                FROM fee_adjustments fa
                JOIN students st ON st.id = fa.student_id
                JOIN users u     ON u.id  = st.user_id
                JOIN fee_structures fs ON fs.id = fa.fee_id
                JOIN classes c   ON c.id  = fs.class_id
                JOIN terms t     ON t.id  = fs.term_id
                LEFT JOIN users cu ON cu.id = fa.created_by";
        $params = [];
        if ($sid) { $sql .= " WHERE st.section_id = ?"; $params[] = $sid; }
        $sql .= " ORDER BY fa.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $adjustments = $stmt->fetchAll();

        $feeSql = "SELECT fs.id, fs.category, fs.amount, c.name AS class_name, c.arm, t.name AS term_name
                   FROM fee_structures fs
                   JOIN classes c ON c.id = fs.class_id
                   JOIN terms t   ON t.id = fs.term_id";
        $feeParams = [];
        if ($sid) { $feeSql .= " WHERE c.section_id = ?"; $feeParams[] = $sid; }
        $feeSql .= " ORDER BY t.id DESC, c.name";
        $feeStmt = $db->prepare($feeSql);
        $feeStmt->execute($feeParams);
        $feeOptions = $feeStmt->fetchAll();

        $settings = $this->settings();
        $this->view('finance/adjustments', compact('adjustments','feeOptions','settings'));
    }

    public function storeAdjustment(): void
    {
        Gate::requireAny('finance.manage_fees', 'super_admin','principal','head_master','accountant');
        $db         = \Database::connect();
        $studentId  = (int)$this->input('student_id');
        $feeId      = (int)$this->input('fee_id');
        $kind       = $this->input('kind');
        $adjustType = $this->input('adjust_type', 'fixed');
        $value      = (float)str_replace(',', '', $this->input('value'));
        $reason     = trim($this->input('reason'));
        $redirect   = $this->input('redirect') ?: '/finance/adjustments';

        if (!in_array($kind, ['discount','scholarship','waiver'], true)
            || !in_array($adjustType, ['percent','fixed'], true)
            || $value <= 0 || !$studentId || !$feeId
            || ($adjustType === 'percent' && $value > 100)) {
            $_SESSION['error'] = 'Invalid adjustment — check the type and value.';
            $this->redirect($redirect);
        }

        // Boundary check
        $allowed = Auth::sectionId();
        if ($allowed !== null) {
            $sec = $db->prepare("SELECT section_id FROM students WHERE id=?");
            $sec->execute([$studentId]);
            if ((int)$sec->fetchColumn() !== $allowed) {
                $_SESSION['error'] = 'Student does not belong to your section.';
                $this->redirect($redirect);
            }
        }

        $db->prepare(
            "INSERT INTO fee_adjustments (student_id, fee_id, kind, adjust_type, value, reason, created_by)
             VALUES (?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE adjust_type=VALUES(adjust_type), value=VALUES(value), reason=VALUES(reason)"
        )->execute([$studentId, $feeId, $kind, $adjustType, $value, $reason ?: null, Auth::user()['id']]);

        $this->audit('Saved fee adjustment', 'finance', [
            'student_id' => $studentId, 'fee_id' => $feeId, 'kind' => $kind,
            'adjust_type' => $adjustType, 'value' => $value, 'reason' => $reason,
        ]);

        $_SESSION['success'] = ucfirst($kind) . ' saved.';
        $this->redirect($redirect);
    }

    public function deleteAdjustment(int $id): void
    {
        Gate::require('finance.manage_fees');
        $db  = \Database::connect();
        $row = $db->prepare("SELECT * FROM fee_adjustments WHERE id=?");
        $row->execute([$id]);
        $adj = $row->fetch();

        if ($adj) {
            $db->prepare("DELETE FROM fee_adjustments WHERE id=?")->execute([$id]);
            $this->audit('Deleted fee adjustment', 'finance', $adj);
        }

        $_SESSION['success'] = 'Adjustment removed.';
        $this->redirect('/finance/adjustments');
    }

    public function deleteFee(int $id): void
    {
        Gate::require('finance.manage_fees');
        $db = \Database::connect();
        $row = $db->prepare("SELECT * FROM fee_structures WHERE id=?");
        $row->execute([$id]);
        $fee = $row->fetch();

        if ($fee) {
            $db->prepare("DELETE FROM fee_structures WHERE id=?")->execute([$id]);
            $this->audit('Deleted fee structure', 'finance', $fee);
        }

        $_SESSION['success'] = 'Fee deleted.';
        $this->redirect('/finance/fees');
    }

    public function recordPayment(): void
    {
        Gate::requireAny('finance.record_payment', 'super_admin','principal','head_master','accountant');
        $db        = \Database::connect();
        $studentId = (int)$this->input('student_id');
        $feeId     = (int)$this->input('fee_id');
        $amount    = (float)str_replace(',', '', $this->input('amount_paid'));

        // Boundary check
        $allowed = Auth::sectionId();
        if ($allowed !== null) {
            $sec = $db->prepare("SELECT section_id FROM students WHERE id=?");
            $sec->execute([$studentId]);
            if ((int)$sec->fetchColumn() !== $allowed) {
                $_SESSION['error'] = 'Student does not belong to your section.';
                $this->redirect('/finance');
            }
        }

        $receiptNo   = 'RCP-' . strtoupper(uniqid());
        $paymentDate = $this->input('payment_date') ?: date('Y-m-d');
        $db->prepare(
            "INSERT INTO payments (student_id, fee_id, amount_paid, payment_date, receipt_no, recorded_by)
             VALUES (?,?,?,?,?,?)"
        )->execute([
            $studentId,
            $feeId,
            $amount,
            $paymentDate,
            $receiptNo,
            Auth::user()['id'],
        ]);
        $paymentId = (int)$db->lastInsertId();

        $this->audit('Recorded payment', 'finance', [
            'student_id' => $studentId, 'fee_id' => $feeId, 'amount' => $amount, 'receipt' => $receiptNo
        ]);

        try {
            $cat = $db->prepare("SELECT category FROM fee_structures WHERE id=?");
            $cat->execute([$feeId]);
            $category = (string)$cat->fetchColumn();
            LedgerService::post(
                $paymentDate,
                "Fee payment — receipt {$receiptNo}",
                LedgerService::cashOrBankCode('cash'),
                LedgerService::mapFeeCategoryToAccount($category),
                $amount,
                'payment',
                $paymentId,
                $allowed,
                Auth::user()['id']
            );
        } catch (\Throwable $e) {
            error_log('Ledger post (recordPayment) failed: ' . $e->getMessage());
        }

        $_SESSION['success'] = "Payment recorded. Receipt: {$receiptNo}";
        $this->redirect('/finance');
    }

    public function receipt(int $id): void
    {
        $payment  = $this->loadAuthorizedReceipt($id);
        $settings = $this->settings();
        $this->view('finance/receipt', compact('payment','settings'));
    }

    public function receiptPdf(int $id): void
    {
        $payment  = $this->loadAuthorizedReceipt($id);
        $settings = $this->settings();
        $isPdf    = true;

        ob_start();
        require APP . '/views/finance/receipt.php';
        $html = ob_get_clean();

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A5', 'portrait');
        $dompdf->render();
        $dompdf->stream('receipt-' . $payment['receipt_no'] . '.pdf', ['Attachment' => false]);
        exit;
    }

    public function invoicePdf(int $studentId, int $termId): void
    {
        Gate::requireAny('finance.view_fees', 'super_admin','principal','head_master','accountant','parent','student');
        $db = \Database::connect();

        $stStmt = $db->prepare(
            "SELECT st.id, st.student_id AS sid, u.first_name, u.last_name,
                    c.name AS class_name, c.arm, c.section_id
             FROM students st
             JOIN users u   ON u.id = st.user_id
             JOIN classes c ON c.id = st.class_id
             WHERE st.id = ?"
        );
        $stStmt->execute([$studentId]);
        $student = $stStmt->fetch();
        if (!$student) $this->redirect('/finance/debtors');

        // Boundary check (section scope for staff)
        $allowed = Auth::sectionId();
        if ($allowed !== null && (int)$student['section_id'] !== $allowed) {
            http_response_code(403); require APP . '/views/403.php'; exit;
        }

        // Ownership check for parent and student roles
        $user = Auth::user();
        $role = $user['role'] ?? '';
        if ($role === 'parent') {
            $linkedIds = array_column($user['students'] ?? [], 'id');
            if (!in_array($studentId, $linkedIds, true)) {
                http_response_code(403); require APP . '/views/403.php'; exit;
            }
        } elseif ($role === 'student') {
            if ((int)($user['student_id'] ?? 0) !== $studentId) {
                http_response_code(403); require APP . '/views/403.php'; exit;
            }
        }

        $termStmt = $db->prepare(
            "SELECT t.*, a.name AS session_name FROM terms t
             JOIN academic_sessions a ON a.id = t.session_id WHERE t.id = ?"
        );
        $termStmt->execute([$termId]);
        $term = $termStmt->fetch();
        if (!$term) $this->redirect('/finance/debtors');

        $lines    = (new Finance())->studentBalance($studentId, $termId);
        $settings = $this->settings();
        $dueDate  = \helpers\FeeReminderService::dueDate($term['start_date'], (int)($settings['fee_due_day'] ?? 15));
        $isPdf    = true;

        ob_start();
        require APP . '/views/finance/invoice-pdf.php';
        $html = ob_get_clean();

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('invoice-' . $student['sid'] . '-' . preg_replace('/[^A-Za-z0-9]+/', '_', $term['name']) . '.pdf', ['Attachment' => false]);
        exit;
    }

    /**
     * Shared lookup + section/ownership authorization for a single payment
     * receipt. Used by both the printable HTML view and the PDF export.
     */
    private function loadAuthorizedReceipt(int $id): array
    {
        Gate::requireAny('finance.view_payments', 'super_admin','principal','head_master','accountant','parent','student');
        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT p.*, u.first_name, u.last_name, st.student_id, c.name AS class_name,
                    f.category, f.amount AS fee_amount, c.section_id
             FROM payments p
             JOIN students st ON st.id = p.student_id
             JOIN users u     ON u.id  = st.user_id
             JOIN classes c   ON c.id  = st.class_id
             JOIN fee_structures f ON f.id = p.fee_id
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        $payment = $stmt->fetch();
        if (!$payment) $this->redirect('/finance');

        // Boundary check (section scope for staff)
        $allowed = Auth::sectionId();
        if ($allowed !== null && (int)$payment['section_id'] !== $allowed) {
            http_response_code(403); require APP . '/views/403.php'; exit;
        }

        // Ownership check for parent and student roles
        $user = Auth::user();
        $role = $user['role'] ?? '';
        if ($role === 'parent') {
            $linkedIds = array_column($user['students'] ?? [], 'id');
            if (!in_array((int)$payment['student_id'], $linkedIds, true)) {
                http_response_code(403); require APP . '/views/403.php'; exit;
            }
        } elseif ($role === 'student') {
            if ((int)($user['student_id'] ?? 0) !== (int)$payment['student_id']) {
                http_response_code(403); require APP . '/views/403.php'; exit;
            }
        }

        return $payment;
    }

    public function debtors(): void
    {
        Gate::requireAny('finance.view_debtors', 'super_admin','principal','head_master','accountant');
        $db     = \Database::connect();
        $termId = (int)$this->input('term_id');
        $sid    = Auth::sectionId();
        $terms  = $db->query("SELECT t.*, a.name AS session_name FROM terms t JOIN academic_sessions a ON a.id=t.session_id ORDER BY t.id DESC")->fetchAll();

        $debtors = [];
        if ($termId) {
            $debtSql = "SELECT u.first_name, u.last_name, st.student_id, st.id AS student_db_id, c.name AS class_name, vsf.fee_id, vsf.category, vsf.net_amount AS amount, COALESCE(SUM(p.amount_paid),0) AS paid, vsf.net_amount - COALESCE(SUM(p.amount_paid),0) AS balance,
                        (SELECT CONCAT(pu.first_name,' ',pu.last_name) FROM student_parents sp JOIN parents par ON par.id=sp.parent_id JOIN users pu ON pu.id=par.user_id WHERE sp.student_id=st.id LIMIT 1) AS parent_name,
                        (SELECT pu.phone FROM student_parents sp JOIN parents par ON par.id=sp.parent_id JOIN users pu ON pu.id=par.user_id WHERE sp.student_id=st.id LIMIT 1) AS parent_phone,
                        (SELECT pu.email FROM student_parents sp JOIN parents par ON par.id=sp.parent_id JOIN users pu ON pu.id=par.user_id WHERE sp.student_id=st.id LIMIT 1) AS parent_email
                       FROM v_student_fees vsf JOIN students st ON st.id = vsf.student_id JOIN classes c ON c.id = st.class_id JOIN users u ON u.id = st.user_id LEFT JOIN payments p ON p.fee_id = vsf.fee_id AND p.student_id = vsf.student_id WHERE vsf.term_id = ?";
            $debtParams = [$termId];
            if ($sid) { $debtSql .= " AND c.section_id=?"; $debtParams[] = $sid; }
            $debtSql .= " GROUP BY vsf.fee_id, st.id, st.student_id, u.first_name, u.last_name, c.name, vsf.category, vsf.net_amount HAVING balance > 0 ORDER BY u.last_name, u.first_name";
            $debtStmt = $db->prepare($debtSql);
            $debtStmt->execute($debtParams);
            $debtors = $debtStmt->fetchAll();
        }

        $settings = $this->settings();
        $this->view('finance/debtors', compact('debtors','terms','termId','settings'));
    }

    // -------------------------------------------------------
    // Installment Plans
    // -------------------------------------------------------

    public function storeInstallmentPlan(): void
    {
        Gate::requireAny('finance.manage_fees', 'super_admin', 'principal', 'head_master', 'accountant');
        $db        = \Database::connect();
        $studentId = (int)$this->input('student_id');
        $feeId     = (int)$this->input('fee_id');
        $parts     = max(2, (int)$this->input('installments'));
        $notes     = trim($this->input('notes'));

        // Boundary check
        $allowed = Auth::sectionId();
        if ($allowed !== null) {
            $sec = $db->prepare("SELECT section_id FROM students WHERE id=?");
            $sec->execute([$studentId]);
            if ((int)$sec->fetchColumn() !== $allowed) {
                $_SESSION['error'] = 'Student does not belong to your section.';
                $this->redirect('/finance/debtors');
            }
        }

        $db->prepare(
            "INSERT INTO fee_installment_plans (student_id, fee_id, installments, notes, created_by)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE installments=VALUES(installments), notes=VALUES(notes)"
        )->execute([$studentId, $feeId, $parts, $notes, Auth::user()['id']]);

        $this->audit('Created installment plan', 'finance', [
            'student_id'   => $studentId,
            'fee_id'       => $feeId,
            'installments' => $parts,
        ]);

        $_SESSION['success'] = 'Installment plan saved.';
        $this->redirect('/finance/debtors' . (($tid = $this->input('term_id')) ? "?term_id={$tid}" : ''));
    }

    // -------------------------------------------------------
    // Fee Reminder Email
    // -------------------------------------------------------

    public function sendFeeReminder(): void
    {
        Gate::requireAny('finance.manage_fees', 'super_admin', 'principal', 'head_master', 'accountant');
        $studentId = (int)$this->input('student_id');
        $termId    = (int)$this->input('term_id');
        $settings  = $this->settings();

        $result = \helpers\FeeReminderService::sendForStudent(
            $studentId, $termId, $settings, Auth::user()['id']
        );

        if ($result['type'] === 'attempted') {
            $this->audit('Sent fee reminder', 'finance', [
                'student_id' => $studentId, 'term_id' => $termId,
                'email' => $result['email'], 'balance' => $result['balance'],
            ]);
            $_SESSION[$result['sent'] ? 'success' : 'error'] = $result['message'];
        } elseif ($result['type'] === 'no_balance') {
            $_SESSION['info'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['message'];
        }

        $this->redirect('/finance/debtors?term_id=' . $termId);
    }

    // -------------------------------------------------------
    // Manual Journal Entries
    // -------------------------------------------------------

    public function journal(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'accountant');
        $db = \Database::connect();

        $entries = $db->query(
            "SELECT je.*, CONCAT(u.first_name,' ',u.last_name) AS created_by_name
             FROM journal_entries je
             LEFT JOIN users u ON u.id = je.created_by
             ORDER BY je.created_at DESC, je.id DESC LIMIT 50"
        )->fetchAll();

        $lines = [];
        if ($entries) {
            $ids = array_column($entries, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $lStmt = $db->prepare(
                "SELECT jl.*, coa.code, coa.name AS account_name
                 FROM journal_lines jl
                 JOIN chart_of_accounts coa ON coa.id = jl.account_id
                 WHERE jl.journal_entry_id IN ($placeholders)
                 ORDER BY jl.journal_entry_id, jl.id"
            );
            $lStmt->execute($ids);
            foreach ($lStmt->fetchAll() as $l) {
                $lines[$l['journal_entry_id']][] = $l;
            }
        }

        $accounts = $db->query("SELECT id, code, name, type FROM chart_of_accounts ORDER BY code")->fetchAll();

        $settings = $this->settings();
        $this->view('finance/journal', compact('entries', 'lines', 'accounts', 'settings'));
    }

    public function storeJournal(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'accountant');
        $date       = $this->input('entry_date') ?: date('Y-m-d');
        $desc       = trim($this->input('description'));
        $debitCode  = $this->input('debit_code');
        $creditCode = $this->input('credit_code');
        $amount     = (float)str_replace(',', '', $this->input('amount'));

        if ($desc === '' || $amount <= 0 || !$debitCode || !$creditCode || $debitCode === $creditCode) {
            $_SESSION['error'] = 'Check the description, accounts (must differ) and amount.';
            $this->redirect('/finance/journal');
        }

        try {
            LedgerService::post(
                $date, $desc, $debitCode, $creditCode, $amount,
                'manual', null, Auth::sectionId(), Auth::user()['id']
            );
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Journal entry failed: ' . $e->getMessage();
            $this->redirect('/finance/journal');
        }

        $this->audit('Posted manual journal entry', 'finance', [
            'date' => $date, 'description' => $desc,
            'debit' => $debitCode, 'credit' => $creditCode, 'amount' => $amount,
        ]);

        $_SESSION['success'] = 'Journal entry posted.';
        $this->redirect('/finance/journal');
    }

    // -------------------------------------------------------
    // Payment Refunds
    // -------------------------------------------------------

    public function refundPayment(int $id): void
    {
        Gate::require('finance.refund');
        $db     = \Database::connect();
        $reason = trim($this->input('reason'));

        $stmt = $db->prepare(
            "SELECT p.*, fs.category, c.section_id
             FROM payments p
             JOIN fee_structures fs ON fs.id = p.fee_id
             JOIN students st ON st.id = p.student_id
             JOIN classes c ON c.id = st.class_id
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        $payment = $stmt->fetch();

        if (!$payment || (float)$payment['amount_paid'] <= 0 || $payment['refund_of'] !== null) {
            $_SESSION['error'] = 'Payment not found or not refundable.';
            $this->redirect('/finance');
        }

        $chk = $db->prepare("SELECT id FROM payments WHERE refund_of = ? LIMIT 1");
        $chk->execute([$id]);
        if ($chk->fetchColumn()) {
            $_SESSION['error'] = 'This payment has already been refunded.';
            $this->redirect('/finance');
        }

        $amount    = (float)$payment['amount_paid'];
        $receiptNo = 'REF-' . $payment['receipt_no'];

        $db->prepare(
            "INSERT INTO payments (student_id, fee_id, amount_paid, payment_date, receipt_no, payment_method, recorded_by, refund_of)
             VALUES (?,?,?,CURDATE(),?,?,?,?)"
        )->execute([
            $payment['student_id'], $payment['fee_id'], -$amount,
            $receiptNo, $payment['payment_method'], Auth::user()['id'], $id,
        ]);
        $refundId = (int)$db->lastInsertId();

        try {
            // Reverse of the original posting: income back out, cash/bank down
            LedgerService::post(
                date('Y-m-d'),
                "Refund — {$payment['receipt_no']}" . ($reason ? " ({$reason})" : ''),
                LedgerService::mapFeeCategoryToAccount($payment['category']),
                LedgerService::cashOrBankCode($payment['payment_method'] === 'cash' ? 'cash' : 'bank'),
                $amount,
                'payment',
                $refundId,
                $payment['section_id'] !== null ? (int)$payment['section_id'] : null,
                Auth::user()['id']
            );
        } catch (\Throwable $e) {
            error_log('Ledger post (refund) failed: ' . $e->getMessage());
        }

        $this->audit('Refunded payment', 'finance', [
            'payment_id' => $id, 'refund_id' => $refundId,
            'amount' => $amount, 'reason' => $reason,
        ]);

        $_SESSION['success'] = "Refund recorded: {$receiptNo}";
        $this->redirect('/finance');
    }

    // -------------------------------------------------------
    // Finance Dashboard & Reports (general ledger)
    // -------------------------------------------------------

    public function dashboard(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $termRow = $db->query(
            "SELECT t.*, a.name AS session_name FROM terms t
             JOIN academic_sessions a ON a.id=t.session_id
             WHERE t.is_active=1 LIMIT 1"
        )->fetch();

        $allTime = $this->ledgerTotals($db, $sid, null, null);
        $termTotals = $termRow
            ? $this->ledgerTotals($db, $sid, $termRow['start_date'], $termRow['end_date'])
            : ['income' => 0, 'expense' => 0, 'cash' => 0];

        $sidClause = $sid ? " AND je.section_id=?" : '';

        // Monthly income vs expense trend (current year)
        $trendSql = "SELECT MONTH(je.entry_date) AS month_num, DATE_FORMAT(je.entry_date,'%b') AS month,
                     SUM(CASE WHEN coa.type='income'  THEN jl.credit ELSE 0 END) AS income,
                     SUM(CASE WHEN coa.type='expense' THEN jl.debit  ELSE 0 END) AS expense
                     FROM journal_lines jl
                     JOIN chart_of_accounts coa ON coa.id = jl.account_id
                     JOIN journal_entries je    ON je.id  = jl.journal_entry_id
                     WHERE coa.type IN ('income','expense') AND YEAR(je.entry_date) = YEAR(CURDATE()) {$sidClause}
                     GROUP BY MONTH(je.entry_date), DATE_FORMAT(je.entry_date,'%b')
                     ORDER BY month_num";
        $trendStmt = $db->prepare($trendSql);
        $trendStmt->execute($sid ? [$sid] : []);
        $monthlyTrend = $trendStmt->fetchAll();

        // Expense breakdown by category (this year)
        $expCatSql = "SELECT coa.name AS category, SUM(jl.debit) AS total
                      FROM journal_lines jl
                      JOIN chart_of_accounts coa ON coa.id = jl.account_id
                      JOIN journal_entries je    ON je.id  = jl.journal_entry_id
                      WHERE coa.type='expense' AND YEAR(je.entry_date) = YEAR(CURDATE()) {$sidClause}
                      GROUP BY coa.id, coa.name HAVING total > 0 ORDER BY total DESC";
        $expByCatStmt = $db->prepare($expCatSql);
        $expByCatStmt->execute($sid ? [$sid] : []);
        $expenseByCategory = $expByCatStmt->fetchAll();

        // Income breakdown by category (this year)
        $incCatSql = "SELECT coa.name AS category, SUM(jl.credit) AS total
                      FROM journal_lines jl
                      JOIN chart_of_accounts coa ON coa.id = jl.account_id
                      JOIN journal_entries je    ON je.id  = jl.journal_entry_id
                      WHERE coa.type='income' AND YEAR(je.entry_date) = YEAR(CURDATE()) {$sidClause}
                      GROUP BY coa.id, coa.name HAVING total > 0 ORDER BY total DESC";
        $incByCatStmt = $db->prepare($incCatSql);
        $incByCatStmt->execute($sid ? [$sid] : []);
        $incomeByCategory = $incByCatStmt->fetchAll();

        // Recent ledger transactions
        $recentSql = "SELECT je.id, je.entry_date, je.description, je.source_type,
                      (SELECT SUM(debit) FROM journal_lines jl WHERE jl.journal_entry_id = je.id) AS amount
                      FROM journal_entries je
                      WHERE 1=1 {$sidClause}
                      ORDER BY je.created_at DESC LIMIT 15";
        $recentStmt = $db->prepare($recentSql);
        $recentStmt->execute($sid ? [$sid] : []);

        $settings = $this->settings();
        $this->view('finance/dashboard', compact(
            'allTime', 'termTotals', 'termRow', 'monthlyTrend',
            'expenseByCategory', 'incomeByCategory', 'recentEntries', 'settings'
        ));
    }

    public function profitLoss(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $termRow = $db->query("SELECT * FROM terms WHERE is_active=1 LIMIT 1")->fetch();
        $from = $this->input('from') ?: ($termRow['start_date'] ?? date('Y-01-01'));
        $to   = $this->input('to')   ?: ($termRow['end_date']   ?? date('Y-m-d'));

        [$incomeRows, $expenseRows, $totalIncome, $totalExpense] = $this->profitLossData($db, $sid, $from, $to);

        $settings = $this->settings();
        $netIncome = $totalIncome - $totalExpense;
        $this->view('finance/profit-loss', compact(
            'incomeRows', 'expenseRows', 'totalIncome', 'totalExpense', 'netIncome', 'from', 'to', 'settings'
        ));
    }

    public function profitLossExport(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $termRow = $db->query("SELECT * FROM terms WHERE is_active=1 LIMIT 1")->fetch();
        $from = $this->input('from') ?: ($termRow['start_date'] ?? date('Y-01-01'));
        $to   = $this->input('to')   ?: ($termRow['end_date']   ?? date('Y-m-d'));

        [$incomeRows, $expenseRows, $totalIncome, $totalExpense] = $this->profitLossData($db, $sid, $from, $to);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="profit_loss_' . $from . '_to_' . $to . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Profit & Loss Statement', $from . ' to ' . $to]);
        fputcsv($out, []);
        fputcsv($out, ['INCOME']);
        foreach ($incomeRows as $r) fputcsv($out, [$r['category'], $r['total']]);
        fputcsv($out, ['Total Income', $totalIncome]);
        fputcsv($out, []);
        fputcsv($out, ['EXPENSES']);
        foreach ($expenseRows as $r) fputcsv($out, [$r['category'], $r['total']]);
        fputcsv($out, ['Total Expenses', $totalExpense]);
        fputcsv($out, []);
        fputcsv($out, ['NET INCOME', $totalIncome - $totalExpense]);
        fclose($out);
        exit;
    }

    // -------------------------------------------------------
    // Balance Sheet
    // -------------------------------------------------------

    public function balanceSheet(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $asOf = $this->input('as_of') ?: date('Y-m-d');
        [$assets, $liabilities, $equityAccounts, $netIncome, $totalAssets, $totalLiabilities, $totalEquity]
            = $this->balanceSheetData($asOf);

        $settings = $this->settings();
        $this->view('finance/balance-sheet', compact(
            'assets', 'liabilities', 'equityAccounts', 'netIncome',
            'totalAssets', 'totalLiabilities', 'totalEquity', 'asOf', 'settings'
        ));
    }

    public function balanceSheetExport(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $asOf = $this->input('as_of') ?: date('Y-m-d');
        [$assets, $liabilities, $equityAccounts, $netIncome, $totalAssets, $totalLiabilities, $totalEquity]
            = $this->balanceSheetData($asOf);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="balance_sheet_' . $asOf . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Balance Sheet as of', $asOf]);
        fputcsv($out, []);
        fputcsv($out, ['ASSETS']);
        foreach ($assets as $a) fputcsv($out, [$a['name'], $a['balance']]);
        fputcsv($out, ['Total Assets', $totalAssets]);
        fputcsv($out, []);
        fputcsv($out, ['LIABILITIES']);
        foreach ($liabilities as $a) fputcsv($out, [$a['name'], $a['balance']]);
        fputcsv($out, ['Total Liabilities', $totalLiabilities]);
        fputcsv($out, []);
        fputcsv($out, ['EQUITY']);
        foreach ($equityAccounts as $a) fputcsv($out, [$a['name'], $a['balance']]);
        fputcsv($out, ['Net Income (to date)', $netIncome]);
        fputcsv($out, ['Total Equity', $totalEquity]);
        fclose($out);
        exit;
    }

    private function balanceSheetData(string $asOf): array
    {
        $db   = \Database::connect();
        $stmt = $db->prepare(
            "SELECT coa.type, coa.code, coa.name,
                    SUM(jl.debit) AS d, SUM(jl.credit) AS c
             FROM journal_lines jl
             JOIN chart_of_accounts coa ON coa.id = jl.account_id
             JOIN journal_entries je    ON je.id  = jl.journal_entry_id
             WHERE je.entry_date <= ?
             GROUP BY coa.id, coa.type, coa.code, coa.name
             ORDER BY coa.code"
        );
        $stmt->execute([$asOf]);

        $assets = $liabilities = $equityAccounts = [];
        $income = $expense = 0.0;
        foreach ($stmt->fetchAll() as $row) {
            $d = (float)$row['d']; $c = (float)$row['c'];
            switch ($row['type']) {
                case 'asset':
                    $assets[] = ['code' => $row['code'], 'name' => $row['name'], 'balance' => $d - $c];
                    break;
                case 'liability':
                    $liabilities[] = ['code' => $row['code'], 'name' => $row['name'], 'balance' => $c - $d];
                    break;
                case 'equity':
                    $equityAccounts[] = ['code' => $row['code'], 'name' => $row['name'], 'balance' => $c - $d];
                    break;
                case 'income':
                    $income += $c - $d;
                    break;
                case 'expense':
                    $expense += $d - $c;
                    break;
            }
        }

        $netIncome        = $income - $expense;
        $totalAssets      = array_sum(array_column($assets, 'balance'));
        $totalLiabilities = array_sum(array_column($liabilities, 'balance'));
        $totalEquity      = array_sum(array_column($equityAccounts, 'balance')) + $netIncome;

        return [$assets, $liabilities, $equityAccounts, $netIncome, $totalAssets, $totalLiabilities, $totalEquity];
    }

    // -------------------------------------------------------
    // Cash Flow
    // -------------------------------------------------------

    public function cashFlow(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $year = (int)($this->input('year') ?: date('Y'));
        [$monthly, $bySource] = $this->cashFlowData($year);

        $settings = $this->settings();
        $this->view('finance/cash-flow', compact('monthly', 'bySource', 'year', 'settings'));
    }

    public function cashFlowExport(): void
    {
        Gate::requireAny('finance.dashboard', 'super_admin', 'principal', 'head_master', 'accountant', 'proprietor');
        $year = (int)($this->input('year') ?: date('Y'));
        [$monthly, $bySource] = $this->cashFlowData($year);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="cash_flow_' . $year . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Cash Flow Statement', $year]);
        fputcsv($out, []);
        fputcsv($out, ['Month', 'Cash In', 'Cash Out', 'Net']);
        foreach ($monthly as $m) {
            fputcsv($out, [$m['month'], $m['inflow'], $m['outflow'], $m['inflow'] - $m['outflow']]);
        }
        fputcsv($out, []);
        fputcsv($out, ['By Source', 'Cash In', 'Cash Out']);
        foreach ($bySource as $s) {
            fputcsv($out, [ucfirst($s['source_type']), $s['inflow'], $s['outflow']]);
        }
        fclose($out);
        exit;
    }

    private function cashFlowData(int $year): array
    {
        $db = \Database::connect();

        $mStmt = $db->prepare(
            "SELECT MONTH(je.entry_date) AS month_num, DATE_FORMAT(je.entry_date,'%b') AS month,
                    SUM(jl.debit)  AS inflow,
                    SUM(jl.credit) AS outflow
             FROM journal_lines jl
             JOIN chart_of_accounts coa ON coa.id = jl.account_id
             JOIN journal_entries je    ON je.id  = jl.journal_entry_id
             WHERE coa.type = 'asset' AND YEAR(je.entry_date) = ?
             GROUP BY MONTH(je.entry_date), DATE_FORMAT(je.entry_date,'%b')
             ORDER BY month_num"
        );
        $mStmt->execute([$year]);
        $monthly = $mStmt->fetchAll();

        $sStmt = $db->prepare(
            "SELECT je.source_type,
                    SUM(jl.debit)  AS inflow,
                    SUM(jl.credit) AS outflow
             FROM journal_lines jl
             JOIN chart_of_accounts coa ON coa.id = jl.account_id
             JOIN journal_entries je    ON je.id  = jl.journal_entry_id
             WHERE coa.type = 'asset' AND YEAR(je.entry_date) = ?
             GROUP BY je.source_type
             ORDER BY inflow DESC"
        );
        $sStmt->execute([$year]);
        $bySource = $sStmt->fetchAll();

        return [$monthly, $bySource];
    }

    private function profitLossData(\PDO $db, ?int $sid, string $from, string $to): array
    {
        $sidClause = $sid ? " AND je.section_id=?" : '';

        $incStmt = $db->prepare(
            "SELECT coa.name AS category, SUM(jl.credit - jl.debit) AS total
             FROM journal_lines jl
             JOIN chart_of_accounts coa ON coa.id = jl.account_id
             JOIN journal_entries je    ON je.id  = jl.journal_entry_id
             WHERE coa.type='income' AND je.entry_date BETWEEN ? AND ? {$sidClause}
             GROUP BY coa.id, coa.name HAVING total <> 0 ORDER BY total DESC"
        );
        $incParams = [$from, $to];
        if ($sid) $incParams[] = $sid;
        $incStmt->execute($incParams);
        $incomeRows = $incStmt->fetchAll();

        $expStmt = $db->prepare(
            "SELECT coa.name AS category, SUM(jl.debit - jl.credit) AS total
             FROM journal_lines jl
             JOIN chart_of_accounts coa ON coa.id = jl.account_id
             JOIN journal_entries je    ON je.id  = jl.journal_entry_id
             WHERE coa.type='expense' AND je.entry_date BETWEEN ? AND ? {$sidClause}
             GROUP BY coa.id, coa.name HAVING total <> 0 ORDER BY total DESC"
        );
        $expParams = [$from, $to];
        if ($sid) $expParams[] = $sid;
        $expStmt->execute($expParams);
        $expenseRows = $expStmt->fetchAll();

        $totalIncome  = array_sum(array_column($incomeRows, 'total'));
        $totalExpense = array_sum(array_column($expenseRows, 'total'));

        return [$incomeRows, $expenseRows, $totalIncome, $totalExpense];
    }

    private function ledgerTotals(\PDO $db, ?int $sid, ?string $from, ?string $to): array
    {
        $sql = "SELECT coa.type,
                       SUM(jl.debit) AS total_debit,
                       SUM(jl.credit) AS total_credit
                FROM journal_lines jl
                JOIN chart_of_accounts coa ON coa.id = jl.account_id
                JOIN journal_entries je    ON je.id  = jl.journal_entry_id
                WHERE coa.type IN ('income','expense','asset')";
        $params = [];
        if ($sid) { $sql .= " AND je.section_id=?"; $params[] = $sid; }
        if ($from && $to) { $sql .= " AND je.entry_date BETWEEN ? AND ?"; $params[] = $from; $params[] = $to; }
        $sql .= " GROUP BY coa.type";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $income = $expense = $cash = 0.0;
        foreach ($stmt->fetchAll() as $row) {
            if ($row['type'] === 'income')  $income  = (float)$row['total_credit'];
            if ($row['type'] === 'expense') $expense = (float)$row['total_debit'];
            if ($row['type'] === 'asset')   $cash    = (float)$row['total_debit'] - (float)$row['total_credit'];
        }
        return ['income' => $income, 'expense' => $expense, 'cash' => $cash];
    }
}
