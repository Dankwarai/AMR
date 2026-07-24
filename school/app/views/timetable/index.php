<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-calendar-schedule-line me-2" style="color:var(--primary)"></i>Timetable</h4>
    <p>Weekly schedule by class</p>
  </div>
  <?php if ($isAdmin): ?>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/timetable/builder" class="btn btn-outline-secondary">
      <i class="ri-tools-line me-1"></i> Template Builder
    </a>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addPeriodModal">
      <i class="ri-add-line me-1"></i> Add Period
    </button>
  </div>
  <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<!-- Section / class filter tabs (admin only) -->
<div class="card mb-4">
  <div class="card-body py-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <a href="<?= APP_URL ?>/timetable"
         class="btn <?= (!$sectionSlug && !$classId) ? 'btn-secondary' : 'btn-outline-secondary' ?> btn-sm">
        All
      </a>
      <?php foreach ($sections as $sec): ?>
      <a href="<?= APP_URL ?>/timetable?section=<?= strtolower(htmlspecialchars($sec['name'])) ?>"
         class="btn <?= $sectionSlug === strtolower($sec['name']) ? 'btn-secondary' : 'btn-outline-secondary' ?> btn-sm">
        <?= htmlspecialchars($sec['name']) ?>
      </a>
      <?php endforeach; ?>
      <a href="<?= APP_URL ?>/timetable?class_id=all"
         class="btn <?= $classId === 'all' ? 'btn-secondary' : 'btn-outline-secondary' ?> btn-sm">
        <i class="ri-layout-grid-line me-1"></i>All Classes
      </a>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
// Helper: render one timetable grid
function renderTimetableGrid(array $slots, array $days, array $activities, bool $isAdmin, string $classLabel = '', bool $isTemplate = false): void {
    // Build time columns from all slots
    $allTimes = [];
    foreach ($slots as $daySlots) {
        foreach ($daySlots as $s) {
            $key = substr($s['start_time'],0,5) . '–' . substr($s['end_time'],0,5);
            // is_break: template uses slot_type field; generated timetable uses empty subject
            $isBreak = (isset($s['slot_type']) && $s['slot_type'] === 'break')
                    || (!isset($s['slot_type']) && empty($s['subject_name']));
            $allTimes[$key] = ['start'=>$s['start_time'], 'end'=>$s['end_time'], 'is_break'=>$isBreak];
        }
    }
    ksort($allTimes);

    $periodNum = 1;
    foreach ($allTimes as $key => &$t) {
        if (!$t['is_break']) $t['period'] = $periodNum++;
    }
    unset($t);

    $slotIndex = [];
    foreach ($slots as $day => $daySlots) {
        foreach ($daySlots as $s) {
            $key = substr($s['start_time'],0,5) . '–' . substr($s['end_time'],0,5);
            $slotIndex[$day][$key][] = $s;
        }
    }
    ?>
    <div class="card mb-4">
      <div class="card-header py-2 d-flex justify-content-between align-items-center"
           style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <span><i class="ri-graduation-cap-line me-2"></i><strong><?= htmlspecialchars($classLabel) ?></strong></span>
        <?php if ($isTemplate): ?>
        <span class="badge" style="background:rgba(255,255,255,.25);font-size:.7rem;">Template</span>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($allTimes)): ?>
          <div class="text-center text-muted py-4">No periods scheduled yet.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-bordered mb-0 text-center" style="min-width:800px;">
            <thead>
              <tr>
                <th style="background:var(--primary);color:#fff;vertical-align:middle;width:100px;">DAYS</th>
                <?php foreach ($allTimes as $key => $t): ?>
                  <?php if ($t['is_break']): ?>
                  <th style="background:var(--maroon);color:#fff;vertical-align:middle;width:60px;writing-mode:vertical-rl;text-orientation:mixed;padding:12px 6px;font-size:.8rem;letter-spacing:2px;">BREAK</th>
                  <?php else: ?>
                  <th style="background:var(--primary);color:#fff;vertical-align:middle;">
                    <div style="font-size:1.1rem;font-weight:700;"><?= $t['period'] ?></div>
                    <div style="font-size:.68rem;font-weight:400;opacity:.85;"><?= substr($t['start'],0,5) ?><br><?= substr($t['end'],0,5) ?></div>
                  </th>
                  <?php endif; ?>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($days as $day): ?>
              <tr>
                <td style="background:#f0f4ec;font-weight:700;vertical-align:middle;font-size:.88rem;color:var(--primary);">
                  <?= $day ?>
                  <?php foreach (array_filter($activities, fn($a) => $a['day'] === $day) as $act): ?>
                    <div><span class="badge mt-1" style="background:var(--maroon);font-size:.6rem;">🏃 <?= htmlspecialchars($act['name']) ?></span></div>
                  <?php endforeach; ?>
                </td>
                <?php foreach ($allTimes as $key => $t): ?>
                  <?php if ($t['is_break']): ?>
                  <td style="background:rgba(128,0,0,.06);vertical-align:middle;">
                    <span style="writing-mode:vertical-rl;font-size:.7rem;color:var(--maroon);font-weight:600;letter-spacing:1px;">BREAK</span>
                  </td>
                  <?php else: ?>
                  <td style="vertical-align:middle;padding:5px;">
                    <?php if (!empty($slotIndex[$day][$key])): ?>
                      <?php foreach ($slotIndex[$day][$key] as $slot): ?>
                        <?php if (!empty($slot['subject_name'])): ?>
                        <div style="position:relative;">
                          <div class="fw-semibold" style="font-size:.8rem;color:#1a1a1a;"><?= htmlspecialchars($slot['subject_name']) ?></div>
                          <div style="font-size:.68rem;color:var(--primary);"><?= htmlspecialchars(($slot['first_name'] ?? '') . ' ' . ($slot['last_name'] ?? '')) ?></div>
                          <?php if ($isAdmin && isset($slot['slot_type']) === false): // only generated rows have delete ?>
                          <a href="#" onclick="confirmDeleteHref('<?= APP_URL ?>/timetable/<?= $slot['id'] ?>/delete', 'Timetable slot'); return false;"
                             style="position:absolute;top:-2px;right:-2px;color:var(--red);font-size:.7rem;line-height:1;">
                            <i class="ri-close-line"></i>
                          </a>
                          <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <span style="color:#ccc;font-size:.75rem;">—</span>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <span style="color:#ccc;font-size:.75rem;">—</span>
                    <?php endif; ?>
                  </td>
                  <?php endif; ?>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

