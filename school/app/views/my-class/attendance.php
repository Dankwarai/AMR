<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-checkbox-circle-line me-2" style="color:var(--primary)"></i>Attendance — <?= htmlspecialchars($class['name'] . ' ' . $class['arm']) ?></h4>
    <p>Mark or review daily attendance</p>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form method="GET" class="d-flex align-items-center gap-3">
      <label class="fw-semibold mb-0">Date:</label>
      <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" class="form-control" style="width:180px;" max="<?= date('Y-m-d') ?>">
      <button type="submit" class="btn-primary-custom">Load</button>
    </form>
  </div>
</div>

<form method="POST" action="<?= APP_URL ?>/my-class/attendance/save">
        <?= $this->csrfField() ?>
  <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-custom mb-0">
          <thead><tr><th>Student</th><th>Reg No</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th></tr></thead>
          <tbody>
            <?php if (empty($students)): ?>
            <tr><td colspan="6" class="text-center py-4 text-muted">No students in this class.</td></tr>
            <?php else: foreach ($students as $s):
              $uid = $s['user_id'] ?? $s['student_id']; // fallback
              // We need user_id — it's in the query via JOIN
              $status = $s['status'] ?? 'present';
            ?>
            <tr>
              <td><strong><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></strong></td>
              <td><code><?= htmlspecialchars($s['reg_no']) ?></code></td>
              <?php foreach (['present','absent','late','excused'] as $opt): ?>
              <td class="text-center">
                <input type="radio" name="attendance[<?= $s['user_id'] ?? '' ?>]" value="<?= $opt ?>"
                  <?= $status === $opt ? 'checked' : '' ?>
                  style="width:18px;height:18px;accent-color:var(--primary);">
              </td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php if (!empty($students)): ?>
  <div class="mt-3 text-end">
    <button type="submit" class="btn-primary-custom"><i class="ri-save-line me-1"></i>Save Attendance</button>
  </div>
  <?php endif; ?>
</form>
