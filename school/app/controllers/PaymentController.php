<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;
use helpers\LedgerService;

class PaymentController extends \Controller
{
    // Parent payment dashboard
    public function index(): void
    {
        Gate::requireAny('finance.view_payments', 'parent');
        $db        = \Database::connect();
        $settings  = $this->settings();
        $studentId = Auth::user()['student_id'] ?? null;

        if (!$studentId) {
            $_SESSION['error'] = 'No student linked to this account.';
            $this->redirect('/dashboard');
        }

        // Outstanding fees (net of discounts/scholarships/penalties)
        $fees = $db->prepare(
            "SELECT vsf.fee_id AS id, vsf.term_id, vsf.category, vsf.net_amount AS amount,
                    c.name AS class_name, t.name AS term_name,
                    COALESCE(SUM(p.amount_paid),0) AS paid,
                    vsf.net_amount - COALESCE(SUM(p.amount_paid),0) AS balance
             FROM v_student_fees vsf
             JOIN classes c ON c.id = vsf.class_id
             JOIN terms t   ON t.id = vsf.term_id
             LEFT JOIN payments p ON p.fee_id = vsf.fee_id AND p.student_id = vsf.student_id
             WHERE vsf.student_id = ?
             GROUP BY vsf.fee_id, vsf.term_id, vsf.category, vsf.net_amount, c.name, t.name
             HAVING balance > 0
             ORDER BY vsf.term_id DESC"
        );
        $fees->execute([$studentId]);
        $outstanding = $fees->fetchAll();

        // Payment history
        $hist = $db->prepare(
            "SELECT p.*, fs.category, t.name AS term_name, p.payment_method, p.gateway_ref
             FROM payments p
             JOIN fee_structures fs ON fs.id = p.fee_id
             JOIN terms t ON t.id = fs.term_id
             WHERE p.student_id = ?
             ORDER BY p.created_at DESC LIMIT 20"
        );
        $hist->execute([$studentId]);
        $history = $hist->fetchAll();

        $this->view('payment/index', compact('outstanding', 'history', 'settings', 'studentId'));
    }

    // Initiate online payment (stub — replace gateway_ref with real Paystack/Flutterwave call)
    public function initiate(): void
    {
        Gate::requireAny('finance.record_payment', 'parent');
        $db        = \Database::connect();
        $feeId     = (int)$this->input('fee_id');
        $studentId = Auth::user()['student_id'];
        $settings  = $this->settings();

        $fee = $db->prepare(
            "SELECT vsf.fee_id AS id, vsf.term_id, vsf.category, vsf.net_amount AS amount, c.name AS class_name
             FROM v_student_fees vsf
             JOIN classes c ON c.id = vsf.class_id
             WHERE vsf.fee_id = ? AND vsf.student_id = ?"
        );
        $fee->execute([$feeId, $studentId]);
        $fee = $fee->fetch();

        if (!$fee) $this->redirect('/payment');

        // Calculate remaining balance (net of adjustments)
        $paid = $db->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE fee_id=? AND student_id=?");
        $paid->execute([$feeId, $studentId]);
        $balance = $fee['amount'] - $paid->fetchColumn();

        $this->view('payment/checkout', compact('fee', 'balance', 'studentId', 'settings'));
    }

    // Alias: /payment/checkout → same as initiate
    public function checkout(): void { $this->initiate(); }

    // Verify Paystack redirect callback: GET /payment/verify?reference=xxx
    public function verify(): void
    {
        Gate::requireAny('finance.record_payment', 'parent');
        $reference = trim($this->input('reference') ?? '');
        $settings  = $this->settings();

        if (empty($reference)) {
            $_SESSION['error'] = 'No payment reference provided.';
            $this->redirect('/payment');
        }

        $db        = \Database::connect();
        $studentId = (int)(Auth::user()['student_id'] ?? 0);

        // Check if already recorded (webhook may have beaten us)
        $chk = $db->prepare("SELECT id FROM payments WHERE gateway_ref=? AND student_id=? LIMIT 1");
        $chk->execute([$reference, $studentId]);
        if ($existing = $chk->fetchColumn()) {
            $_SESSION['success'] = 'Payment confirmed!';
            $this->redirect('/finance/receipt/' . $existing);
        }

        // Verify with Paystack API
        $secretKey = $settings['paystack_secret_key'] ?? '';
        if (empty($secretKey)) {
            $_SESSION['error'] = 'Payment gateway not configured.';
            $this->redirect('/payment');
        }

        $ctx = stream_context_create(['http' => [
            'method'  => 'GET',
            'header'  => "Authorization: Bearer {$secretKey}\r\nCache-Control: no-cache\r\n",
            'timeout' => 15,
        ]]);

        $raw = @file_get_contents(
            'https://api.paystack.co/transaction/verify/' . urlencode($reference),
            false, $ctx
        );

        if (!$raw) {
            $_SESSION['error'] = 'Could not reach payment gateway. Check your internet connection.';
            $this->redirect('/payment');
        }

        $resp = json_decode($raw, true);
        if (!($resp['status'] ?? false) || ($resp['data']['status'] ?? '') !== 'success') {
            $_SESSION['error'] = 'Payment verification failed: ' . ($resp['message'] ?? 'Unknown error');
            $this->redirect('/payment');
        }

        $data      = $resp['data'];
        $amountKobo = (int)($data['amount'] ?? 0);
        $amount    = $amountKobo / 100; // Paystack returns in kobo
        $feeId     = (int)($data['metadata']['fee_id'] ?? 0);
        $receiptNo = 'RCP-' . date('Ymd') . '-' . strtoupper(substr($reference, 0, 8));

        try {
            $db->prepare(
                "INSERT INTO payments (student_id, fee_id, amount_paid, payment_date, receipt_no, payment_method, gateway_ref)
                 VALUES (?,?,?,CURDATE(),?,'online',?)"
            )->execute([$studentId, $feeId, $amount, $receiptNo, $reference]);

            $paymentId = $db->lastInsertId();
            $this->audit("Payment verified via Paystack: $reference", 'payments');
            $this->postPaymentToLedger((int)$paymentId, $feeId, $amount, $studentId);
            $_SESSION['success'] = "Payment confirmed! Receipt: {$receiptNo}";
            $this->redirect('/finance/receipt/' . $paymentId);
        } catch (\PDOException $e) {
            // Race: webhook recorded it just now
            $chk->execute([$reference, $studentId]);
            if ($pid = $chk->fetchColumn()) {
                $this->redirect('/finance/receipt/' . $pid);
            }
            error_log("Verify payment PDO error: " . $e->getMessage());
            $_SESSION['error'] = 'Payment recorded but database error occurred. Contact admin.';
            $this->redirect('/payment');
        }
    }

