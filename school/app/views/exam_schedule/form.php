<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-calendar-check-line me-2" style="color:var(--primary)"></i>Schedule Exam Session</h4>
    <p><?= htmlspecialchars($exam['title']) ?> — <?= htmlspecialchars($exam['subject_name']) ?> — <?= htmlspecialchars($exam['class_name'].' '.$exam['arm']) ?></p>
  </div>
  <a href="<?= APP_URL ?>/exam-schedule" class="btn btn-outline-secondary"><i class="ri-calendar-line me-1"></i> View Calendar</a>
</div>

<?php if (!empty($sessions)): ?>
<div class="card mb-3">
  <div class="card-header bg-white">Existing Sessions</div>
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Date</th><th>Time</th><th>Invigilator</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($sessions as $s): ?>
        <tr>
          <td><?= date('d M Y', strtotime($s['date'])) ?></td>
          <td><?= date('H:i', strtotime($s['start_time'])) ?> - <?= date('H:i', strtotime($s['end_time'])) ?></td>
          <td><?= htmlspecialchars(($s['first_name']??'').' '.($s['last_name']??'') ?: 'Unassigned') ?></td>
          <td>
            <form method="POST" action="<?= APP_URL ?>/exam-schedule/<?= $s['id'] ?>/delete" onsubmit="return confirm('Remove this session?')">
              <?= $this->csrfField() ?>
              <button class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header bg-white">Add Session</div>
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/exam-schedule/<?= $exam['id'] ?>/store">
      <?= $this->csrfField() ?>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Date <span class="text-danger">*</span></label>
          <input type="date" name="date" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Start Time <span class="text-danger">*</span></label>
          <input type="time" name="start_time" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">End Time <span class="text-danger">*</span></label>
          <input type="time" name="end_time" class="form-control" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Invigilator</label>
          <select name="invigilator_id" class="form-select">
            <option value="">Unassigned</option>
            <?php foreach ($teachers as $t): ?>
              <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['first_name'].' '.$t['last_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">Notes (optional)</label>
          <input name="notes" class="form-control" placeholder="e.g. Bring calculators">
        </div>
      </div>
      <div class="mt-3">
        <button type="submit" class="btn btn-primary-custom"><i class="ri-calendar-check-line me-1"></i> Schedule Session</button>
      </div>
    </form>
  </div>
</div>
