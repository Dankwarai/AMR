<?php $currency = $settings['currency'] ?? '₦'; ?>

<!-- Page Header -->
<div class="page-header mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div class="d-flex align-items-center gap-3">
    <div class="user-avatar" style="width:60px;height:60px;font-size:1.5rem;border-radius:18px;">
      <?= strtoupper(substr($user['name'] ?? $user['first_name'] ?? 'T', 0, 1)) ?>
    </div>
    <div>
      <h4 class="mb-0">Welcome, <?= htmlspecialchars(explode(' ', $user['name'] ?? ($user['first_name'] ?? 'Teacher'))[0]) ?> <i class="ri-hand-wave-line"></i></h4>
      <p class="mb-0 text-muted small">
        Teacher
        <?php
        $sid = \middleware\Auth::sectionId();
        if ($sid):
          $sn = \Database::connect()->prepare("SELECT name FROM sections WHERE id=?");
          $sn->execute([$sid]);
          $label = $sn->fetchColumn();
          if ($label): ?> &bull; <?= htmlspecialchars($label) ?><?php endif;
        endif;
        ?> &bull; <?= htmlspecialchars($settings['school_name'] ?? '') ?>
      </p>
    </div>
  </div>
  <?php if (!empty($termRow)): ?>
  <div class="d-flex align-items-center gap-2 px-3 py-2 bg-white rounded-3 shadow-sm border border-light">
    <div class="text-center border-end pe-3 me-2">
      <div class="small text-muted text-uppercase fw-bold" style="font-size:.65rem;">Session</div>
      <div class="fw-bold" style="color:var(--primary);"><?= htmlspecialchars($termRow['session_name'] ?? '') ?></div>
    </div>
    <div class="text-center">
      <div class="small text-muted text-uppercase fw-bold" style="font-size:.65rem;">Term</div>
      <div class="fw-bold text-success"><?= htmlspecialchars($termRow['name'] ?? '') ?></div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- KPI Cards -->
<div class="row g-4 mb-4 fade-in-section">

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon" style="background:var(--primary-light);color:var(--primary);">
        <i class="ri-building-line"></i>
      </div>
      <div>
        <div class="stat-value"><?= $stats['classes'] ?></div>
        <div class="stat-label">Classes Teaching</div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0">
      <div class="stat-icon" style="background:var(--maroon-light);color:var(--maroon);">
        <i class="ri-book-open-line"></i>
      </div>
      <div>
        <div class="stat-value"><?= $stats['subjects'] ?></div>
        <div class="stat-label">Subjects Assigned</div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0 <?= $stats['ungraded'] > 0 ? 'border-warning border-start border-3' : '' ?>">
      <div class="stat-icon" style="background:rgba(251,191,36,.15);color:#d97706;">
        <i class="ri-file-list-line"></i>
      </div>
      <div>
        <div class="stat-value"><?= $stats['ungraded'] ?></div>
        <div class="stat-label">Ungraded Submissions</div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="stat-card border-0 <?= $stats['pending_scores'] > 0 ? 'border-danger border-start border-3' : '' ?>">
      <div class="stat-icon" style="background:rgba(220,38,38,.12);color:var(--red);">
        <i class="ri-edit-line"></i>
      </div>
      <div>
        <div class="stat-value"><?= $stats['pending_scores'] ?></div>
        <div class="stat-label">Missing Score Entries</div>
      </div>
    </div>
  </div>

</div>

<?php if ($stats['class_master_of']): ?>
<div class="alert alert-info border-0 rounded-3 mb-4 d-flex align-items-center gap-2 shadow-sm" style="background:var(--primary-light);">
  <i class="ri-user-star-line fs-5" style="color:var(--primary);"></i>
  <span>You are <strong>Class Master</strong> of <strong><?= htmlspecialchars($stats['class_master_of']) ?></strong></span>
</div>
<?php endif; ?>

