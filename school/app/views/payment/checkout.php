<?php
// $fee, $balance, $studentId, $settings passed from PaymentController
$currency = $settings['currency'] ?? 'NGN';
$paystackKey = $settings['paystack_public_key'] ?? 'pk_test_xxxxxxxxxxxxxxxxxxxxxxxx';
?>
<div class="page-header">
  <h4><i class="ri-bank-card-line me-2" style="color:var(--primary)"></i>Online Payment</h4>
  <p>Secure payment for <?= htmlspecialchars($fee['category']) ?></p>
</div>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">Payment Summary</div>
      <div class="card-body">
        <table class="table table-sm mb-4">
          <tr><th>Category</th><td><?= htmlspecialchars($fee['category']) ?></td></tr>
          <tr><th>Class</th><td><?= htmlspecialchars($fee['class_name']) ?></td></tr>
          <tr><th>Total Fee</th><td><?= $currency ?> <?= number_format($fee['amount'], 2) ?></td></tr>
          <tr><th>Balance Due</th><td class="text-danger fw-bold"><?= $currency ?> <?= number_format($balance, 2) ?></td></tr>
        </table>

        <div class="mb-3">
          <label class="form-label">Amount to Pay</label>
          <div class="input-group">
            <span class="input-group-text"><?= $currency ?></span>
            <input type="number" id="payAmount" class="form-control"
                   value="<?= number_format($balance, 2, '.', '') ?>"
                   min="1" max="<?= $balance ?>" step="0.01">
          </div>
          <small class="text-muted">You can make a partial payment.</small>
        </div>

        <!-- Pay via Paystack -->
        <button id="payBtn" class="btn-primary-custom w-100 mb-2" onclick="payWithPaystack()">
          <i class="ri-secure-payment-line me-2"></i>Pay with Paystack
        </button>

        <!-- Fallback: manual mock (dev/test only) -->
        <form method="POST" action="<?= APP_URL ?>/payment/process" id="mockForm">
        <?= $this->csrfField() ?>
          <input type="hidden" name="fee_id"     value="<?= $fee['id'] ?>">
          <input type="hidden" name="student_id" value="<?= $studentId ?>">
          <input type="hidden" name="amount"     id="mockAmount" value="<?= $balance ?>">
          <input type="hidden" name="gateway_ref" id="mockRef" value="">
        </form>

        <a href="<?= APP_URL ?>/payment" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
      </div>
    </div>
  </div>
</div>

<!-- Paystack inline JS -->
<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
function payWithPaystack() {
  const amount = parseFloat(document.getElementById('payAmount').value);
  if (!amount || amount <= 0) { alert('Enter a valid amount.'); return; }

  const handler = PaystackPop.setup({
    key:       '<?= htmlspecialchars($paystackKey) ?>',
    email:     '<?= htmlspecialchars($settings['school_email'] ?? 'admin@school.com') ?>',
    amount:    Math.round(amount * 100),   // Paystack uses kobo
    currency:  '<?= $currency ?>',
    ref:       'ONL-' + Date.now(),
    metadata:  { fee_id: <?= $fee['id'] ?>, student_id: <?= $studentId ?> },
    callback: function(response) {
      // Verified reference — submit to backend
      document.getElementById('mockAmount').value  = amount;
      document.getElementById('mockRef').value     = response.reference;
      document.getElementById('mockForm').submit();
    },
    onClose: function() {
      // User closed popup — do nothing
    }
  });
  handler.openIframe();
}
</script>
