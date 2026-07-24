<?php
// $days is passed from the controller
?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-tools-line me-2" style="color:var(--primary)"></i>Timetable Template Builder</h4>
    <p>Define a weekly template (periods + breaks), then generate it into class timetables</p>
  </div>
  <a href="<?= APP_URL ?>/timetable" class="btn btn-outline-secondary btn-sm">
    <i class="ri-arrow-left-line me-1"></i> View Timetables
  </a>
</div>

<!-- Step 1: Select scope -->
<div class="card mb-4">
  <div class="card-header"><i class="ri-filter-line me-2" style="color:var(--primary)"></i>Step 1 — Select Scope</div>
  <div class="card-body">
    <form method="GET" action="<?= APP_URL ?>/timetable/builder" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Section</label>
        <select name="tpl_section_id" id="scopeSection" class="form-select" onchange="this.form.submit()">
          <option value="">— All Sections —</option>
          <?php foreach ($sections as $sec): ?>
            <option value="<?= $sec['id'] ?>" <?= $tplSectionId == $sec['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($sec['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Class <small class="text-muted">(optional — leave blank for whole section)</small></label>
        <select name="tpl_class_id" class="form-select" onchange="this.form.submit()">
          <option value="">— Whole Section —</option>
          <?php foreach ($classes as $c):
            if ($tplSectionId && $c['section_id'] != $tplSectionId) continue; ?>
            <option value="<?= $c['id'] ?>" <?= $tplClassId == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name'] . ' ' . $c['arm']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if (!$tplSectionId && !$tplClassId): ?>
<div class="card"><div class="card-body text-center text-muted py-5">
  <i class="ri-arrow-up-line" style="font-size:2rem;"></i><br>Select a section or class above to start building.
</div></div>
<?php else: ?>

<!-- Quick Setup -->
<div class="card mb-4">
  <div class="card-header"><i class="ri-flashlight-line me-2" style="color:var(--primary)"></i>Quick Setup — 8 Periods/Day</div>
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/timetable/quick-setup"
          onsubmit="confirmWarnForm(this, 'Regenerate Template?', 'This will clear the current template and regenerate 8 period slots for the selected days.', 'Yes, regenerate'); return false;">
      <?= $this->csrfField() ?>
      <input type="hidden" name="section_id" value="<?= $tplSectionId ?>">
      <input type="hidden" name="class_id"   value="<?= $tplClassId ?>">
      <div class="row g-3 align-items-end">
        <div class="col-md-2">
          <label class="form-label">School Start</label>
          <input type="time" name="start_time" class="form-control" value="08:00" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Period Duration (min)</label>
          <input type="number" name="period_minutes" class="form-control" value="40" min="20" max="120" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Break After Period #</label>
          <input type="number" name="break_after" class="form-control" value="4" min="1" max="7" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Break Duration (min)</label>
          <input type="number" name="break_minutes" class="form-control" value="30" min="5" max="120" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Break Label</label>
          <input type="text" name="break_label" class="form-control" value="Lunch Break">
        </div>
        <div class="col-md-2">
          <label class="form-label">Days</label>
          <div class="d-flex flex-wrap gap-1">
            <?php foreach (['Mon'=>'Monday','Tue'=>'Tuesday','Wed'=>'Wednesday','Thu'=>'Thursday','Fri'=>'Friday'] as $abbr => $full): ?>
            <div class="form-check form-check-inline m-0">
              <input class="form-check-input" type="checkbox" name="days[]" value="<?= $full ?>" id="qs_<?= $abbr ?>" checked>
              <label class="form-check-label" for="qs_<?= $abbr ?>" style="font-size:.8rem;"><?= $abbr ?></label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="mt-3">
        <button type="submit" class="btn-primary-custom btn-sm">
          <i class="ri-flashlight-line me-1"></i>Generate 8-Period Template
        </button>
        <small class="text-muted ms-3">Clears existing template slots for selected days and creates 8 periods + 1 break.</small>
      </div>
    </form>
  </div>
</div>

<!-- Step 2: Template slots -->
<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="ri-calendar-line me-2" style="color:var(--primary)"></i>Step 2 — Build Template</span>
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addSlotModal">
      <i class="ri-add-line me-1"></i>Add Slot
    </button>
  </div>
  <div class="card-body p-0">
    <?php if (empty($templateSlots)): ?>
    <div class="text-center text-muted py-5">No slots yet. Click <strong>Add Slot</strong> to begin.</div>
    <?php else:
      $allTimes = [];
      foreach ($templateSlots as $s) {
          $key = substr($s['start_time'],0,5).'–'.substr($s['end_time'],0,5);
          $allTimes[$key] = ['start'=>$s['start_time'],'end'=>$s['end_time'],'is_break'=>false];
      }
      ksort($allTimes);
      foreach ($templateSlots as $s) {
          $key = substr($s['start_time'],0,5).'–'.substr($s['end_time'],0,5);
          if ($s['slot_type']==='break') $allTimes[$key]['is_break'] = true;
      }
      $pNum = 1;
      foreach ($allTimes as $key => &$t) {
          if (!$t['is_break']) $t['period'] = $pNum++;
      } unset($t);
      $byDayTime = [];
      foreach ($templateSlots as $s) {
          $key = substr($s['start_time'],0,5).'–'.substr($s['end_time'],0,5);
          $byDayTime[$s['day']][$key][] = $s;
      }
    ?>
    <div class="table-responsive">
      <table class="table table-bordered mb-0 text-center" style="min-width:800px;">
        <thead>
          <tr>
            <th style="background:var(--primary);color:#fff;width:100px;vertical-align:middle;">DAYS</th>
            <?php foreach ($allTimes as $key => $t): ?>
            <?php if ($t['is_break']): ?>
            <th style="background:var(--maroon);color:#fff;width:60px;vertical-align:middle;writing-mode:vertical-rl;padding:12px 6px;font-size:.8rem;letter-spacing:2px;">BREAK</th>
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
            <td style="background:#f0f4ec;font-weight:700;vertical-align:middle;font-size:.88rem;color:var(--primary);"><?= $day ?></td>
            <?php foreach ($allTimes as $key => $t): ?>
            <?php if ($t['is_break']): ?>
            <td style="background:rgba(128,0,0,.06);vertical-align:middle;">
              <span style="writing-mode:vertical-rl;font-size:.7rem;color:var(--maroon);font-weight:600;letter-spacing:1px;">BREAK</span>
            </td>
            <?php else: ?>
            <td style="vertical-align:middle;padding:5px;">
              <?php if (!empty($byDayTime[$day][$key])): ?>
                <?php foreach ($byDayTime[$day][$key] as $slot): ?>
                <div style="position:relative;">
                  <div class="fw-semibold" style="font-size:.78rem;"><?= htmlspecialchars($slot['subject_name'] ?? '—') ?></div>
                  <div style="font-size:.68rem;color:var(--primary);"><?= htmlspecialchars(($slot['first_name']??'').' '.($slot['last_name']??'')) ?></div>
                  <form method="POST" action="<?= APP_URL ?>/timetable/template/assign" class="mt-1 d-flex gap-1 justify-content-center">
                    <?= $this->csrfField() ?>
                    <input type="hidden" name="id"         value="<?= $slot['id'] ?>">
                    <input type="hidden" name="section_id" value="<?= $tplSectionId ?>">
                    <input type="hidden" name="class_id"   value="<?= $tplClassId ?>">
                    <select name="subject_id" class="form-select form-select-sm" style="font-size:.68rem;padding:1px 3px;max-width:90px;" onchange="this.form.submit()">
                      <option value="">Subj</option>
                      <?php foreach ($subjects as $sub): ?>
                        <option value="<?= $sub['id'] ?>" <?= $slot['subject_id']==$sub['id']?'selected':'' ?>><?= htmlspecialchars($sub['name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <select name="teacher_id" class="form-select form-select-sm" style="font-size:.68rem;padding:1px 3px;max-width:80px;" onchange="this.form.submit()">
                      <option value="">Tchr</option>
                      <?php foreach ($teachers as $t2): ?>
                        <option value="<?= $t2['id'] ?>" <?= $slot['teacher_id']==$t2['id']?'selected':'' ?>><?= htmlspecialchars($t2['first_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary" style="padding:1px 5px;font-size:.68rem;">✓</button>
                  </form>
                  <a href="#"
                     onclick="confirmDeleteHref('<?= APP_URL ?>/timetable/template/<?= $slot['id'] ?>/delete', 'Slot'); return false;"
                     style="position:absolute;top:0;right:0;color:var(--red);font-size:.75rem;">
                    <i class="ri-close-line"></i>
                  </a>
                </div>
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

<!-- Step 3: Generate -->
<div class="card">
  <div class="card-header"><i class="ri-magic-line me-2" style="color:var(--primary)"></i>Step 3 — Generate Timetable</div>
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/timetable/generate" class="row g-3 align-items-end">
      <?= $this->csrfField() ?>
      <input type="hidden" name="section_id" value="<?= $tplSectionId ?>">
      <input type="hidden" name="class_id"   value="<?= $tplClassId ?>">
      <div class="col-md-5">
        <p class="mb-1" style="font-size:.875rem;">
          This will apply the template above to
          <strong>
            <?php if ($tplClassId):
              $tc = array_filter($classes, fn($c) => $c['id'] == $tplClassId);
              $tc = reset($tc);
              echo htmlspecialchars($tc['name'] . ' ' . $tc['arm']);
            elseif ($tplSectionId):
              $ts = array_filter($sections, fn($s) => $s['id'] == $tplSectionId);
              $ts = reset($ts);
              echo 'all classes in ' . htmlspecialchars($ts['name']);
            endif; ?>
          </strong>.
        </p>
      </div>
      <div class="col-md-4">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="overwrite" value="1" id="overwriteChk">
          <label class="form-check-label" for="overwriteChk" style="font-size:.875rem;">
            <strong>Overwrite</strong> existing timetable entries for target class(es)
          </label>
        </div>
      </div>
      <div class="col-md-3 text-end">
        <button type="submit" class="btn-primary-custom w-100"
                onclick="confirmWarnForm(this.closest('form'), 'Generate Timetable?', 'This will generate the timetable from the current template.', 'Yes, generate'); return false;">
          <i class="ri-magic-line me-1"></i>Generate Timetable
        </button>
      </div>
    </form>
  </div>
</div>

<?php endif; ?>

<!-- Add Slot Modal -->
<div class="modal fade" id="addSlotModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Add Template Slot</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/timetable/template/save">
        <?= $this->csrfField() ?>
        <input type="hidden" name="section_id" value="<?= $tplSectionId ?>">
        <input type="hidden" name="class_id"   value="<?= $tplClassId ?>">
        <div class="modal-body">

          <div class="mb-3">
            <label class="form-label">Slot Type</label>
            <select name="slot_type" id="slotType" class="form-select" onchange="toggleSlotFields(this.value)">
              <option value="period">Period (Subject)</option>
              <option value="break">Break / Assembly</option>
            </select>
          </div>

          <div id="periodFields">
            <div class="mb-3">
              <label class="form-label">Subject</label>
              <select name="subject_id" class="form-select">
                <option value="">— Select Subject —</option>
                <?php foreach ($subjects as $sub): ?>
                  <option value="<?= $sub['id'] ?>"><?= htmlspecialchars($sub['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Teacher</label>
              <select name="teacher_id" class="form-select">
                <option value="">— Select Teacher —</option>
                <?php foreach ($teachers as $t): ?>
                  <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div id="breakFields" style="display:none;">
            <div class="mb-3">
              <label class="form-label">Label</label>
              <input type="text" name="label" class="form-control" placeholder="e.g. Lunch Break, Assembly">
            </div>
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
          <button type="submit" class="btn-primary-custom">Add Slot</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function toggleSlotFields(type) {
  document.getElementById('periodFields').style.display = type === 'period' ? '' : 'none';
  document.getElementById('breakFields').style.display  = type === 'break'  ? '' : 'none';
}
</script>
