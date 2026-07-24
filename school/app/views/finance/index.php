<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-money-dollar-circle-line me-2" style="color:var(--primary)"></i>Financial Management</h4>
    <p>Track payments, invoices and fee collection</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/finance/fees"    class="btn btn-outline-secondary"><i class="ri-bill-line me-1"></i>Fee Structure</a>
    <a href="<?= APP_URL ?>/finance/debtors" class="btn btn-outline-danger"><i class="ri-user-unfollow-line me-1"></i>Debtors</a>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#paymentModal">
      <i class="ri-add-line me-1"></i> Record Payment
    </button>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon green"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= (int)$total ?>" data-prefix="<?= $settings['currency'] ?? 'NGN' ?> ">
          <?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($total, 2) ?>
        </div>
        <div class="stat-label">Total Collected</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon maroon"><i class="ri-file-list-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= count($payments) ?>"><?= count($payments) ?></div>
        <div class="stat-label">Total Transactions</div>
      </div>
    </div>
  </div>
</div>

<!-- Payments table -->
<div class="card">
  <div class="card-header">Recent Payments</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Student</th><th>Class</th><th>Category</th><th>Amount</th><th>Method</th><th>Date</th><th>Ref/Receipt</th><th></th></tr></thead>
        <tbody>
          <?php if (empty($payments)): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">No payments yet.</td></tr>
          <?php else: ?>
          <?php foreach ($payments as $p): ?>
          <tr>
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($p['first_name'].' '.$p['last_name']) ?></div>
              <code style="font-size:.75rem;"><?= htmlspecialchars($p['sid'] ?? '') ?></code>
            </td>
            <td><?= htmlspecialchars($p['class_name']) ?></td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td><strong><?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($p['amount_paid'], 2) ?></strong></td>
            <td>
              <span class="badge <?= ($p['payment_method'] ?? 'cash') === 'online' ? 'bg-primary' : 'bg-secondary' ?> small">
                <?= ucfirst($p['payment_method'] ?? 'cash') ?>
              </span>
            </td>
            <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
            <td>
              <div class="small fw-bold"><?= htmlspecialchars($p['receipt_no']) ?></div>
              <?php if (!empty($p['gateway_ref'])): ?>
                <div class="text-muted" style="font-size:.65rem;"><?= htmlspecialchars($p['gateway_ref']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-nowrap">
              <a href="<?= APP_URL ?>/finance/receipt/<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                <i class="ri-printer-line"></i>
              </a>
              <?php if ($gate->anyRole('super_admin') && (float)$p['amount_paid'] > 0 && empty($p['refund_of'])): ?>
                <form id="refund-<?= $p['id'] ?>" method="POST" action="<?= APP_URL ?>/finance/payments/<?= $p['id'] ?>/refund" style="display:none;">
                  <?= $this->csrfField() ?><input type="hidden" name="reason" value="Refunded by admin">
                </form>
                <button class="btn btn-sm btn-outline-danger" title="Refund"
                        onclick="confirmWarnForm(document.getElementById('refund-<?= $p['id'] ?>'), 'Refund Payment?', 'A reversing entry for <?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($p['amount_paid'], 2) ?> will be recorded.', 'Yes, refund'); return false;">
                  <i class="ri-refund-2-line"></i>
                </button>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Record Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Record Payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/record-payment">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Student ID / Name</label>
            <input type="text" id="studentSearch" class="form-control" placeholder="Search student…" autocomplete="off">
            <input type="hidden" name="student_id" id="studentIdInput">
            <div id="studentDropdown" class="list-group mt-1" style="display:none;position:absolute;z-index:9999;width:90%;"></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Fee Category</label>
            <select name="fee_id" class="form-select" required>
              <option value="">— Select Fee —</option>
              <?php
              $fees = (new \models\Finance)->feeStructures();
              foreach ($fees as $f): ?>
                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['class_name'].' — '.$f['category'].' ('.$f['term_name'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Amount Paid</label>
            <input type="number" name="amount_paid" class="form-control" step="0.01" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Payment Date</label>
            <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Record Payment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Student search autocomplete
let searchTimer;
document.getElementById('studentSearch').addEventListener('input', function() {
  clearTimeout(searchTimer);
  const q = this.value.trim();
  if (q.length < 2) { document.getElementById('studentDropdown').style.display='none'; return; }
  searchTimer = setTimeout(() => {
    fetch(`<?= APP_URL ?>/api/search-students?q=${encodeURIComponent(q)}`)
      .then(r => r.json())
      .then(data => {
        const dd = document.getElementById('studentDropdown');
        if (!data.length) { dd.style.display='none'; return; }
        dd.innerHTML = data.map(s =>
          `<button type="button" class="list-group-item list-group-item-action" onclick="selectStudent(${s.id},'${s.name}')">
            ${s.name} <small class="text-muted">${s.student_id}</small>
          </button>`
        ).join('');
        dd.style.display = 'block';
      });
  }, 300);
});

function selectStudent(id, name) {
  document.getElementById('studentIdInput').value = id;
  document.getElementById('studentSearch').value  = name;
  document.getElementById('studentDropdown').style.display = 'none';
}
</script>
