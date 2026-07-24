<?php
// Load existing installment plans for lookup
$db = \Database::connect();
$plans = [];
if (!empty($debtors)) {
    $pRows = $db->query("SELECT student_id, fee_id, installments, notes FROM fee_installment_plans")->fetchAll();
    foreach ($pRows as $plan) {
        $plans[$plan['student_id'] . '_' . $plan['fee_id']] = $plan;
    }
}
$currency = $settings['currency'] ?? 'NGN';
?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-user-unfollow-line me-2" style="color:var(--red)"></i>Debtors Report</h4>
    <p class="text-muted mb-0">Students with outstanding fee balances</p>
  </div>
  <a href="<?= APP_URL ?>/finance" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<!-- Term Filter -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/finance/debtors" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label small fw-semibold">Select Term</label>
        <select name="term_id" class="form-select" required>
          <option value="">— Select Term —</option>
          <?php foreach ($terms as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $termId == $t['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($t['session_name'].' — '.$t['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><button type="submit" class="btn-primary-custom w-100">Generate</button></div>
    </form>
  </div>
</div>

<?php if ($termId && empty($debtors)): ?>
<div class="card">
  <div class="card-body text-center text-success py-5">
    <i class="ri-checkbox-circle-line" style="font-size:2.5rem;"></i>
    <p class="mt-2 mb-0 fw-semibold">All students are up to date with fees for this term! 🎉</p>
  </div>
</div>
<?php elseif (!empty($debtors)): ?>

<!-- Summary Bar -->
<?php
  $totalOwed    = array_sum(array_column($debtors, 'amount'));
  $totalPaid    = array_sum(array_column($debtors, 'paid'));
  $totalBalance = array_sum(array_column($debtors, 'balance'));
  $partialCount = count(array_filter($debtors, fn($d) => $d['paid'] > 0 && $d['paid'] < $d['amount']));
  $fullOwing    = count(array_filter($debtors, fn($d) => $d['paid'] == 0));
?>
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon red"><i class="ri-user-unfollow-line"></i></div>
      <div><div class="stat-value"><?= count($debtors) ?></div><div class="stat-label">Debtors</div></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon maroon"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1rem;"><?= $currency ?> <?= number_format($totalBalance, 2) ?></div>
        <div class="stat-label">Total Outstanding</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fff3cd;"><i class="ri-bar-chart-line" style="color:#f59e0b;"></i></div>
      <div>
        <div class="stat-value"><?= $partialCount ?> Partial</div>
        <div class="stat-label"><?= $fullOwing ?> Fully Owing</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="ri-list-check me-2"></i>Outstanding Balances</span>
    <small class="text-muted"><?= count($debtors) ?> student(s)</small>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead>
          <tr>
            <th>Student</th>
            <th>Parent Contact</th>
            <th>Class</th>
            <th>Fee Category</th>
            <th>Total</th>
            <th>Paid</th>
            <th>Balance</th>
            <th>Status</th>
            <th>Plan</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($debtors as $d):
            $balance    = $d['balance'];
            $isPartial  = $d['paid'] > 0 && $d['paid'] < $d['amount'];
            $isOwing    = $d['paid'] == 0;
            $planKey    = ($d['student_db_id'] ?? '') . '_' . ($d['fee_id'] ?? '');
            $hasPlan    = isset($plans[$planKey]);
          ?>
          <tr>
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($d['first_name'].' '.$d['last_name']) ?></div>
              <code style="font-size:.75rem;"><?= htmlspecialchars($d['student_id']) ?></code>
            </td>
            <td class="small">
              <?php if (!empty($d['parent_name'])): ?>
                <div class="text-muted" style="font-size:.72rem;"><?= htmlspecialchars($d['parent_name']) ?></div>
              <?php endif; ?>
              <?php if (!empty($d['parent_phone'])): ?>
                <div><a href="tel:<?= htmlspecialchars($d['parent_phone']) ?>"><i class="ri-phone-line me-1"></i><?= htmlspecialchars($d['parent_phone']) ?></a></div>
              <?php endif; ?>
              <?php if (!empty($d['parent_email'])): ?>
                <div><a href="mailto:<?= htmlspecialchars($d['parent_email']) ?>"><i class="ri-mail-line me-1"></i><?= htmlspecialchars($d['parent_email']) ?></a></div>
              <?php endif; ?>
              <?php if (empty($d['parent_phone']) && empty($d['parent_email'])): ?>
                <?php if (empty($d['parent_name'])): ?>
                  <a href="<?= APP_URL ?>/students/<?= $d['student_db_id'] ?? '' ?>/profile" class="text-danger fw-semibold" style="font-size:.72rem;">
                    <i class="ri-user-add-line me-1"></i>No guardian linked — fix it
                  </a>
                <?php else: ?>
                  <span class="text-muted">No phone/email on file</span>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($d['class_name']) ?></td>
            <td><?= htmlspecialchars($d['category'] ?? '—') ?></td>
            <td><?= $currency ?> <?= number_format($d['amount'], 2) ?></td>
            <td class="text-success"><?= $currency ?> <?= number_format($d['paid'], 2) ?></td>
            <td><strong style="color:var(--red);"><?= $currency ?> <?= number_format($balance, 2) ?></strong></td>
            <td>
              <?php if ($isPartial): ?>
                <span class="badge" style="background:#f59e0b;">⬤ Partial</span>
              <?php else: ?>
                <span class="badge bg-danger">Owing</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($hasPlan): ?>
                <span class="badge bg-info text-dark" title="<?= htmlspecialchars($plans[$planKey]['notes'] ?? '') ?>">
                  <?= $plans[$planKey]['installments'] ?> parts
                </span>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <!-- Installment Plan -->
                <button class="btn btn-sm btn-outline-primary"
                        data-bs-toggle="modal" data-bs-target="#planModal"
                        data-student-id="<?= $d['student_db_id'] ?? '' ?>"
                        data-fee-id="<?= $d['fee_id'] ?? '' ?>"
                        data-student-name="<?= htmlspecialchars($d['first_name'].' '.$d['last_name']) ?>"
                        data-installments="<?= $hasPlan ? $plans[$planKey]['installments'] : 2 ?>"
                        data-notes="<?= htmlspecialchars($hasPlan ? ($plans[$planKey]['notes'] ?? '') : '') ?>"
                        title="Set Installment Plan">
                  <i class="ri-calendar-todo-line"></i>
                </button>
                <!-- Send Reminder -->
                <form method="POST" action="<?= APP_URL ?>/finance/send-reminder" style="display:inline;">
        <?= $this->csrfField() ?>
                  <input type="hidden" name="student_id" value="<?= $d['student_db_id'] ?? '' ?>">
                  <input type="hidden" name="term_id"    value="<?= $termId ?>">
                  <button type="submit" class="btn btn-sm btn-outline-warning" title="Email Reminder to Parent"
                          onclick="confirmWarnForm(this.closest('form'), 'Send Reminder?', 'A fee reminder will be sent to the parent.', 'Yes, send'); return false;">
                    <i class="ri-mail-send-line"></i>
                  </button>
                </form>
                <!-- Download Invoice -->
                <a href="<?= APP_URL ?>/finance/invoice/<?= $d['student_db_id'] ?? '' ?>/<?= $termId ?>/pdf" target="_blank" class="btn btn-sm btn-outline-secondary" title="Download Invoice PDF">
                  <i class="ri-file-download-line"></i>
                </a>
                <!-- Discount / Waiver -->
                <button class="btn btn-sm btn-outline-success"
                        data-bs-toggle="modal" data-bs-target="#adjustModal"
                        data-student-id="<?= $d['student_db_id'] ?? '' ?>"
                        data-fee-id="<?= $d['fee_id'] ?? '' ?>"
                        data-student-name="<?= htmlspecialchars($d['first_name'].' '.$d['last_name']) ?>"
                        data-fee-label="<?= htmlspecialchars($d['category'] ?? '') ?>"
                        title="Grant Discount / Waiver">
                  <i class="ri-discount-percent-line"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Installment Plan Modal -->
<div class="modal fade" id="planModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title"><i class="ri-calendar-todo-line me-2"></i>Set Installment Plan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/installment-plan">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <input type="hidden" name="student_id" id="planStudentId">
          <input type="hidden" name="fee_id"     id="planFeeId">
          <input type="hidden" name="term_id"    value="<?= $termId ?>">

          <p class="fw-semibold mb-3" id="planStudentName"></p>

          <div class="mb-3">
            <label class="form-label">Number of Installments</label>
            <select name="installments" id="planInstallments" class="form-select" required>
              <option value="2">2 Parts (e.g. half-term & end of term)</option>
              <option value="3">3 Parts (monthly)</option>
              <option value="4">4 Parts (weekly)</option>
              <option value="6">6 Parts</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Notes / Agreement Details <span class="text-muted">(optional)</span></label>
            <textarea name="notes" id="planNotes" class="form-control" rows="3"
                      placeholder="e.g. Parent agreed to pay 50% by Friday 20th June…"></textarea>
          </div>
          <div class="alert alert-info py-2 small mb-0">
            <i class="ri-information-line me-1"></i>
            This records the payment agreement. Actual payments are still recorded individually using <strong>Record Payment</strong>.
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom"><i class="ri-save-line me-1"></i>Save Plan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Discount / Waiver Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title"><i class="ri-discount-percent-line me-2"></i>Grant Discount / Waiver</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/adjustments/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <input type="hidden" name="student_id" id="adjStudentId">
          <input type="hidden" name="fee_id"     id="adjFeeId">
          <input type="hidden" name="redirect"   value="/finance/debtors?term_id=<?= $termId ?>">

          <p class="fw-semibold mb-1" id="adjStudentName"></p>
          <p class="text-muted small mb-3" id="adjFeeLabel"></p>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Kind</label>
              <select name="kind" class="form-select" required>
                <option value="discount">Discount</option>
                <option value="scholarship">Scholarship</option>
                <option value="waiver">Waiver</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Type</label>
              <select name="adjust_type" class="form-select">
                <option value="percent">Percent (%)</option>
                <option value="fixed">Fixed Amount</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Value</label>
            <input type="number" name="value" class="form-control" step="0.01" min="0.01" required>
            <div class="form-text">For percent: 50 = half off. For fixed: amount deducted from the fee.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Reason</label>
            <input type="text" name="reason" class="form-control" placeholder="e.g. Scholarship approved by proprietor">
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom"><i class="ri-save-line me-1"></i>Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('adjustModal').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('adjStudentId').value = btn.dataset.studentId;
    document.getElementById('adjFeeId').value     = btn.dataset.feeId;
    document.getElementById('adjStudentName').textContent = 'Student: ' + btn.dataset.studentName;
    document.getElementById('adjFeeLabel').textContent    = 'Fee: ' + btn.dataset.feeLabel;
});

document.getElementById('planModal').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('planStudentId').value   = btn.dataset.studentId;
    document.getElementById('planFeeId').value       = btn.dataset.feeId;
    document.getElementById('planStudentName').textContent = 'Student: ' + btn.dataset.studentName;
    document.getElementById('planNotes').value       = btn.dataset.notes || '';
    const sel = document.getElementById('planInstallments');
    for (let opt of sel.options) { opt.selected = (opt.value == btn.dataset.installments); }
});
</script>
