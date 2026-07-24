<?php
$currency = $settings['currency'] ?? 'NGN';
$fmt = fn($n) => $currency . ' ' . number_format((float)$n, 2);
?>
<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-shopping-bag-3-line me-2" style="color:var(--primary)"></i>Expenses</h4>
    <p>Track school expenditure — from request to approval to payment</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/finance/expenses/export" class="btn btn-outline-secondary">
      <i class="ri-download-line me-1"></i> Export CSV
    </a>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#expenseModal">
      <i class="ri-add-line me-1"></i> Record Expense
    </button>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(251,191,36,.15);color:#d97706;"><i class="ri-time-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $fmt($totals['pending'] ?? 0) ?></div>
        <div class="stat-label">Pending Approval</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(59,130,246,.12);color:#2563eb;"><i class="ri-checkbox-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $fmt($totals['approved'] ?? 0) ?></div>
        <div class="stat-label">Approved, Awaiting Payment</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon maroon"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $fmt($totals['paid'] ?? 0) ?></div>
        <div class="stat-label">Total Paid Out</div>
      </div>
    </div>
  </div>
</div>

<!-- Expenses table -->
<div class="card">
  <div class="card-header">Expense Records</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Date</th><th>Category</th><th>Vendor</th><th>Description</th><th>Amount</th><th>Method</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php if (empty($expenses)): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">No expenses recorded yet.</td></tr>
          <?php else: ?>
          <?php foreach ($expenses as $e): ?>
          <tr>
            <td><?= date('d M Y', strtotime($e['expense_date'])) ?></td>
            <td><?= htmlspecialchars($e['account_name']) ?></td>
            <td><?= htmlspecialchars($e['vendor'] ?? '—') ?></td>
            <td>
              <?= htmlspecialchars($e['description']) ?>
              <div class="text-muted" style="font-size:.72rem;">by <?= htmlspecialchars($e['recorded_by_name'] ?? '—') ?></div>
            </td>
            <td><strong><?= $fmt($e['amount']) ?></strong></td>
            <td><span class="badge bg-secondary small"><?= ucfirst($e['payment_method']) ?></span></td>
            <td>
              <?php
                $statusColor = match($e['status']) {
                  'paid'     => 'bg-success',
                  'approved' => 'bg-primary',
                  'rejected' => 'bg-danger',
                  default    => 'bg-warning',
                };
              ?>
              <span class="badge <?= $statusColor ?>"><?= ucfirst($e['status']) ?></span>
            </td>
            <td class="text-nowrap">
              <?php if ($e['status'] === 'pending' && $gate->anyRole('super_admin', 'principal', 'head_master', 'proprietor')): ?>
                <form id="appr-exp-<?= $e['id'] ?>" method="POST" action="<?= APP_URL ?>/finance/expenses/<?= $e['id'] ?>/approve" style="display:none;"><?= $this->csrfField() ?></form>
                <button class="btn btn-sm btn-outline-primary" title="Approve"
                        onclick="confirmWarnForm(document.getElementById('appr-exp-<?= $e['id'] ?>'), 'Approve Expense?', 'This expense will be approved for payment.', 'Yes, approve'); return false;">
                  <i class="ri-check-line"></i>
                </button>
              <?php endif; ?>
              <?php if (in_array($e['status'], ['pending','approved'], true) && $gate->anyRole('super_admin', 'accountant')): ?>
                <form id="paid-exp-<?= $e['id'] ?>" method="POST" action="<?= APP_URL ?>/finance/expenses/<?= $e['id'] ?>/paid" style="display:none;"><?= $this->csrfField() ?></form>
                <button class="btn btn-sm btn-outline-success" title="Mark Paid"
                        onclick="confirmWarnForm(document.getElementById('paid-exp-<?= $e['id'] ?>'), 'Mark as Paid?', 'This will post the expense to the ledger and deduct from cash/bank.', 'Yes, mark paid'); return false;">
                  <i class="ri-money-dollar-circle-line"></i>
                </button>
              <?php endif; ?>
              <?php if ($gate->anyRole('super_admin')): ?>
                <form id="del-exp-<?= $e['id'] ?>" method="POST" action="<?= APP_URL ?>/finance/expenses/<?= $e['id'] ?>/delete" style="display:none;"><?= $this->csrfField() ?></form>
                <button class="btn btn-sm btn-outline-danger" title="Delete"
                        onclick="confirmWarnForm(document.getElementById('del-exp-<?= $e['id'] ?>'), 'Delete Expense?', 'This cannot be undone.', 'Yes, delete'); return false;">
                  <i class="ri-delete-bin-line"></i>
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

<!-- Record Expense Modal -->
<div class="modal fade" id="expenseModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Record Expense</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/expenses/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="account_id" class="form-select" required>
              <option value="">— Select Category —</option>
              <?php foreach ($accounts as $a): ?>
                <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Vendor / Payee (optional)</label>
            <input type="text" name="vendor" class="form-control" placeholder="e.g. ABC Supplies Ltd">
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Amount</label>
            <input type="number" name="amount" class="form-control" step="0.01" min="1" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Expense Date</label>
            <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-select">
              <option value="cash">Cash</option>
              <option value="bank">Bank Transfer</option>
              <option value="online">Online</option>
            </select>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Record Expense</button>
        </div>
      </form>
    </div>
  </div>
</div>
