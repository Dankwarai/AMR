<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-checkbox-circle-line me-2" style="color:var(--primary)"></i>Attendance</h4>
    <p>Mark and track daily student attendance</p>
  </div>
  <a href="<?= APP_URL ?>/attendance/report" class="btn btn-outline-secondary">
    <i class="ri-bar-chart-line me-1"></i> Report
  </a>
</div>

<!-- Filter -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/attendance" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label">Class</label>
        <select name="class_id" class="form-select">
          <option value="">— Select Class —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['section_name'].' — '.$c['name'].' '.$c['arm']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date) ?>">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn-primary-custom w-100"><i class="ri-search-line me-1"></i>Load</button>
      </div>
    </form>
  </div>
</div>

<?php if ($classId && !empty($rows)): ?>
<!-- Quick mark all -->
<div class="d-flex gap-2 mb-3">
  <button class="btn btn-sm btn-outline-success" onclick="markAll('present')">✓ All Present</button>
  <button class="btn btn-sm btn-outline-danger"  onclick="markAll('absent')">✗ All Absent</button>
  <form method="POST" action="<?= APP_URL ?>/attendance/qr/generate" class="d-inline">
    <?= $this->csrfField() ?>
    <input type="hidden" name="class_id" value="<?= $classId ?>">
    <input type="hidden" name="date"     value="<?= htmlspecialchars($date) ?>">
    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="ri-qr-code-line me-1"></i>Generate QR Check-In</button>
  </form>
</div>

<form method="POST" action="<?= APP_URL ?>/attendance/save">
        <?= $this->csrfField() ?>
  <input type="hidden" name="class_id" value="<?= $classId ?>">
  <input type="hidden" name="date"     value="<?= htmlspecialchars($date) ?>">

  <div class="card">
    <div class="card-body p-0">
      <table class="table table-custom mb-0">
        <thead><tr><th>#</th><th>Student</th><th>ID</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
            <td><code><?= htmlspecialchars($r['student_id']) ?></code></td>
            <td>
              <div class="d-flex gap-2 attendance-row" data-uid="<?= $r['user_id'] ?>">
                <?php foreach (['present','absent','late','excused'] as $status): ?>
                <label class="d-flex align-items-center gap-1" style="cursor:pointer;font-size:.85rem;">
                  <input type="radio" name="attendance[<?= $r['user_id'] ?>]" value="<?= $status ?>"
                         <?= ($r['status'] ?? 'present') === $status ? 'checked' : '' ?>>
                  <span class="badge <?= match($status) {
                    'present' => 'bg-success', 'absent' => 'bg-danger',
                    'late' => 'bg-warning text-dark', 'excused' => 'bg-secondary'
                  } ?>"><?= ucfirst($status) ?></span>
                </label>
                <?php endforeach; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">
    <button type="submit" class="btn-primary-custom">
      <i class="ri-save-line me-1"></i>Save Attendance
    </button>
  </div>
</form>

<script>
function markAll(status) {
  document.querySelectorAll(`input[type=radio][value=${status}]`).forEach(r => r.checked = true);
}
</script>

<?php elseif ($classId): ?>
<div class="card"><div class="card-body text-center text-muted py-4">No students in this class.</div></div>
<?php endif; ?>
