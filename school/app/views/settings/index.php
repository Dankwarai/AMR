<?php
$s = $settings; // shorthand
$tab = $_GET['tab'] ?? 'school';
?>
<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4><i class="ri-settings-3-line me-2" style="color:var(--primary)"></i>System Configuration</h4>
    <p>Changes reflect across all dashboards in real-time</p>
  </div>
</div>

<!-- Tab Nav -->
<ul class="nav nav-tabs mb-4 flex-wrap" id="settingsTabs">
  <?php
  $tabs = [
    'school'       => ['ri-building-line',       'School Info'],
    'academic'     => ['ri-graduation-cap-line',  'Academic'],
    'grading'      => ['ri-bar-chart-line',        'Grading Scale'],
    'sessions'     => ['ri-calendar-line',         'Sessions & Terms'],
    'attendance'   => ['ri-user-follow-line',      'Attendance'],
    'timetable'    => ['ri-time-line',             'Timetable'],
    'results'      => ['ri-file-list-3-line',      'Results'],
    'fees'         => ['ri-money-dollar-circle-line','Fees'],
    'notifications'=> ['ri-notification-3-line',  'Notifications'],
    'system'       => ['ri-global-line',           'System'],
    'database'     => ['ri-database-2-line',       'Database'],
  ];
  foreach ($tabs as $key => [$icon, $label]):
  ?>
  <li class="nav-item">
    <a class="nav-link <?= $tab === $key ? 'active' : '' ?>"
       href="?tab=<?= $key ?>">
      <i class="<?= $icon ?> me-1"></i><?= $label ?>
    </a>
  </li>
  <?php endforeach; ?>
</ul>

<?php if (!$gate->allows('settings.edit')): ?>
<div class="alert alert-info d-flex align-items-center gap-2 mb-3" style="border-left:4px solid var(--primary,#546B41);background:#f0f4eb;">
  <i class="ri-eye-line fs-5"></i>
  <span><strong>Read-only view</strong> — You are viewing settings. Only users with system-level permissions can make changes.</span>
</div>
<?php endif; ?>

