<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4><i class="ri-bill-line me-2" style="color:var(--primary)"></i>Fee Structure</h4>
    <p>Define tuition and other fees per class and term</p>
  </div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#feeModal">
    <i class="ri-add-line me-1"></i> Add New Fee
  </button>
</div>

<div class="card mb-4">
  <div class="card-header"><i class="ri-file-copy-line me-2" style="color:var(--primary)"></i>Copy Fee Structure to New Term</div>
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/finance/fees/copy" class="row g-3 align-items-end" id="copyFeeForm">
      <?= $this->csrfField() ?>
      <div class="col-md-5">
        <label class="form-label small fw-semibold">Copy From</label>
        <select name="from_term_id" class="form-select" required>
          <option value="">— Select Term —</option>
          <?php foreach ($terms as $t): ?>
            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['session_name'].' — '.$t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label small fw-semibold">Copy To</label>
        <select name="to_term_id" class="form-select" required>
          <option value="">— Select Term —</option>
          <?php foreach ($terms as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $t['is_active'] ? 'selected' : '' ?>><?= htmlspecialchars($t['session_name'].' — '.$t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-outline-primary w-100"
                onclick="confirmWarnForm(document.getElementById('copyFeeForm'), 'Copy Fee Structure?', 'Every fee item from the source term will be copied into the target term. Existing items in the target term are left unchanged.', 'Yes, copy'); return false;">
          Copy
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Class</th><th>Term</th><th>Category</th><th>Amount</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($fees)): ?>
          <tr><td colspan="5" class="text-center py-4 text-muted">No fees defined yet.</td></tr>
          <?php else: ?>
          <?php foreach ($fees as $f): ?>
          <tr>
            <td><?= htmlspecialchars($f['class_name'].' '.$f['arm']) ?></td>
            <td><?= htmlspecialchars($f['term_name']) ?></td>
            <td><?= htmlspecialchars($f['category']) ?></td>
            <td><strong><?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($f['amount'], 2) ?></strong></td>
            <td>
              <form id="del-fee-<?= $f['id'] ?>" method="POST" action="<?= APP_URL ?>/finance/fees/<?= $f['id'] ?>/delete" style="display:none;"><?= $this->csrfField() ?></form>
              <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-fee-<?= $f['id'] ?>'), '<?= htmlspecialchars($f['category'], ENT_QUOTES) ?>')"><i class="ri-delete-bin-line"></i></button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Fee Modal -->
<div class="modal fade" id="feeModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header">
        <h5 class="modal-title">Define New Fee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/fees/store">
        <?= $this->csrfField() ?>
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label">Target Class</label>
            <select name="class_id" class="form-select" required>
              <option value="">— Select Class —</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['section_name'].' — '.$c['name'].' '.$c['arm']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Academic Term</label>
            <select name="term_id" class="form-select" required>
              <?php foreach ($terms as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $t['is_active'] ? 'selected' : '' ?>><?= htmlspecialchars($t['session_name'].' — '.$t['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Fee Category</label>
            <input type="text" name="category" class="form-control" placeholder="e.g. Tuition, Bus, Uniform" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Amount</label>
            <input type="text" name="amount" class="form-control" placeholder="0.00" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Save Fee</button>
        </div>
      </form>
    </div>
  </div>
</div>
