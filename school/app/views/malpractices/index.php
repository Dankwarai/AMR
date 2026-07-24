<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-alert-line me-2" style="color:var(--primary)"></i>Exam Malpractice / Incident Log</h4>
    <p>Track and resolve exam misconduct cases</p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-2 px-3">
    <form method="GET" class="row g-2 align-items-center">
      <div class="col-auto">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">All Statuses</option>
          <?php foreach (['pending','investigating','confirmed','dismissed'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if (!empty($exams)): ?>
      <div class="col-auto">
        <select name="exam_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">All Exams</option>
          <?php foreach ($exams as $e): ?>
            <option value="<?= $e['id'] ?>" <?= $examId == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Student</th><th>Exam</th><th>Incident</th><th>Description</th><th>Status</th><th>Action Taken</th><th>Reported</th></tr></thead>
      <tbody>
        <?php if (empty($malpractices)): ?>
        <tr><td colspan="7" class="text-center py-4 text-muted">No incidents recorded.</td></tr>
        <?php else: ?>
        <?php foreach ($malpractices as $m): ?>
        <tr>
          <td><strong><?= htmlspecialchars($m['last_name'].' '.$m['first_name']) ?></strong><br><small class="text-muted"><?= $m['reg_no'] ?></small></td>
          <td><?= htmlspecialchars($m['exam_title']) ?><br><small class="text-muted"><?= htmlspecialchars($m['subject_name']) ?></small></td>
          <td><span class="badge bg-warning text-dark"><?= str_replace('_',' ',ucfirst($m['incident_type'])) ?></span></td>
          <td style="max-width:200px"><?= htmlspecialchars($m['description'] ?? '-') ?></td>
          <td>
            <span class="badge bg-<?= $m['status']==='confirmed'?'danger':($m['status']==='dismissed'?'secondary':($m['status']==='investigating'?'info':'warning')) ?>">
              <?= ucfirst($m['status']) ?>
            </span>
          </td>
          <td><?= htmlspecialchars($m['action_taken'] ?? '-') ?></td>
          <td style="font-size:.8rem"><?= date('d M Y', strtotime($m['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Resolve Modal -->
<div class="modal fade" id="resolveModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST" id="resolveForm">
      <?= $this->csrfField() ?>
      <div class="modal-header"><h5 class="modal-title">Resolve Incident</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="confirmed">Confirmed</option>
            <option value="dismissed">Dismissed</option>
            <option value="investigating">Investigating</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Action Taken</label>
          <textarea name="action_taken" class="form-control" rows="3" placeholder="e.g. Warning issued, Score voided"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div></div>
</div>

<script>
function resolveMalpractice(id) {
  document.getElementById('resolveForm').action = '<?= APP_URL ?>/malpractices/' + id + '/resolve';
  new bootstrap.Modal(document.getElementById('resolveModal')).show();
}
</script>
