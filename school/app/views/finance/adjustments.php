<?php
$currency = $settings['currency'] ?? 'NGN';
$fmt = fn($n) => $currency . ' ' . number_format((float)$n, 2);
$discounts = array_filter($adjustments, fn($a) => $a['kind'] !== 'penalty');
$penalties = array_filter($adjustments, fn($a) => $a['kind'] === 'penalty');
$totalValue = 0;
foreach ($discounts as $a) {
    $totalValue += $a['adjust_type'] === 'percent'
        ? (float)$a['fee_amount'] * (float)$a['value'] / 100
        : (float)$a['value'];
}
?>
<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-discount-percent-line me-2" style="color:var(--primary)"></i>Discounts &amp; Waivers</h4>
    <p>Scholarships, discounts, waivers and late-payment penalties per student</p>
  </div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#adjustModal">
    <i class="ri-add-line me-1"></i> New Adjustment
  </button>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon green"><i class="ri-discount-percent-line"></i></div>
      <div>
        <div class="stat-value"><?= count($discounts) ?></div>
        <div class="stat-label">Active Discounts / Waivers</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon maroon"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $fmt($totalValue) ?></div>
        <div class="stat-label">Total Value Granted</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(220,38,38,.12);color:var(--red);"><i class="ri-alarm-warning-line"></i></div>
      <div>
        <div class="stat-value"><?= count($penalties) ?></div>
        <div class="stat-label">Late-Payment Penalties</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">All Adjustments</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Student</th><th>Fee</th><th>Kind</th><th>Adjustment</th><th>Reason</th><th>By</th><th>Date</th><th></th></tr></thead>
        <tbody>
          <?php if (empty($adjustments)): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">No adjustments yet.</td></tr>
          <?php else: ?>
          <?php foreach ($adjustments as $a): ?>
          <tr>
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($a['first_name'].' '.$a['last_name']) ?></div>
              <code style="font-size:.75rem;"><?= htmlspecialchars($a['sid_code']) ?></code>
            </td>
            <td>
              <?= htmlspecialchars($a['category']) ?>
              <div class="text-muted" style="font-size:.72rem;"><?= htmlspecialchars($a['class_name'].' '.$a['arm'].' — '.$a['term_name']) ?></div>
            </td>
            <td>
              <?php $kindColor = match($a['kind']) {
                'scholarship' => 'bg-primary', 'waiver' => 'bg-info text-dark',
                'penalty' => 'bg-danger', default => 'bg-success',
              }; ?>
              <span class="badge <?= $kindColor ?>"><?= ucfirst($a['kind']) ?></span>
            </td>
            <td>
              <strong>
                <?= $a['adjust_type'] === 'percent'
                    ? rtrim(rtrim(number_format($a['value'], 2), '0'), '.') . '%'
                    : $fmt($a['value']) ?>
              </strong>
              <?php if ($a['adjust_type'] === 'percent'): ?>
                <div class="text-muted" style="font-size:.72rem;">= <?= $fmt((float)$a['fee_amount'] * (float)$a['value'] / 100) ?></div>
              <?php endif; ?>
            </td>
            <td class="small"><?= htmlspecialchars($a['reason'] ?? '—') ?></td>
            <td class="small text-muted"><?= htmlspecialchars($a['created_by_name'] ?? 'System') ?></td>
            <td class="small text-muted"><?= date('d M Y', strtotime($a['created_at'])) ?></td>
            <td>
              <?php if ($gate->anyRole('super_admin')): ?>
              <form id="del-adj-<?= $a['id'] ?>" method="POST" action="<?= APP_URL ?>/finance/adjustments/<?= $a['id'] ?>/delete" style="display:none;"><?= $this->csrfField() ?></form>
              <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-adj-<?= $a['id'] ?>'), '<?= htmlspecialchars(ucfirst($a['kind']), ENT_QUOTES) ?>')"><i class="ri-delete-bin-line"></i></button>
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

<!-- New Adjustment Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">New Adjustment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/adjustments/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Student</label>
            <input type="text" id="adjStudentSearch" class="form-control" placeholder="Search student…" autocomplete="off">
            <input type="hidden" name="student_id" id="adjStudentId">
            <div id="adjStudentDropdown" class="list-group mt-1" style="display:none;position:absolute;z-index:9999;width:90%;"></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Fee</label>
            <select name="fee_id" class="form-select" required>
              <option value="">— Select Fee —</option>
              <?php foreach ($feeOptions as $f): ?>
                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['class_name'].' '.$f['arm'].' — '.$f['category'].' ('.$f['term_name'].') — '.$fmt($f['amount'])) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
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
            <input type="text" name="reason" class="form-control" placeholder="e.g. Staff child scholarship">
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Save Adjustment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
let adjSearchTimer;
document.getElementById('adjStudentSearch').addEventListener('input', function() {
  clearTimeout(adjSearchTimer);
  const q = this.value.trim();
  if (q.length < 2) { document.getElementById('adjStudentDropdown').style.display='none'; return; }
  adjSearchTimer = setTimeout(() => {
    fetch(`<?= APP_URL ?>/api/search-students?q=${encodeURIComponent(q)}`)
      .then(r => r.json())
      .then(data => {
        const dd = document.getElementById('adjStudentDropdown');
        if (!data.length) { dd.style.display='none'; return; }
        dd.innerHTML = data.map(s =>
          `<button type="button" class="list-group-item list-group-item-action" onclick="adjSelectStudent(${s.id},'${s.name}')">
            ${s.name} <small class="text-muted">${s.student_id}</small>
          </button>`
        ).join('');
        dd.style.display = 'block';
      });
  }, 300);
});

function adjSelectStudent(id, name) {
  document.getElementById('adjStudentId').value = id;
  document.getElementById('adjStudentSearch').value = name;
  document.getElementById('adjStudentDropdown').style.display = 'none';
}
</script>