// ── Render ─────────────────────────────────────────────────────────────────
if ($sectionSlug || $classId === 'all'):
    if (empty($allClassSlots)):
        echo '<div class="card"><div class="card-body text-center text-muted py-5">No timetable data found for this section.</div></div>';
    else:
        foreach ($allClassSlots as $entry):
            renderTimetableGrid($entry['slots'], $days, $activities, $isAdmin, $entry['label'], $entry['is_template'] ?? false);
        endforeach;
    endif;
elseif ($classId):
    $selectedClass = array_values(array_filter($classes, fn($c) => $c['id'] == $classId));
    $label = $selectedClass ? ($selectedClass[0]['section_name'] . ' — ' . $selectedClass[0]['name'] . ' ' . $selectedClass[0]['arm']) : 'Class';
    renderTimetableGrid($slots, $days, $activities, $isAdmin, $label);
elseif (!empty($slots)):
    // Teacher auto-view: render directly without needing a URL param
    renderTimetableGrid($slots, $days, $activities, $isAdmin, 'My Timetable');
else: ?>
<div class="card"><div class="card-body text-center text-muted py-5">
  <i class="ri-calendar-schedule-line" style="font-size:2rem;opacity:.3;"></i>
  <p class="mt-2 mb-0">No timetable assigned yet.</p>
</div></div>
<?php endif; ?>

<!-- Add Period Modal -->
<div class="modal fade" id="addPeriodModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Add Period</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/timetable/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Class</label>
            <select name="class_id" class="form-select" required>
              <option value="">— Select —</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($c['section_name'] . ' — ' . $c['name'] . ' ' . $c['arm']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Subject</label>
            <select name="subject_id" class="form-select" required>
              <option value="">— Select —</option>
              <?php foreach ($subjects as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Teacher</label>
            <select name="teacher_id" class="form-select" required>
              <option value="">— Select —</option>
              <?php foreach ($teachers as $t): ?>
                <option value="<?= $t['uid'] ?>"><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Day</label>
            <select name="day" class="form-select" required>
              <?php foreach ($days as $d): ?>
                <option value="<?= $d ?>"><?= $d ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label">Start Time</label>
              <input type="time" name="start_time" class="form-control" required>
            </div>
            <div class="col-6">
              <label class="form-label">End Time</label>
              <input type="time" name="end_time" class="form-control" required>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Add Period</button>
        </div>
      </form>
    </div>
  </div>
</div>
