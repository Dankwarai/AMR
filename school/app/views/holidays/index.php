<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4><i class="ri-calendar-event-line me-2" style="color:var(--primary)"></i>Calendar &amp; Holidays</h4>
    <p>View academic calendar with holidays, exam sessions, and term dates</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/holidays/all" class="btn btn-outline-secondary"><i class="ri-list-check me-1"></i>All Holidays</a>
    <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal','vice_principal'])): ?>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
      <i class="ri-add-line me-1"></i> Add Holiday
    </button>
    <?php endif; ?>
  </div>
</div>

<!-- Month Navigation -->
<div class="d-flex justify-content-between align-items-center mb-4">
  <a href="?month=<?= date('m', strtotime('-1 month', $firstDay)) ?>&year=<?= date('Y', strtotime('-1 month', $firstDay)) ?>" class="btn btn-outline-secondary btn-sm">
    <i class="ri-arrow-left-s-line"></i> Prev
  </a>
  <h5 class="mb-0"><?= date('F Y', $firstDay) ?></h5>
  <a href="?month=<?= date('m', strtotime('+1 month', $firstDay)) ?>&year=<?= date('Y', strtotime('+1 month', $firstDay)) ?>" class="btn btn-outline-secondary btn-sm">
    Next <i class="ri-arrow-right-s-line"></i>
  </a>
</div>

