<?php
$currency = $settings['currency'] ?? 'NGN';
$fmt = fn($n) => $currency . ' ' . number_format((float)$n, 2);
?>
<style>
@media (max-width: 576px) {
  .salary-table thead { display: none; }
  .salary-table tr {
    display: block;
    padding: 1rem;
    border-bottom: 1px solid #eee;
  }
  .salary-table td {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: .3rem 0;
    border: none;
    text-align: right;
  }
  .salary-table td:not(.d-none):before {
    content: attr(data-label);
    font-weight: 600;
    font-size: .78rem;
    color: #666;
    text-align: left;
  }
  .salary-table td:last-child {
    justify-content: flex-start;
    gap: .25rem;
    padding-top: .5rem;
  }
}
</style>
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4><i class="ri-money-dollar-circle-line me-2" style="color:var(--primary)"></i>Salary Management</h4>
    <p>Manage staff payroll, deductions and monthly disbursements</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/finance/salaries/export?month=<?= urlencode(date('F Y')) ?>" class="btn btn-outline-secondary">
      <i class="ri-download-line me-1"></i> Export CSV
    </a>
    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#generateModal">
      <i class="ri-refresh-line me-1"></i> Generate Month
    </button>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#salaryModal">
      <i class="ri-add-line me-1"></i> Record Salary
    </button>
  </div>
</div>

<div class="card">
  <div class="card-header">Payroll History</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0 salary-table">
        <thead><tr>
          <th>Staff</th>
          <th class="d-none d-md-table-cell">Employee ID</th>
          <th class="d-none d-lg-table-cell">Bank Details</th>
          <th>Month</th>
          <th class="d-none d-sm-table-cell">Gross</th>
          <th class="d-none d-sm-table-cell">Deductions</th>
          <th>Net Pay</th>
          <th>Status</th>
          <th class="d-none d-md-table-cell">Date Paid</th>
          <th></th>
        </tr></thead>
        <tbody>
          <?php if (empty($salaries)): ?>
          <tr><td colspan="10" class="text-center py-4 text-muted">No salary records yet.</td></tr>
          <?php else: ?>
          <?php foreach ($salaries as $s):
            $net = (float)$s['amount'] - (float)$s['total_deductions'];
            $salaryDeductions = $deductions[$s['id']] ?? [];
          ?>
          <tr>
            <td data-label="Staff">
              <div style="font-weight:600;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></div>
              <div class="text-muted small"><?= htmlspecialchars($s['email']) ?></div>
            </td>
            <td data-label="Employee ID" class="d-none d-md-table-cell"><code><?= htmlspecialchars($s['employee_id'] ?? 'N/A') ?></code></td>
            <td data-label="Bank Details" class="d-none d-lg-table-cell">
              <?php if ($s['bank_name']): ?>
                <div style="font-size:.82rem;"><?= htmlspecialchars($s['bank_name']) ?></div>
                <code style="font-size:.78rem;"><?= htmlspecialchars($s['account_number']) ?></code>
              <?php else: ?>
                <span class="text-danger small">No bank info</span>
              <?php endif; ?>
            </td>
            <td data-label="Month"><?= htmlspecialchars($s['month']) ?></td>
            <td data-label="Gross" class="d-none d-sm-table-cell"><?= $fmt($s['amount']) ?></td>
            <td data-label="Deductions" class="d-none d-sm-table-cell">
              <?php if ($s['total_deductions'] > 0): ?>
                <span class="text-danger">− <?= $fmt($s['total_deductions']) ?></span>
                <div class="text-muted" style="font-size:.68rem;">
                  <?= htmlspecialchars(implode(', ', array_map(fn($d) => $d['label'], $salaryDeductions))) ?>
                </div>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td data-label="Net Pay"><strong><?= $fmt($net) ?></strong></td>
            <td data-label="Status">
              <span class="badge <?= $s['status'] === 'paid' ? 'bg-success' : 'bg-warning' ?>">
                <?= ucfirst($s['status']) ?>
              </span>
            </td>
            <td data-label="Date Paid" class="d-none d-md-table-cell"><?= $s['payment_date'] ? date('d M Y', strtotime($s['payment_date'])) : '—' ?></td>
            <td>
              <div class="d-flex gap-1" style="white-space:nowrap">
              <?php if ($s['status'] === 'pending'): ?>
                <button class="btn btn-sm btn-outline-primary"
                        data-bs-toggle="modal" data-bs-target="#deductionModal"
                        data-salary-id="<?= $s['id'] ?>"
                        data-staff-name="<?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?>"
                        data-gross="<?= $s['amount'] ?>"
                        data-deductions='<?= htmlspecialchars(json_encode(array_map(fn($d) => ['id' => $d['id'], 'label' => $d['label'], 'dtype' => $d['dtype'], 'amount' => $d['amount']], $salaryDeductions)), ENT_QUOTES) ?>'
                        title="Manage Deductions">
                  <i class="ri-subtract-line"></i>
                </button>
                <form id="paid-sal-<?= $s['id'] ?>" method="POST" action="<?= APP_URL ?>/finance/salaries/<?= $s['id'] ?>/paid" style="display:none;"><?= $this->csrfField() ?></form>
                <button class="btn btn-sm btn-outline-success" title="Mark Paid"
                        onclick="confirmWarnForm(document.getElementById('paid-sal-<?= $s['id'] ?>'), 'Mark as Paid?', 'Net pay <?= $fmt($net) ?> will be posted to the ledger.', 'Yes, mark paid'); return false;">
                  <i class="ri-check-line"></i>
                </button>
              <?php endif; ?>
                <a href="<?= APP_URL ?>/finance/salaries/<?= $s['id'] ?>/payslip" target="_blank" class="btn btn-sm btn-outline-secondary" title="Payslip PDF">
                  <i class="ri-file-text-line"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Record Salary Modal -->