<form method="POST" action="<?= APP_URL ?>/settings/save" enctype="multipart/form-data">
  <?= $this->csrfField() ?>
  <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">

  <!-- ======================================================
       SCHOOL INFO
  ====================================================== -->
  <?php if ($tab === 'school'): ?>
  <div class="card">
    <div class="card-header">School Information & Branding</div>
    <div class="card-body">
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">School Name</label>
          <input type="text" name="school_name" class="form-control" value="<?= htmlspecialchars($s['school_name'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">School Motto</label>
          <input type="text" name="school_motto" class="form-control" value="<?= htmlspecialchars($s['school_motto'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Email</label>
          <input type="email" name="school_email" class="form-control" value="<?= htmlspecialchars($s['school_email'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Phone</label>
          <input type="text" name="school_phone" class="form-control" value="<?= htmlspecialchars($s['school_phone'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Website</label>
          <input type="url" name="school_website" class="form-control" value="<?= htmlspecialchars($s['school_website'] ?? '') ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Address</label>
          <textarea name="school_address" class="form-control" rows="2"><?= htmlspecialchars($s['school_address'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">School Logo</label>
          <input type="file" name="school_logo" class="form-control" accept="image/*">
          <?php if (!empty($s['school_logo'])): ?>
            <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($s['school_logo']) ?>" alt="School logo preview" class="mt-2" style="height:60px;border-radius:8px;">
          <?php endif; ?>
        </div>
      </div>
      <hr>
      <h6 class="mb-3">Brand Colors</h6>
      <div class="row g-3">
        <?php foreach ([
          'color_primary' => 'Sidebar & Buttons',
          'color_white'   => 'Surfaces & Cards',
          'color_red'     => 'Alerts & Badges',
          'color_maroon'  => 'Accent / Stats',
        ] as $k => $label): ?>
        <div class="col-md-3">
          <label class="form-label"><?= $label ?></label>
          <input type="color" name="<?= $k ?>" class="form-control form-control-color w-100"
                 value="<?= htmlspecialchars($s[$k] ?? match($k) {
                     'color_primary' => '#546B41',
                     'color_white'   => '#ffffff',
                     'color_red'     => '#DC2626',
                     default         => '#800000',
                 }) ?>"
                 oninput="liveColorPreview(this)">
        </div>
        <?php endforeach; ?>
      </div>
      <hr>
      <h6 class="mb-3">Landing Page Colors</h6>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Accent (Buttons & Links)</label>
          <input type="color" name="color_accent" class="form-control form-control-color w-100"
                 value="<?= htmlspecialchars($s['color_accent'] ?? '#3b82f6') ?>"
                 oninput="liveColorPreview(this)">
        </div>
        <div class="col-md-4">
          <label class="form-label">Secondary Accent</label>
          <input type="color" name="color_accent2" class="form-control form-control-color w-100"
                 value="<?= htmlspecialchars($s['color_accent2'] ?? '#06b6d4') ?>"
                 oninput="liveColorPreview(this)">
        </div>
        <div class="col-md-4">
          <label class="form-label">Dark Background</label>
          <input type="color" name="color_navy" class="form-control form-control-color w-100"
                 value="<?= htmlspecialchars($s['color_navy'] ?? '#0d1b2a') ?>"
                 oninput="liveColorPreview(this)">
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       ACADEMIC
  ====================================================== -->
  <?php elseif ($tab === 'academic'): ?>
  <div class="card">
    <div class="card-header">Academic Settings</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Pass Mark (%)</label>
          <input type="number" name="pass_mark" class="form-control" value="<?= $s['pass_mark'] ?? 40 ?>" min="0" max="100">
        </div>
        <div class="col-md-4">
          <label class="form-label">CA Total Marks</label>
          <input type="number" name="ca_total" class="form-control" value="<?= $s['ca_total'] ?? 40 ?>" min="0" max="100">
        </div>
        <div class="col-md-4">
          <label class="form-label">Exam Total Marks</label>
          <input type="number" name="exam_total" class="form-control" value="<?= $s['exam_total'] ?? 60 ?>" min="0" max="100">
        </div>
        <div class="col-md-6">
          <label class="form-label">Auto-Promote Students</label>
          <select name="auto_promote" class="form-select">
            <option value="0" <?= ($s['auto_promote'] ?? '0') === '0' ? 'selected' : '' ?>>No — Manual promotion</option>
            <option value="1" <?= ($s['auto_promote'] ?? '0') === '1' ? 'selected' : '' ?>>Yes — Auto-promote on pass</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Sport Day</label>
          <select name="sport_day" class="form-select">
            <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday'] as $day): ?>
              <option value="<?= $day ?>" <?= ($s['sport_day'] ?? 'Wednesday') === $day ? 'selected' : '' ?>><?= $day ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       GRADING SCALE
  ====================================================== -->
  <?php elseif ($tab === 'grading'): ?>
  <?php
  $db       = \Database::connect();
  $sections = $db->query("SELECT * FROM sections ORDER BY name")->fetchAll();
  $gradeSec = (int)($_GET['grade_section'] ?? ($sections[0]['id'] ?? 1));
  $grades   = $db->prepare("SELECT * FROM grading_scales WHERE section_id=? ORDER BY min_score DESC")->execute([$gradeSec]) ? [] : [];
  $gStmt    = $db->prepare("SELECT * FROM grading_scales WHERE section_id=? ORDER BY min_score DESC");
  $gStmt->execute([$gradeSec]);
  $grades   = $gStmt->fetchAll();
  ?>
  <!-- Section tabs -->
  <ul class="nav nav-pills mb-3">
    <?php foreach ($sections as $sec): ?>
    <li class="nav-item">
      <a class="nav-link <?= $sec['id'] == $gradeSec ? 'active' : '' ?>"
         href="?tab=grading&grade_section=<?= $sec['id'] ?>"
         style="<?= $sec['id'] == $gradeSec ? 'background:var(--primary);' : '' ?>">
        <?= htmlspecialchars($sec['name']) ?>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
  <input type="hidden" name="grade_section_id" value="<?= $gradeSec ?>">
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      Grading Scale — <?= htmlspecialchars($sections[array_search($gradeSec, array_column($sections,'id'))]['name'] ?? '') ?>
      <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addGradeRow()">
        <i class="ri-add-line"></i> Add Grade
      </button>
    </div>
    <div class="card-body p-0">
      <table class="table table-custom mb-0" id="gradeTable">
        <thead><tr><th>Grade</th><th>Min %</th><th>Max %</th><th>Remark</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($grades as $g): ?>
          <tr>
            <td><input type="text"   name="grade_letter[]" class="form-control form-control-sm" value="<?= htmlspecialchars($g['grade']) ?>" required></td>
            <td><input type="number" name="grade_min[]"    class="form-control form-control-sm" value="<?= $g['min_score'] ?>" min="0" max="100" required></td>
            <td><input type="number" name="grade_max[]"    class="form-control form-control-sm" value="<?= $g['max_score'] ?>" min="0" max="100" required></td>
            <td><input type="text"   name="grade_remark[]" class="form-control form-control-sm" value="<?= htmlspecialchars($g['remark'] ?? '') ?>"></td>
            <td><input type="hidden" name="grade_id[]" value="<?= $g['id'] ?>">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ri-delete-bin-line"></i></button></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($grades)): ?>
          <tr id="emptyRow"><td colspan="5" class="text-center text-muted py-3">No grades yet. Click "Add Grade".</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <script>
  function addGradeRow() {
    document.getElementById('emptyRow')?.remove();
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><input type="text"   name="grade_letter[]" class="form-control form-control-sm" required></td>
      <td><input type="number" name="grade_min[]"    class="form-control form-control-sm" min="0" max="100" required></td>
      <td><input type="number" name="grade_max[]"    class="form-control form-control-sm" min="0" max="100" required></td>
      <td><input type="text"   name="grade_remark[]" class="form-control form-control-sm"></td>
      <td><input type="hidden" name="grade_id[]" value="">
          <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ri-delete-bin-line"></i></button></td>`;
    document.querySelector('#gradeTable tbody').appendChild(tr);
  }
  </script>

  <!-- ======================================================
       SESSIONS & TERMS
  ====================================================== -->
  <?php elseif ($tab === 'sessions'): ?>
  <?php
  $db       = \Database::connect();
  $sessions = $db->query("SELECT * FROM academic_sessions ORDER BY id DESC")->fetchAll();
  $terms    = $db->query("SELECT t.*, s.name AS session_name FROM terms t JOIN academic_sessions s ON s.id=t.session_id ORDER BY t.id DESC")->fetchAll();
  ?>
  <div class="row g-4">
    <div class="col-md-5">
      <div class="card">
        <div class="card-header">Academic Sessions</div>
        <div class="card-body">
          <table class="table table-sm mb-3">
            <thead><tr><th>Session</th><th>Active</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($sessions as $sess): ?>
              <tr>
                <td><?= htmlspecialchars($sess['name']) ?></td>
                <td><?= $sess['is_active'] ? '<span class="badge bg-success">Active</span>' : '' ?></td>
                <td>
                  <?php if (!$sess['is_active']): ?>
                  <form method="POST" action="<?= APP_URL ?>/settings/sessions/<?= $sess['id'] ?>/activate" style="display:inline">
                    <?= $this->csrfField() ?>
                    <button type="submit" class="btn btn-xs btn-outline-success">Activate</button>
                  </form>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <hr>
          <h6>Add Session</h6>
          <div class="input-group">
            <input type="text" name="new_session" class="form-control" placeholder="e.g. 2026/2027">
            <button type="submit" class="btn btn-outline-secondary">Add</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-7">
      <div class="card">
        <div class="card-header">Terms</div>
        <div class="card-body">
          <table class="table table-sm mb-3">
            <thead><tr><th>Session</th><th>Term</th><th>Start</th><th>End</th><th>Active</th></tr></thead>
            <tbody>
              <?php foreach ($terms as $t): ?>
              <tr>
                <td><?= htmlspecialchars($t['session_name']) ?></td>
                <td><?= htmlspecialchars($t['name']) ?></td>
                <td><?= $t['start_date'] ?></td>
                <td><?= $t['end_date'] ?></td>
                <td><?= $t['is_active'] ? '<span class="badge bg-success">Active</span>' : '' ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <hr>
          <h6>Add Term</h6>
          <div class="row g-2">
            <div class="col-md-4">
              <select name="term_session_id" class="form-select form-select-sm">
                <?php foreach ($sessions as $sess): ?>
                  <option value="<?= $sess['id'] ?>"><?= htmlspecialchars($sess['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <select name="term_name" class="form-select form-select-sm">
                <option>1st Term</option><option>2nd Term</option><option>3rd Term</option>
              </select>
            </div>
            <div class="col-md-2"><input type="date" name="term_start" class="form-control form-control-sm"></div>
            <div class="col-md-2"><input type="date" name="term_end"   class="form-control form-control-sm"></div>
            <div class="col-md-1"><button type="submit" class="btn btn-sm btn-outline-secondary w-100">Add</button></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       ATTENDANCE
  ====================================================== -->
  <?php elseif ($tab === 'attendance'): ?>
  <div class="card">
    <div class="card-header">Attendance Settings</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Marking Method</label>
          <select name="attendance_method" class="form-select">
            <?php foreach (['manual'=>'Manual','qr'=>'QR Code','rfid'=>'RFID'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($s['attendance_method'] ?? 'manual') === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Window Start</label>
          <input type="time" name="attendance_window_start" class="form-control" value="<?= $s['attendance_window_start'] ?? '07:00' ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Window End</label>
          <input type="time" name="attendance_window_end" class="form-control" value="<?= $s['attendance_window_end'] ?? '09:00' ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Notify Parent on Absence</label>
          <select name="absence_notify_parent" class="form-select">
            <option value="1" <?= ($s['absence_notify_parent'] ?? '1') === '1' ? 'selected' : '' ?>>Yes</option>
            <option value="0" <?= ($s['absence_notify_parent'] ?? '1') === '0' ? 'selected' : '' ?>>No</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       TIMETABLE
  ====================================================== -->
  <?php elseif ($tab === 'timetable'): ?>
  <div class="card">
    <div class="card-header">Timetable Settings</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">School Start</label>
          <input type="time" name="school_start_time" class="form-control" value="<?= $s['school_start_time'] ?? '08:00' ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">School End</label>
          <input type="time" name="school_end_time" class="form-control" value="<?= $s['school_end_time'] ?? '15:00' ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Period Duration (min)</label>
          <input type="number" name="period_duration" class="form-control" value="<?= $s['period_duration'] ?? 40 ?>" min="10" max="120">
        </div>
        <div class="col-md-3">
          <label class="form-label">Break Start</label>
          <input type="time" name="break_start" class="form-control" value="<?= $s['break_start'] ?? '10:20' ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Break End</label>
          <input type="time" name="break_end" class="form-control" value="<?= $s['break_end'] ?? '10:40' ?>">
        </div>
        <div class="col-md-9">
          <label class="form-label">Working Days</label>
          <div class="d-flex gap-3 flex-wrap mt-1">
            <?php
            $wdays = explode(',', $s['working_days'] ?? 'Monday,Tuesday,Wednesday,Thursday,Friday');
            foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $d):
            ?>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="working_days[]" value="<?= $d ?>" id="wd_<?= $d ?>"
                     <?= in_array($d, $wdays) ? 'checked' : '' ?>>
              <label class="form-check-label" for="wd_<?= $d ?>"><?= $d ?></label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       RESULTS
  ====================================================== -->
  <?php elseif ($tab === 'results'): ?>
  <div class="card">
    <div class="card-header">Result Settings</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Result Approval Required</label>
          <select name="result_approval_required" class="form-select">
            <option value="1" <?= ($s['result_approval_required'] ?? '1') === '1' ? 'selected' : '' ?>>Yes — Admin must approve</option>
            <option value="0" <?= ($s['result_approval_required'] ?? '1') === '0' ? 'selected' : '' ?>>No — Auto-publish</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Grading Type</label>
          <select name="grading_type" class="form-select">
            <option value="percentage" <?= ($s['grading_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' ?>>Percentage (A, B, C…)</option>
            <option value="gpa"        <?= ($s['grading_type'] ?? '') === 'gpa' ? 'selected' : '' ?>>GPA (4.0 scale)</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       FEES
  ====================================================== -->
  <?php elseif ($tab === 'fees'): ?>
  <div class="card">
    <div class="card-header">Fee Structure Configuration</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Late Payment Penalty (%)</label>
          <input type="number" name="fee_late_penalty_pct" class="form-control" value="<?= $s['fee_late_penalty_pct'] ?? 5 ?>" min="0" max="100">
        </div>
        <div class="col-md-4">
          <label class="form-label">Fee Due Day (of month)</label>
          <input type="number" name="fee_due_day" class="form-control" value="<?= $s['fee_due_day'] ?? 15 ?>" min="1" max="28">
        </div>
        <div class="col-md-4">
          <label class="form-label">Currency</label>
          <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($s['currency'] ?? 'NGN') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Auto Reminder Frequency (days)</label>
          <input type="number" name="fee_reminder_days" class="form-control" value="<?= $s['fee_reminder_days'] ?? 7 ?>" min="1" max="90">
          <div class="form-text">How often <code>cron/fee_reminders.php</code> re-emails a debtor.</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       NOTIFICATIONS
  ====================================================== -->
  <?php elseif ($tab === 'notifications'): ?>
  <div class="row g-4">
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-header">Email (SMTP)</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">SMTP Host</label>
              <input type="text" name="smtp_host" class="form-control" value="<?= htmlspecialchars($s['smtp_host'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Port</label>
              <input type="number" name="smtp_port" class="form-control" value="<?= $s['smtp_port'] ?? 587 ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Username</label>
              <input type="text" name="smtp_user" class="form-control" value="<?= htmlspecialchars($s['smtp_user'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Password</label>
              <input type="password" name="smtp_pass" class="form-control" placeholder="Leave blank to keep current">
            </div>
            <div class="col-md-6">
              <label class="form-label">From Name</label>
              <input type="text" name="smtp_from_name" class="form-control" value="<?= htmlspecialchars($s['smtp_from_name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Encryption</label>
              <select name="smtp_encryption" class="form-select">
                <option value="tls"  <?= ($s['smtp_encryption'] ?? 'tls') === 'tls'  ? 'selected' : '' ?>>TLS</option>
                <option value="ssl"  <?= ($s['smtp_encryption'] ?? '') === 'ssl'  ? 'selected' : '' ?>>SSL</option>
                <option value="none" <?= ($s['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-header">SMS Gateway</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Gateway Provider</label>
              <select name="sms_gateway" class="form-select">
                <option value=""       <?= empty($s['sms_gateway']) ? 'selected' : '' ?>>Disabled</option>
                <option value="termii" <?= ($s['sms_gateway'] ?? '') === 'termii' ? 'selected' : '' ?>>Termii</option>
                <option value="twilio" <?= ($s['sms_gateway'] ?? '') === 'twilio' ? 'selected' : '' ?>>Twilio</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">API Key</label>
              <input type="password" name="sms_api_key" class="form-control" placeholder="Leave blank to keep current">
            </div>
            <div class="col-12">
              <label class="form-label">Sender ID</label>
              <input type="text" name="sms_sender_id" class="form-control" value="<?= htmlspecialchars($s['sms_sender_id'] ?? '') ?>">
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="card mt-4">
    <div class="card-header">Online Payment (Paystack)</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Public Key</label>
          <input type="text" name="paystack_public_key" class="form-control"
                 value="<?= htmlspecialchars($s['paystack_public_key'] ?? '') ?>"
                 placeholder="pk_live_...">
        </div>
        <div class="col-md-6">
          <label class="form-label">Secret Key</label>
          <input type="password" name="paystack_secret_key" class="form-control"
                 placeholder="Leave blank to keep current">
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================
       SYSTEM PREFERENCES
  ====================================================== -->
  <?php elseif ($tab === 'system'): ?>
  <div class="card">
    <div class="card-header">System Preferences</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Timezone</label>
          <input type="text" name="timezone" class="form-control" value="<?= htmlspecialchars($s['timezone'] ?? 'Africa/Lagos') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Date Format</label>
          <select name="date_format" class="form-select">
            <?php foreach (['d/m/Y'=>'DD/MM/YYYY','m/d/Y'=>'MM/DD/YYYY','Y-m-d'=>'YYYY-MM-DD'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($s['date_format'] ?? 'd/m/Y') === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Language</label>
          <select name="language" class="form-select">
            <option value="en" <?= ($s['language'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
            <option value="fr" <?= ($s['language'] ?? '') === 'fr' ? 'selected' : '' ?>>French</option>
            <option value="ar" <?= ($s['language'] ?? '') === 'ar' ? 'selected' : '' ?>>Arabic</option>
          </select>
        </div>
      </div>
  </div>

  <div class="card mt-4">
    <div class="card-header">Default Landing Page Per Role</div>
    <div class="card-body">
      <p class="text-muted small mb-3">Choose which page each role is sent to right after login, instead of the default Dashboard.</p>
      <?php
        $landingOptions = [
            ''             => 'Dashboard (default)',
            '/students'    => 'Students',
            '/teachers'    => 'Teachers',
            '/finance'     => 'Finance',
            '/timetable'   => 'Timetable',
            '/messages'    => 'Messages',
            '/my-class'    => 'My Class',
            '/payment'     => 'Payments',
            '/exams'       => 'CBT Exams',
            '/results'     => 'Results',
        ];
        $currentLandingPages = json_decode($s['landing_pages'] ?? '', true) ?: [];
      ?>
      <div class="row g-3">
        <?php foreach ($roles as $r): ?>
        <div class="col-md-4">
          <label class="form-label"><?= htmlspecialchars($r['display_name'] ?: $r['name']) ?></label>
          <select name="landing_page[<?= htmlspecialchars($r['name']) ?>]" class="form-select">
            <?php foreach ($landingOptions as $path => $label): ?>
              <option value="<?= $path ?>" <?= ($currentLandingPages[$r['name']] ?? '') === $path ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php elseif ($tab === 'database'): ?>
</form><!-- close outer settings form before database tab -->
<?php /* Database tab forms are standalone — not nested in the settings form */ ?>
  <?php
    $backupDir = ROOT . '/storage/backups';
    $backups = [];
    if (is_dir($backupDir)) {
        $files = scandir($backupDir);
        foreach ($files as $f) {
            if ($f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'sql') {
                $path = $backupDir . '/' . $f;
                $backups[] = [
                    'name' => $f,
                    'size' => round(filesize($path) / 1024 / 1024, 2) . ' MB',
                    'date' => date('Y-m-d H:i:s', filemtime($path))
                ];
            }
        }
        usort($backups, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));
    }
    $totalSize = 0;
    foreach ($backups as $b) { $totalSize += (float) $b['size']; }
  ?>

  <!-- DB Stats Bar -->
  <div class="row g-3 mb-4">
    <div class="col-sm-4">
      <div class="card text-center py-3">
        <div style="font-size:1.6rem;font-weight:700;color:var(--primary)"><?= count($backups) ?></div>
        <div class="text-muted small">Total Backups</div>
      </div>
    </div>
    <div class="col-sm-4">
      <div class="card text-center py-3">
        <div style="font-size:1.6rem;font-weight:700;color:var(--primary)"><?= number_format($totalSize, 2) ?> MB</div>
        <div class="text-muted small">Storage Used</div>
      </div>
    </div>
    <div class="col-sm-4">
      <div class="card text-center py-3">
        <div style="font-size:1.6rem;font-weight:700;color:var(--green, #16a34a)"><?= empty($backups) ? 'Never' : date('d M Y', strtotime($backups[0]['date'])) ?></div>
        <div class="text-muted small">Last Backup</div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Actions Panel -->
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center gap-2">
          <i class="ri-database-2-line"></i> Database Actions
        </div>
        <div class="card-body d-flex flex-column gap-3">

          <!-- Create Backup -->
          <div class="p-3 rounded-3" style="background:var(--bg-light,#f8fafc);border:1px dashed var(--border,#e2e8f0)">
            <div class="fw-semibold mb-1"><i class="ri-shield-check-line text-success me-1"></i>Create Backup</div>
            <div class="text-muted small mb-3">Snapshot the current database to a .sql file.</div>
            <form method="POST" action="<?= APP_URL ?>/settings/database/backup">
              <?= $this->csrfField() ?>
              <button type="submit" class="btn btn-primary-custom w-100">
                <i class="ri-download-cloud-2-line me-2"></i>Create New Backup
              </button>
            </form>
          </div>

          <!-- Upload Backup -->
          <div class="p-3 rounded-3" style="background:var(--bg-light,#f8fafc);border:1px dashed var(--border,#e2e8f0)">
            <div class="fw-semibold mb-1"><i class="ri-upload-cloud-2-line text-primary me-1"></i>Upload Backup</div>
            <div class="text-muted small mb-3">Restore from a .sql file on your computer.</div>
            <form method="POST" action="<?= APP_URL ?>/settings/database/upload" enctype="multipart/form-data">
              <?= $this->csrfField() ?>
              <input type="file" name="backup_file" class="form-control form-control-sm mb-2" accept=".sql" required>
              <button type="submit" class="btn btn-outline-secondary w-100">
                <i class="ri-upload-2-line me-2"></i>Upload & Save
              </button>
            </form>
          </div>

          <!-- Danger Zone -->
          <div class="p-3 rounded-3 mt-auto" style="background:#fff5f5;border:1px solid #fecaca">
            <div class="fw-semibold text-danger mb-1"><i class="ri-error-warning-line me-1"></i>Danger Zone</div>
            <div class="text-muted small mb-3">Restoring a backup will <strong>overwrite</strong> all current data permanently. Resetting will wipe all data — an auto-backup is created first.</div>
            <form id="form-reset" method="POST" action="<?= APP_URL ?>/settings/database/reset">
              <button type="button" class="btn btn-danger w-100"
                      onclick="confirmWarnForm(document.getElementById('form-reset'), 'Reset Entire Database?', 'ALL data will be wiped. An automatic backup will be created first. You will be logged out.', 'Yes, reset everything')">
                <i class="ri-delete-bin-2-line me-2"></i>Reset Database
              </button>
            </form>
          </div>

        </div>
      </div>
    </div>

    <!-- Backups Table -->
    <div class="col-md-8">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span><i class="ri-archive-line me-1"></i>Available Backups</span>
          <span class="badge bg-primary rounded-pill"><?= count($backups) ?></span>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-custom mb-0">
              <thead>
                <tr>
                  <th><i class="ri-file-code-line me-1"></i>File Name</th>
                  <th>Size</th>
                  <th>Created</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($backups)): ?>
                <tr>
                  <td colspan="4" class="text-center py-5">
                    <i class="ri-database-line" style="font-size:2rem;color:#cbd5e1"></i>
                    <div class="text-muted mt-2">No backups yet. Create your first backup above.</div>
                  </td>
                </tr>
                <?php else: foreach ($backups as $i => $b): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <i class="ri-file-code-line text-primary"></i>
                      <div>
                        <code style="font-size:.8rem"><?= htmlspecialchars($b['name']) ?></code>
                        <?php if ($i === 0): ?>
                          <span class="badge bg-success ms-1" style="font-size:.65rem">Latest</span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= $b['size'] ?></span></td>
                  <td>
                    <span class="text-muted small"><?= date('d M Y', strtotime($b['date'])) ?></span><br>
                    <span class="text-muted" style="font-size:.72rem"><?= date('H:i:s', strtotime($b['date'])) ?></span>
                  </td>
                  <td>
                    <div class="d-flex justify-content-end gap-1">
                      <a href="<?= APP_URL ?>/settings/database/download?filename=<?= urlencode($b['name']) ?>"
                         class="btn btn-sm btn-outline-success" data-bs-toggle="tooltip" title="Download">
                        <i class="ri-download-2-line"></i>
                      </a>
                      <form method="POST" action="<?= APP_URL ?>/settings/database/restore"
                            onsubmit="confirmWarnForm(this, 'Restore Database?', 'WARNING: This will overwrite your entire database with this backup. This cannot be undone!', 'Yes, restore'); return false;">
                        <input type="hidden" name="filename" value="<?= htmlspecialchars($b['name']) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-warning" data-bs-toggle="tooltip" title="Restore">
                          <i class="ri-restart-line"></i>
                        </button>
                      </form>
                      <form id="del-bkp-<?= md5($b['name']) ?>" method="POST" action="<?= APP_URL ?>/settings/database/delete" style="display:none;">
                        <input type="hidden" name="filename" value="<?= htmlspecialchars($b['name']) ?>">
                      </form>
                      <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="Delete"
                              onclick="confirmDeleteForm(document.getElementById('del-bkp-<?= md5($b['name']) ?>'), '<?= htmlspecialchars($b['name'], ENT_QUOTES) ?>')">
                        <i class="ri-delete-bin-line"></i>
                      </button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
<form><!-- reopen outer form as a dummy so the closing </form> below is valid HTML -->

  <!-- Save button (shown on all tabs except sessions, database, and for view-only roles) -->
  <?php if (!in_array($tab, ['sessions', 'database']) && $gate->allows('settings.edit')): ?>
  <div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn-primary-custom"><i class="ri-save-line me-2"></i>Save Settings</button>
    <a href="<?= APP_URL ?>/dashboard" class="btn btn-outline-secondary">Cancel</a>
  </div>
  <?php endif; ?>
</form>