<!-- Calendar Grid -->
<div class="card mb-4">
  <div class="card-body p-3">
    <style>
    .cal-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:4px; }
    .cal-header { text-align:center; font-size:.8rem; font-weight:600; color:#888; padding:6px 0; }
    .cal-day { min-height:80px; background:#fafafa; border-radius:8px; padding:6px; font-size:.82rem; position:relative; }
    .cal-day.faded { opacity:.35; }
    .cal-day.today { background:#e8f4f8; }
    .cal-num { font-weight:600; margin-bottom:4px; }
    .cal-event { padding:1px 4px; border-radius:4px; margin-bottom:2px; font-size:.7rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .cal-event.holiday { background:#fce4ec; color:#c62828; }
    .cal-event.exam { background:#e8f5e9; color:#2e7d32; }
    .cal-event.term { background:#fff3e0; color:#e65100; }
    @media (max-width:576px) {
      .cal-day { min-height:50px; font-size:.72rem; padding:3px; }
      .cal-event { font-size:.62rem; }
    }
    </style>

    <?php
    $holidayMap = [];
    foreach ($holidays as $h) {
        $holidayMap[$h['date']][] = $h;
    }
    $examMap = [];
    foreach ($examSessions as $e) {
        $examMap[$e['date']][] = $e;
    }
    $termRanges = [];
    foreach ($terms as $t) {
        if ($t['start_date'] && $t['end_date']) {
            $start = new \DateTime($t['start_date']);
            $end   = new \DateTime($t['end_date']);
            $interval = new \DateInterval('P1D');
            $period   = new \DatePeriod($start, $interval, $end->modify('+1 day'));
            foreach ($period as $d) {
                $termRanges[$d->format('Y-m-d')][] = $t['session_name'] . ' - ' . $t['name'] . ' Term';
            }
        }
    }
    $today = date('Y-m-d');
    ?>

    <div class="cal-grid">
      <div class="cal-header">Sun</div>
      <div class="cal-header">Mon</div>
      <div class="cal-header">Tue</div>
      <div class="cal-header">Wed</div>
      <div class="cal-header">Thu</div>
      <div class="cal-header">Fri</div>
      <div class="cal-header">Sat</div>

      <?php for ($i = 0; $i < $startDow; $i++): ?>
        <div class="cal-day faded"></div>
      <?php endfor; ?>

      <?php for ($d = 1; $d <= $daysInMonth; $d++):
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        $isToday = $dateStr === $today;
        $dayEvents = [];
        if (isset($holidayMap[$dateStr])) {
            foreach ($holidayMap[$dateStr] as $h) {
                $dayEvents[] = ['type' => 'holiday', 'label' => htmlspecialchars($h['name']), 'id' => $h['id']];
            }
        }
        if (isset($examMap[$dateStr])) {
            foreach ($examMap[$dateStr] as $e) {
                $dayEvents[] = ['type' => 'exam', 'label' => htmlspecialchars($e['exam_name'])];
            }
        }
        if (isset($termRanges[$dateStr])) {
            foreach ($termRanges[$dateStr] as $t) {
                $dayEvents[] = ['type' => 'term', 'label' => htmlspecialchars($t)];
            }
        }
      ?>
        <div class="cal-day <?= $isToday ? 'today' : '' ?>">
          <div class="cal-num"><?= $d ?></div>
          <?php foreach (array_slice($dayEvents, 0, 3) as $ev): ?>
            <div class="cal-event <?= $ev['type'] ?>" title="<?= $ev['label'] ?>">
              <?= $ev['label'] ?>
            </div>
          <?php endforeach; ?>
          <?php if (count($dayEvents) > 3): ?>
            <div style="font-size:.62rem;color:#999;">+<?= count($dayEvents) - 3 ?> more</div>
          <?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>
</div>

<!-- Legend -->
<div class="d-flex gap-3 mb-4 flex-wrap">
  <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#fce4ec;vertical-align:middle;margin-right:4px;"></span> Holiday</span>
  <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#e8f5e9;vertical-align:middle;margin-right:4px;"></span> Exam</span>
  <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#fff3e0;vertical-align:middle;margin-right:4px;"></span> Term Period</span>
</div>

<!-- Holidays List -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Holidays This Month</span>
    <span class="badge bg-secondary"><?= count($holidays) ?></span>
  </div>
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Date</th><th>Name</th><th>Section</th><th>Recurring</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($holidays)): ?>
        <tr><td colspan="5" class="text-center py-4 text-muted">No holidays this month.</td></tr>
        <?php else: ?>
        <?php foreach ($holidays as $h): ?>
        <tr>
          <td><?= date('d M Y', strtotime($h['date'])) ?></td>
          <td><strong><?= htmlspecialchars($h['name']) ?></strong></td>
          <td><?= htmlspecialchars($h['section_name'] ?? 'All Sections') ?></td>
          <td><?= $h['is_recurring'] ? '<span class="badge bg-info">Yearly</span>' : '<span class="text-muted small">—</span>' ?></td>
          <td>
            <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal'])): ?>
            <div class="d-flex gap-1">
              <button class="btn btn-sm btn-outline-secondary" onclick="editHoliday(<?= $h['id'] ?>, '<?= htmlspecialchars(addslashes($h['name'])) ?>', '<?= $h['date'] ?>', <?= $h['section_id'] ?? 'null' ?>, <?= $h['is_recurring'] ?>)" title="Edit">
                <i class="ri-pencil-line"></i>
              </button>
              <form method="POST" action="<?= APP_URL ?>/holidays/<?= $h['id'] ?>/delete" onsubmit="return confirm('Delete this holiday?')" class="d-inline">
                <?= $this->csrfField() ?>
                <button class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i></button>
              </form>
            </div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Holiday Modal -->
<div class="modal fade" id="addHolidayModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content" style="border-radius:14px;border:none;">
    <div class="modal-header"><h5 class="modal-title">Add Holiday</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST" action="<?= APP_URL ?>/holidays/store">
      <?= $this->csrfField() ?>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Holiday Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Date *</label><input type="date" name="date" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Section</label>
          <select name="section_id" class="form-select">
            <option value="">All Sections</option>
            <?php foreach ($sections as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-check">
          <input type="checkbox" name="is_recurring" class="form-check-input" id="addRecurring" value="1">
          <label class="form-check-label" for="addRecurring">Recurring yearly (e.g. public holidays)</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-primary-custom">Add Holiday</button>
      </div>
    </form>
  </div></div>
</div>

<!-- Edit Holiday Modal -->
<div class="modal fade" id="editHolidayModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content" style="border-radius:14px;border:none;">
    <div class="modal-header"><h5 class="modal-title">Edit Holiday</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form id="editHolidayForm" method="POST">
      <?= $this->csrfField() ?>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Holiday Name *</label><input type="text" name="name" id="edit-name" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Date *</label><input type="date" name="date" id="edit-date" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Section</label>
          <select name="section_id" id="edit-section_id" class="form-select">
            <option value="">All Sections</option>
            <?php foreach ($sections as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-check">
          <input type="checkbox" name="is_recurring" class="form-check-input" id="editRecurring" value="1">
          <label class="form-check-label" for="editRecurring">Recurring yearly</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-primary-custom">Update Holiday</button>
      </div>
    </form>
  </div></div>
</div>

<script>
function editHoliday(id, name, date, sectionId, recurring) {
  document.getElementById('edit-name').value = name;
  document.getElementById('edit-date').value = date;
  document.getElementById('edit-section_id').value = sectionId || '';
  document.getElementById('editRecurring').checked = !!recurring;
  document.getElementById('editHolidayForm').action = '<?= APP_URL ?>/holidays/' + id + '/update';
  new bootstrap.Modal(document.getElementById('editHolidayModal')).show();
}
</script>