<div class="modal fade" id="salaryModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header">
        <h5 class="modal-title">Record Salary</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/salaries/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Staff Member</label>
            <select name="user_id" class="form-select" required>
              <option value="">— Select Staff —</option>
              <?php foreach ($staff as $st): ?>
                <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['first_name'].' '.$st['last_name'].' ('.$st['display_name'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Month</label>
            <input type="text" name="month" class="form-control" placeholder="e.g. June 2026" value="<?= date('F Y') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Gross Amount</label>
            <input type="number" name="amount" class="form-control" step="0.01" min="1000" max="10000000" placeholder="e.g. 150000" required>
            <div class="form-text">Between NGN 1,000 and NGN 10,000,000. Add deductions after saving.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Initial Status</label>
            <select name="status" class="form-select">
              <option value="pending">Pending</option>
              <option value="paid">Paid</option>
            </select>
          </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Record</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Generate Month Modal -->
<div class="modal fade" id="generateModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header">
        <h5 class="modal-title"><i class="ri-refresh-line me-2"></i>Generate Payroll Month</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/salaries/generate">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Target Month</label>
            <input type="text" name="month" class="form-control" placeholder="e.g. August 2026" value="<?= date('F Y') ?>" required>
          </div>
          <div class="alert alert-info py-2 small mb-0">
            <i class="ri-information-line me-1"></i>
            Copies every staff salary (and their recurring deductions) from the most recent payroll month
            into the target month as <strong>pending</strong>. Staff who already have a record for the
            target month are skipped.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Generate</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Deductions Modal -->
<div class="modal fade" id="deductionModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header">
        <h5 class="modal-title"><i class="ri-subtract-line me-2"></i>Deductions</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="fw-semibold mb-1" id="dedStaffName"></p>
        <p class="text-muted small mb-3" id="dedGross"></p>

        <div id="dedList" class="mb-3"></div>

        <form method="POST" action="<?= APP_URL ?>/finance/salaries/deductions/store" class="border-top pt-3">
          <?= $this->csrfField() ?>
          <input type="hidden" name="salary_id" id="dedSalaryId">
          <div class="row g-2 mb-2">
            <div class="col-5">
              <select name="dtype" class="form-select form-select-sm">
                <option value="tax">Tax (PAYE)</option>
                <option value="pension">Pension</option>
                <option value="loan">Loan / Advance</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="col-7">
              <input type="text" name="label" class="form-control form-control-sm" placeholder="Label e.g. PAYE June" required>
            </div>
          </div>
          <div class="row g-2">
            <div class="col-7">
              <input type="number" name="amount" class="form-control form-control-sm" step="0.01" min="0.01" placeholder="Amount" required>
            </div>
            <div class="col-5">
              <button type="submit" class="btn btn-sm btn-primary w-100"><i class="ri-add-line me-1"></i>Add</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('deductionModal').addEventListener('show.bs.modal', function(e) {
  const btn = e.relatedTarget;
  document.getElementById('dedSalaryId').value = btn.dataset.salaryId;
  document.getElementById('dedStaffName').textContent = 'Staff: ' + btn.dataset.staffName;
  document.getElementById('dedGross').textContent = 'Gross: <?= $currency ?> ' + Number(btn.dataset.gross).toLocaleString();

  const list = document.getElementById('dedList');
  const items = JSON.parse(btn.dataset.deductions || '[]');
  if (!items.length) {
    list.innerHTML = '<p class="text-muted small mb-0">No deductions yet.</p>';
    return;
  }
  list.innerHTML = items.map(d => `
    <div class="d-flex justify-content-between align-items-center border rounded px-2 py-1 mb-1">
      <div class="small">${d.label} <span class="text-muted">(${d.dtype})</span></div>
      <div class="d-flex align-items-center gap-2">
        <strong class="small text-danger">− <?= $currency ?> ${Number(d.amount).toLocaleString()}</strong>
        <form method="POST" action="<?= APP_URL ?>/finance/salaries/deductions/${d.id}/delete" class="m-0">
          <?= str_replace(["\r","\n"], '', $this->csrfField()) ?>
          <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="ri-close-line"></i></button>
        </form>
      </div>
    </div>
  `).join('');
});
</script>
