<?php
$currency  = $settings['currency'] ?? 'NGN';
$className = trim(($student['class_name'] ?? '') . ' ' . ($student['arm'] ?? ''));
$feeOwed   = max(0, ($stats['fee_total'] - $stats['fee_paid']));
$feeRate   = $stats['fee_total'] > 0 ? min(100, round($stats['fee_paid'] / $stats['fee_total'] * 100)) : 0;
$attColor  = $stats['att_rate'] === null ? '#94a3b8' : ($stats['att_rate'] >= 80 ? '#16a34a' : ($stats['att_rate'] >= 60 ? '#d97706' : ($settings['color_red'] ?? '#dc2626')));
$scoreColor = $stats['avg_score'] === null ? '#94a3b8' : ($stats['avg_score'] >= 70 ? '#16a34a' : ($stats['avg_score'] >= 50 ? '#d97706' : ($settings['color_red'] ?? '#dc2626')));
?>

<!-- Greeting -->
<div class="page-header mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div class="d-flex align-items-center gap-3">
    <div class="user-avatar" style="width:60px;height:60px;font-size:1.5rem;border-radius:18px;">
      <?= strtoupper(substr($user['name'] ?? ($user['first_name'] ?? 'S'), 0, 1)) ?>
    </div>
    <div>
      <h4 class="mb-0">Welcome, <?= htmlspecialchars(explode(' ', $user['name'] ?? ($user['first_name'] ?? 'Student'))[0]) ?></h4>
      <p class="mb-0 text-muted small">
        <?= htmlspecialchars($className ?: 'No class assigned') ?> &bull;
        <?= htmlspecialchars($student['section_name'] ?? '') ?>
        <?php if (!empty($student['student_id'])): ?>
          &bull; <span class="font-monospace"><?= htmlspecialchars($student['student_id']) ?></span>
        <?php endif; ?>
      </p>
    </div>
  </div>
  <?php if (!empty($student['session_name']) && !empty($student['term_name'])): ?>
  <div class="px-3 py-2 bg-white rounded-3 shadow-sm border text-center">
    <div class="small text-muted fw-bold text-uppercase" style="font-size:.65rem;">Active Term</div>
    <div class="fw-bold" style="color:var(--primary);">
      <?= htmlspecialchars($student['session_name']) ?> &mdash; <?= htmlspecialchars($student['term_name']) ?> Term
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card border-0" style="border-left:4px solid var(--primary) !important;">
      <div class="stat-icon green"><i class="ri-book-open-line"></i></div>
      <div>
        <div class="stat-value"><?= $stats['subjects'] ?></div>
        <div class="stat-label">My Subjects</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card border-0" style="border-left:4px solid <?= $attColor ?> !important;">
      <div class="stat-icon" style="background:<?= $attColor ?>22;"><i class="ri-checkbox-circle-line" style="color:<?= $attColor ?>"></i></div>
      <div>
        <div class="stat-value" style="color:<?= $attColor ?>;"><?= $stats['att_rate'] !== null ? $stats['att_rate'].'%' : '—' ?></div>
        <div class="stat-label">Attendance Rate</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card border-0" style="border-left:4px solid <?= $scoreColor ?> !important;">
      <div class="stat-icon" style="background:<?= $scoreColor ?>22;"><i class="ri-bar-chart-line" style="color:<?= $scoreColor ?>"></i></div>
      <div>
        <div class="stat-value" style="color:<?= $scoreColor ?>;"><?= $stats['avg_score'] !== null ? $stats['avg_score'].'%' : '—' ?></div>
        <div class="stat-label">Avg Score</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <?php $hasExams = $stats['active_exams'] > 0; ?>
    <a href="<?= APP_URL ?>/exams" class="text-decoration-none">
      <div class="stat-card border-0" style="border-left:4px solid <?= $hasExams ? 'var(--red)' : '#94a3b8' ?> !important;">
        <div class="stat-icon" style="background:<?= $hasExams ? 'rgba(220,38,38,.12)' : 'rgba(148,163,184,.12)' ?>;">
          <i class="ri-computer-line" style="color:<?= $hasExams ? 'var(--red)' : '#94a3b8' ?>"></i>
        </div>
        <div>
          <div class="stat-value" style="color:<?= $hasExams ? 'var(--red)' : '#94a3b8' ?>;"><?= $stats['active_exams'] ?></div>
          <div class="stat-label">Live <?= $hasExams ? '<span class="badge bg-danger ms-1" style="font-size:.6rem;animation:pulse 1s infinite">LIVE</span>' : '' ?> Exams</div>
        </div>
      </div>
    </a>
  </div>
</div>