    // Process payment (Callback from frontend)
    public function process(): void
    {
        Gate::requireAny('finance.record_payment', 'parent');
        $db        = \Database::connect();
        $feeId     = (int)$this->input('fee_id');
        $studentId = (int)$this->input('student_id');
        $amount    = (float)$this->input('amount');
        $gatewayRef = $this->input('gateway_ref');

        // Verify the requested student actually belongs to the authenticated parent
        $linkedIds = array_column($_SESSION['user']['students'] ?? [], 'id');
        if (!in_array($studentId, $linkedIds, true)) {
            $_SESSION['error'] = 'Invalid student.';
            $this->redirect('/payment');
        }

        if ($amount <= 0 || empty($gatewayRef)) {
            $_SESSION['error'] = 'Invalid payment data.';
            $this->redirect('/payment');
        }

        // 1. Check if the webhook already recorded this
        $check = $db->prepare("SELECT id, receipt_no FROM payments WHERE gateway_ref = ?");
        $check->execute([$gatewayRef]);
        $existing = $check->fetch();

        if ($existing) {
            $_SESSION['success'] = "Payment verified! Receipt: {$existing['receipt_no']}";
            $this->redirect('/finance/receipt/' . $existing['id']);
            return;
        }

        // 2. record it now if webhook hasn't yet (fallback)
        $receiptNo  = 'RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

        try {
            $db->prepare(
                "INSERT INTO payments (student_id, fee_id, amount_paid, payment_date, receipt_no, payment_method, gateway_ref)
                 VALUES (?,?,?,CURDATE(),?,?,?)"
            )->execute([$studentId, $feeId, $amount, $receiptNo, 'online', $gatewayRef]);

            $paymentId = $db->lastInsertId();
            $this->postPaymentToLedger((int)$paymentId, $feeId, $amount, $studentId);
            $_SESSION['success'] = "Payment successful! Receipt: {$receiptNo}";
            $this->redirect('/finance/receipt/' . $paymentId);
        } catch (\PDOException $e) {
            // Likely a race condition where the webhook finished exactly now
            $check->execute([$gatewayRef]);
            $existing = $check->fetch();
            if ($existing) {
                $this->redirect('/finance/receipt/' . $existing['id']);
            } else {
                error_log("Payment Error: " . $e->getMessage());
                $_SESSION['error'] = 'Payment processing failed. Please try again.';
                $this->redirect('/payment');
            }
        }
    }

    private function postPaymentToLedger(int $paymentId, int $feeId, float $amount, int $studentId): void
    {
        try {
            $db  = \Database::connect();
            $cat = $db->prepare("SELECT category FROM fee_structures WHERE id=?");
            $cat->execute([$feeId]);
            $category = (string)$cat->fetchColumn();

            $sec = $db->prepare("SELECT c.section_id FROM students st JOIN classes c ON c.id=st.class_id WHERE st.id=?");
            $sec->execute([$studentId]);
            $sectionId = $sec->fetchColumn();

            LedgerService::post(
                date('Y-m-d'),
                'Online fee payment',
                LedgerService::cashOrBankCode('online'),
                LedgerService::mapFeeCategoryToAccount($category),
                $amount,
                'payment',
                $paymentId,
                $sectionId !== false ? (int)$sectionId : null,
                Auth::user()['id'] ?? null
            );
        } catch (\Throwable $e) {
            error_log('Ledger post (online payment) failed: ' . $e->getMessage());
        }
    }
}