<!-- Main Grid -->
<div class="row g-4">

  <!-- My Classes & Subjects -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="ri-building-line me-2" style="color:var(--primary);"></i>My Classes</h6>
        <a href="<?= APP_URL ?>/classes" class="btn btn-sm btn-outline-secondary px-3">View All</a>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($myClasses)): ?>
          <p class="text-muted small text-center py-3">No classes assigned yet.</p>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($myClasses as $cls): ?>
            <div class="list-group-item px-0 border-0 py-3">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="fw-semibold"><?= htmlspecialchars($cls['class_name']) ?></div>
                  <div class="text-muted small mt-1"><?= htmlspecialchars($cls['subjects']) ?></div>
                </div>
                <div class="text-end">
                  <span class="badge rounded-pill" style="background:var(--primary-light);color:var(--primary);">
                    <?= $cls['subject_count'] ?> subj
                  </span>
                  <div class="text-muted small mt-1"><?= $cls['student_count'] ?> students</div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Result Entry Progress -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="ri-bar-chart-line me-2" style="color:var(--maroon);"></i>Score Entry Progress</h6>
        <a href="<?= APP_URL ?>/results" class="btn btn-sm btn-outline-secondary px-3">Enter Scores</a>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($resultProgress)): ?>
          <p class="text-muted small text-center py-3">No subjects assigned for this term.</p>
        <?php else: ?>
          <?php foreach ($resultProgress as $rp):
            $pct = $rp['total_subjects'] > 0
                ? round($rp['entered_subjects'] / $rp['total_subjects'] * 100)
                : 0;
            $color = $pct >= 100 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
          ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-1">
              <span class="small fw-semibold"><?= htmlspecialchars($rp['class_name']) ?></span>
              <span class="small text-muted"><?= $rp['entered_subjects'] ?>/<?= $rp['total_subjects'] ?> subjects</span>
            </div>
            <div class="progress" style="height:8px;border-radius:4px;">
              <div class="progress-bar bg-<?= $color ?>" style="width:<?= $pct ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Upcoming Deadlines -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="ri-calendar-event-line me-2" style="color:#d97706;"></i>Upcoming Deadlines</h6>
        <a href="<?= APP_URL ?>/assignments" class="btn btn-sm btn-outline-secondary px-3">All Assignments</a>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($upcomingAssignments)): ?>
          <p class="text-muted small text-center py-3">No upcoming assignment deadlines.</p>
        <?php else: ?>
          <?php foreach ($upcomingAssignments as $a):
            $dueDate  = new DateTime($a['due_date']);
            $today    = new DateTime('today');
            $diffDays = (int)$today->diff($dueDate)->days;
            $overdue  = $dueDate < $today;
            $urgency  = !$overdue && $diffDays <= 2 ? 'danger' : (!$overdue && $diffDays <= 5 ? 'warning' : 'muted');
            $submittedPct = $a['expected_count'] > 0
                ? round($a['submission_count'] / $a['expected_count'] * 100) : 0;
          ?>
          <div class="d-flex align-items-start gap-3 mb-3 pb-3 border-bottom">
            <div class="flex-grow-1">
              <div class="fw-semibold small"><?= htmlspecialchars($a['title']) ?></div>
              <div class="text-muted" style="font-size:.75rem;">
                <?= htmlspecialchars($a['class_name']) ?> &bull; <?= htmlspecialchars($a['subject_name']) ?>
              </div>
              <div class="d-flex align-items-center gap-2 mt-1">
                <div class="progress flex-grow-1" style="height:5px;border-radius:3px;">
                  <div class="progress-bar bg-primary" style="width:<?= $submittedPct ?>%"></div>
                </div>
                <span class="text-muted" style="font-size:.72rem;"><?= $a['submission_count'] ?>/<?= $a['expected_count'] ?></span>
              </div>
            </div>
            <div class="text-end" style="min-width:80px;">
              <span class="badge bg-<?= $overdue ? 'danger' : $urgency ?> text-<?= $urgency === 'muted' ? 'muted' : 'white' ?> small">
                <?= $overdue ? 'Overdue' : ($diffDays === 0 ? 'Today' : "In {$diffDays}d") ?>
              </span>
              <div class="text-muted" style="font-size:.72rem;"><?= date('d M', strtotime($a['due_date'])) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent Submissions -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">
          <i class="ri-inbox-archive-line me-2" style="color:var(--primary);"></i>Recent Submissions
          <?php if ($ungradedCount > 0): ?>
            <span class="badge rounded-pill ms-1" style="background:var(--red);font-size:.7rem;"><?= $ungradedCount ?></span>
          <?php endif; ?>
        </h6>
        <a href="<?= APP_URL ?>/assignments" class="btn btn-sm btn-outline-secondary px-3">Grade All</a>
      </div>
      <div class="card-body px-4 py-3">
        <?php if (empty($recentSubmissions)): ?>
          <p class="text-muted small text-center py-3">No submissions yet.</p>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($recentSubmissions as $sub): ?>
            <div class="list-group-item px-0 border-0 d-flex justify-content-between align-items-center py-2">
              <div>
                <div class="small fw-semibold"><?= htmlspecialchars($sub['student_name']) ?></div>
                <div class="text-muted" style="font-size:.72rem;">
                  <?= htmlspecialchars($sub['assignment_title']) ?> &bull; <?= htmlspecialchars($sub['class_name']) ?>
                </div>
              </div>
              <div class="text-end">
                <?php if ($sub['score'] !== null): ?>
                  <span class="badge bg-success-subtle text-success fw-bold"><?= $sub['score'] ?></span>
                <?php else: ?>
                  <span class="badge" style="background:rgba(220,38,38,.1);color:var(--red);">Ungraded</span>
                <?php endif; ?>
                <div class="text-muted" style="font-size:.68rem;"><?= date('d M H:i', strtotime($sub['submitted_at'])) ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