<!-- Main grid -->
<div class="row g-4">

  <!-- Results table -->
  <div class="col-lg-8">
    <div class="card border-0 h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-bar-chart-2-line me-2" style="color:var(--primary)"></i>My Results This Term</span>
        <a href="<?= APP_URL ?>/results" class="btn btn-sm btn-light border-0 fw-bold text-primary">Full Report →</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($recentResults)): ?>
        <div class="text-center py-5 text-muted">
          <i class="ri-bar-chart-line" style="font-size:2rem;opacity:.3"></i>
          <div class="mt-2 small">No approved results yet this term.</div>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" style="font-size:.875rem;">
            <thead class="small text-muted">
              <tr>
                <th class="ps-4">Subject</th>
                <th class="text-center">Score</th>
                <th class="text-center">Grade</th>
                <th class="pe-4">Remark</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentResults as $r):
                $sc = (int)$r['total'];
                $barColor = $sc >= 70 ? '#16a34a' : ($sc >= 50 ? '#d97706' : ($settings['color_red'] ?? '#dc2626'));
              ?>
              <tr>
                <td class="ps-4 fw-semibold"><?= htmlspecialchars($r['subject_name']) ?></td>
                <td class="text-center">
                  <div class="d-flex align-items-center justify-content-center gap-2">
                    <div style="width:60px;background:#f1f5f9;border-radius:99px;height:6px;overflow:hidden;">
                      <div style="width:<?= $sc ?>%;background:<?= $barColor ?>;height:100%;border-radius:99px;"></div>
                    </div>
                    <span class="fw-bold" style="color:<?= $barColor ?>;min-width:32px;"><?= $sc ?></span>
                  </div>
                </td>
                <td class="text-center">
                  <span class="badge" style="background:<?= $barColor ?>22;color:<?= $barColor ?>;font-size:.8rem;font-weight:700;">
                    <?= htmlspecialchars($r['grade'] ?? '—') ?>
                  </span>
                </td>
                <td class="pe-4 text-muted small"><?= htmlspecialchars($r['remark'] ?? '') ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Right column -->
  <div class="col-lg-4 d-flex flex-column gap-4">

    <!-- Attendance breakdown -->
    <div class="card border-0">
      <div class="card-header"><i class="ri-checkbox-circle-line me-2" style="color:var(--primary)"></i>Attendance This Term</div>
      <div class="card-body">
        <?php $attTotal = $attPresent + $attAbsent + $attLate; ?>
        <div class="d-flex justify-content-around text-center mb-3">
          <div>
            <div class="fw-bold fs-5 text-success"><?= $attPresent ?></div>
            <div class="text-muted" style="font-size:.72rem;">Present</div>
          </div>
          <div>
            <div class="fw-bold fs-5 text-danger"><?= $attAbsent ?></div>
            <div class="text-muted" style="font-size:.72rem;">Absent</div>
          </div>
          <div>
            <div class="fw-bold fs-5 text-warning"><?= $attLate ?></div>
            <div class="text-muted" style="font-size:.72rem;">Late</div>
          </div>
        </div>
        <?php if ($attTotal > 0): ?>
        <div style="background:#f1f5f9;border-radius:99px;height:10px;overflow:hidden;">
          <div style="display:flex;height:100%;">
            <div style="width:<?= round($attPresent/$attTotal*100) ?>%;background:#16a34a;"></div>
            <div style="width:<?= round($attLate/$attTotal*100) ?>%;background:#d97706;"></div>
            <div style="width:<?= round($attAbsent/$attTotal*100) ?>%;background:#dc2626;"></div>
          </div>
        </div>
        <div class="text-center mt-2 fw-bold" style="color:<?= $attColor ?>;font-size:.9rem;">
          <?= $attRate !== null ? $attRate.'% attendance rate' : 'No records yet' ?>
        </div>
        <?php else: ?>
        <div class="text-center text-muted small">No attendance records yet.</div>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/attendance" class="btn btn-sm w-100 mt-3 btn-outline-secondary">View Full Record</a>
      </div>
    </div>

    <!-- Fee balance -->
    <div class="card border-0" style="border-left:4px solid <?= $feeOwed > 0 ? 'var(--red)' : '#16a34a' ?> !important;">
      <div class="card-header">
        <i class="ri-money-dollar-circle-line me-2" style="color:<?= $feeOwed > 0 ? 'var(--red)' : '#16a34a' ?>"></i>Fee Balance
      </div>
      <div class="card-body">
        <?php if ($stats['fee_total'] > 0): ?>
        <div class="d-flex justify-content-between mb-2 small text-muted">
          <span>Paid</span><span class="fw-bold text-success"><?= $currency ?> <?= number_format($stats['fee_paid']) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-3 small text-muted">
          <span>Outstanding</span><span class="fw-bold <?= $feeOwed > 0 ? 'text-danger' : 'text-success' ?>"><?= $currency ?> <?= number_format($feeOwed) ?></span>
        </div>
        <div style="background:#f1f5f9;border-radius:99px;height:8px;margin-bottom:8px;overflow:hidden;">
          <div style="width:<?= $feeRate ?>%;background:<?= $feeOwed > 0 ? 'var(--maroon)' : '#16a34a' ?>;height:100%;border-radius:99px;transition:width .6s;"></div>
        </div>
        <div class="text-center small fw-semibold" style="color:<?= $feeOwed > 0 ? 'var(--red)' : '#16a34a' ?>;">
          <?= $feeOwed > 0 ? $feeRate.'% paid — balance outstanding' : 'Fully paid ✓' ?>
        </div>
        <?php else: ?>
        <div class="text-center text-muted small py-2">No fee structure set for this term.</div>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/payment" class="btn btn-sm w-100 mt-3 btn-outline-secondary">Pay Fees</a>
      </div>
    </div>

  </div>

  <!-- Active exams -->
  <?php if (!empty($activeExams)): ?>
  <div class="col-12">
    <div class="card border-0" style="border-left:4px solid var(--red) !important;">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-alarm-warning-line me-2 text-danger"></i>Live Exams — Take Now</span>
        <span class="badge bg-danger" style="animation:pulse 1.2s infinite;font-size:.75rem;"><?= count($activeExams) ?> Active</span>
      </div>
      <div class="card-body d-flex flex-wrap gap-3">
        <?php foreach ($activeExams as $ex): ?>
        <a href="<?= APP_URL ?>/exams/<?= $ex['id'] ?>/take" class="text-decoration-none">
          <div class="d-flex align-items-center gap-3 p-3 rounded-3 border" style="min-width:220px;background:#fff5f5;">
            <div style="width:44px;height:44px;border-radius:12px;background:rgba(220,38,38,.1);display:flex;align-items:center;justify-content:center;">
              <i class="ri-computer-line text-danger" style="font-size:1.3rem;"></i>
            </div>
            <div>
              <div class="fw-bold text-dark" style="font-size:.9rem;"><?= htmlspecialchars($ex['title']) ?></div>
              <div class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($ex['subject_name']) ?> &bull; <?= $ex['duration'] ?> min</div>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Upcoming assignments -->
  <div class="col-lg-6">
    <div class="card border-0 h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-file-list-line me-2" style="color:var(--primary)"></i>Pending Assignments</span>
        <span class="badge" style="background:var(--primary-light);color:var(--primary);"><?= $stats['ass_pending'] ?> pending</span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($upcomingAssignments)): ?>
        <div class="text-center py-5 text-muted">
          <i class="ri-check-double-line" style="font-size:2rem;color:#16a34a;opacity:.5"></i>
          <div class="mt-2 small">All assignments submitted!</div>
        </div>
        <?php else: ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($upcomingAssignments as $a):
            $overdue = $a['due_date'] && $a['due_date'] < date('Y-m-d');
            $dueLabel = $a['due_date'] ? date('d M', strtotime($a['due_date'])) : 'No deadline';
          ?>
          <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
            <div>
              <div class="fw-semibold" style="font-size:.875rem;"><?= htmlspecialchars($a['title']) ?></div>
              <div class="text-muted small"><?= htmlspecialchars($a['subject_name']) ?></div>
            </div>
            <div class="text-end">
              <span class="badge <?= $overdue ? 'bg-danger' : 'bg-warning text-dark' ?>" style="font-size:.7rem;">
                <?= $overdue ? 'Overdue' : $dueLabel ?>
              </span>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <div class="px-4 py-3">
          <a href="<?= APP_URL ?>/assignments" class="btn btn-sm btn-outline-secondary w-100">View All Assignments</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Today's schedule -->
  <div class="col-lg-6">
    <div class="card border-0 h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-calendar-schedule-line me-2" style="color:var(--primary)"></i>Today's Schedule</span>
        <a href="<?= APP_URL ?>/timetable" class="btn btn-sm btn-light border-0 fw-bold text-primary">Full Timetable</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <tbody id="todaySchedule">
              <tr><td class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent notifications -->
  <div class="col-12">
    <div class="card border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-notification-3-line me-2" style="color:var(--primary)"></i>Recent Notifications</span>
        <a href="<?= APP_URL ?>/notifications" class="btn btn-sm btn-light border-0 fw-bold text-primary">View All</a>
      </div>
      <div class="card-body" id="notifList">
        <div class="skeleton mb-3" style="height:52px;width:100%;opacity:0.4;border-radius:8px;"></div>
        <div class="skeleton mb-3" style="height:52px;width:100%;opacity:0.25;border-radius:8px;"></div>
        <div class="skeleton"      style="height:52px;width:100%;opacity:0.12;border-radius:8px;"></div>
      </div>
    </div>
  </div>

</div>
