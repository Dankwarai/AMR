<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-calendar-event-line me-2" style="color:var(--primary)"></i>Exam Schedule Calendar</h4>
    <p>View all scheduled exam sessions</p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-2 px-3">
    <form method="GET" class="row g-2 align-items-center">
      <div class="col-auto">
        <select name="section_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="0">All Sections</option>
          <?php foreach ($sections as $sec): ?>
            <option value="<?= $sec['id'] ?>" <?= $sectionId == $sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sec['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($startDate) ?>">
      </div>
      <div class="col-auto">
        <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($endDate) ?>">
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="ri-filter-3-line"></i> Filter</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Date</th><th>Time</th><th>Exam</th><th>Subject</th><th>Class</th><th>Invigilator</th><th>Notes</th></tr></thead>
      <tbody>
        <?php if (empty($calendar)): ?>
        <tr><td colspan="7" class="text-center py-4 text-muted">No exam sessions scheduled.</td></tr>
        <?php else: ?>
        <?php foreach ($calendar as $s): ?>
        <tr>
          <td><strong><?= date('d M Y', strtotime($s['date'])) ?></strong></td>
          <td><?= date('H:i', strtotime($s['start_time'])) ?> - <?= date('H:i', strtotime($s['end_time'])) ?></td>
          <td><?= htmlspecialchars($s['exam_title']) ?></td>
          <td><?= htmlspecialchars($s['subject_name']) ?></td>
          <td><?= htmlspecialchars($s['class_name'].' '.$s['arm']) ?></td>
          <td><?= $s['invigilator_first'] ? htmlspecialchars($s['invigilator_first'].' '.$s['invigilator_last']) : '<span class="text-muted">Unassigned</span>' ?></td>
          <td><?= htmlspecialchars($s['notes'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
