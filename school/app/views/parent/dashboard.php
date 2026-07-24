<?php
// $child, $results, $attendance, $fees, $payments, $settings passed from DashboardController
$childName = $child ? htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) : 'Your Child';
$className  = $child ? htmlspecialchars(($child['class_name'] ?? '') . ' ' . ($child['arm'] ?? '')) : '—';
?>

<div class="page-header animate__animated animate__fadeIn">
  <h4>Welcome 👋 — Parent Dashboard</h4>
  <p><?= htmlspecialchars($settings['school_name'] ?? '') ?> &mdash; Monitoring: <strong><?= $childName ?></strong> (<?= $className ?>)</p>
</div>

<?php if (!$child): ?>
<div class="alert alert-warning">No child record linked to your account. Please contact the school admin.</div>
<?php return; endif; ?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
  <?php
  $presentCount = count(array_filter($attendance, fn($a) => $a['status'] === 'present'));
  $totalDays    = count($attendance);
  $attendancePct = $totalDays ? round($presentCount / $totalDays * 100) : 0;
  $totalFees    = array_sum(array_column($fees, 'amount'));
  $totalPaid    = array_sum(array_column($payments, 'amount_paid'));
  $outstanding  = max(0, $totalFees - $totalPaid);
  $currency     = $settings['currency'] ?? 'NGN';
  $cards = [
    ['icon'=>'ri-bar-chart-line',           'color'=>'green',  'label'=>'Attendance Rate',   'value'=> $attendancePct . '%'],
    ['icon'=>'ri-file-list-3-line',         'color'=>'maroon', 'label'=>'Subjects',           'value'=> $subjectCount],
    ['icon'=>'ri-money-dollar-circle-line', 'color'=>'green',  'label'=>'Total Paid',         'value'=> $currency . ' ' . number_format($totalPaid, 2)],
    ['icon'=>'ri-alert-line',               'color'=>'red',    'label'=>'Outstanding Fees',   'value'=> $currency . ' ' . number_format($outstanding, 2)],
  ];
  foreach ($cards as $c): ?>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon <?= $c['color'] ?>"><i class="<?= $c['icon'] ?>"></i></div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= $c['value'] ?></div>
        <div class="stat-label"><?= $c['label'] ?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <!-- Results -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-file-list-3-line me-2" style="color:var(--primary)"></i>Latest Results</span>
        <?php if ($child): ?>
        <a href="<?= APP_URL ?>/results/report-card/<?= $child['student_id'] ?>/<?= $currentTermId ?? '' ?>"
           class="btn btn-sm btn-outline-secondary" target="_blank">
          <i class="ri-printer-line me-1"></i>Report Card
        </a>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Subject</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th></tr></thead>
          <tbody>
            <?php if (empty($results)): ?>
            <tr><td colspan="5" class="text-center text-muted py-3">No results yet for this term.</td></tr>
            <?php else: foreach ($results as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['subject_name']) ?></td>
              <td><?= ($r['ca1'] + $r['ca2'] + $r['assignment'] + $r['midterm']) ?></td>
              <td><?= $r['exam'] ?></td>
              <td><strong><?= $r['total'] ?></strong></td>
              <td><span class="badge" style="background:var(--primary)"><?= htmlspecialchars($r['grade'] ?? '—') ?></span></td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Attendance + Fees -->
  <div class="col-lg-5">
    <!-- Attendance Summary — Monthly Breakdown -->
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-user-follow-line me-2" style="color:var(--primary)"></i>Attendance (This Term)</span>
        <small class="text-muted"><?= $attendancePct ?>% overall</small>
      </div>
      <div class="card-body px-3 py-2">
        <!-- Overall progress bar -->
        <div class="progress mb-3" style="height:8px;border-radius:6px;">
          <div class="progress-bar" role="progressbar"
               style="width:<?= $attendancePct ?>%;background:var(--primary);"
               aria-valuenow="<?= $attendancePct ?>" aria-valuemin="0" aria-valuemax="100">
          </div>
        </div>
        <?php if (empty($attendanceByMonth ?? [])): ?>
          <p class="text-muted small text-center mb-1">No attendance records yet.</p>
        <?php else: ?>
        <div class="accordion accordion-flush" id="parentAttAcc">
          <?php $pidx = 0; foreach (($attendanceByMonth ?? []) as $mLabel => $mRecs):
            $mP = count(array_filter($mRecs, fn($r) => $r['status'] === 'present'));
            $mA = count(array_filter($mRecs, fn($r) => $r['status'] === 'absent'));
            $mL = count(array_filter($mRecs, fn($r) => $r['status'] === 'late'));
            $mT = count($mRecs);
            $mRate = $mT ? round($mP/$mT*100) : 0;
            $isLast = ($pidx === count($attendanceByMonth) - 1);
          ?>
          <div class="accordion-item border-0">
            <h2 class="accordion-header">
              <button class="accordion-button py-2 px-0 <?= $isLast ? '' : 'collapsed' ?> bg-transparent"
                      type="button" data-bs-toggle="collapse"
                      data-bs-target="#patt-<?= $pidx ?>"
                      style="font-size:.85rem;box-shadow:none;">
                <span class="fw-semibold me-auto"><?= htmlspecialchars($mLabel) ?></span>
                <span class="badge rounded-pill ms-2" style="background:var(--primary);font-size:.7rem;"><?= $mRate ?>%</span>
                <span class="badge bg-success rounded-pill ms-1" style="font-size:.7rem;"><?= $mP ?></span>
                <span class="badge bg-danger rounded-pill ms-1" style="font-size:.7rem;"><?= $mA ?></span>
              </button>
            </h2>
            <div id="patt-<?= $pidx ?>" class="accordion-collapse collapse <?= $isLast ? 'show' : '' ?>">
              <div class="accordion-body px-0 pb-2 pt-0">
                <table class="table table-sm mb-0" style="font-size:.8rem;">
                  <thead><tr><th>Date</th><th>Day</th><th>Status</th></tr></thead>
                  <tbody>
                    <?php foreach ($mRecs as $mr):
                      $mbadge = match($mr['status']) {
                        'present' => 'bg-success',
                        'absent'  => 'bg-danger',
                        'late'    => 'bg-warning text-dark',
                        'excused' => 'bg-info text-dark',
                        default   => 'bg-secondary',
                      };
                    ?>
                    <tr>
                      <td><?= date('d M', strtotime($mr['date'])) ?></td>
                      <td class="text-muted"><?= date('D', strtotime($mr['date'])) ?></td>
                      <td><span class="badge <?= $mbadge ?>" style="font-size:.65rem;"><?= ucfirst($mr['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <?php $pidx++; endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>


    <!-- Fee Summary -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="ri-money-dollar-circle-line me-2" style="color:var(--maroon)"></i>Fee Summary</span>
        <a href="<?= APP_URL ?>/payment" class="btn btn-sm btn-primary-custom">Pay Now</a>
      </div>
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Category</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($fees)): ?>
            <tr><td colspan="3" class="text-center text-muted py-3">No fee records.</td></tr>
            <?php else: foreach ($fees as $f):
              $paid = array_sum(array_column(
                array_filter($payments, fn($p) => $p['fee_id'] == $f['id']),
                'amount_paid'
              ));
              $isPaid    = $paid >= $f['amount'];
              $isPartial = !$isPaid && $paid > 0;
              $paidPct   = $f['amount'] > 0 ? round($paid / $f['amount'] * 100) : 0;
            ?>
            <tr>
              <td><?= htmlspecialchars($f['category']) ?></td>
              <td>
                <?= $currency ?> <?= number_format($f['amount'], 2) ?>
                <?php if ($isPartial): ?>
                  <br><small class="text-muted" style="font-size:.7rem;">Bal: <?= $currency ?> <?= number_format($f['amount'] - $paid, 2) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($isPaid): ?>
                  <span class="badge bg-success">✓ Paid</span>
                <?php elseif ($isPartial): ?>
                  <span class="badge" style="background:#f59e0b;">⬤ Partial (<?= $paidPct ?>%)</span>
                <?php else: ?>
                  <span class="badge bg-danger">Owing</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Payment History -->
<?php if (!empty($payments)): ?>
<div class="card mt-4">
  <div class="card-header"><i class="ri-receipt-line me-2" style="color:var(--primary)"></i>Payment History</div>
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Date</th><th>Category</th><th>Amount</th><th>Method</th><th>Receipt</th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
        <tr>
          <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
          <td><?= htmlspecialchars($p['category'] ?? '—') ?></td>
          <td><?= $currency ?> <?= number_format($p['amount_paid'], 2) ?></td>
          <td><span class="badge bg-secondary"><?= ucfirst($p['payment_method'] ?? 'cash') ?></span></td>
          <td>
            <a href="<?= APP_URL ?>/finance/receipt/<?= $p['id'] ?>" target="_blank" class="btn btn-xs btn-outline-secondary">
              <i class="ri-printer-line"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Timetable & Assignments -->
<div class="row g-4 mt-1">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="ri-calendar-schedule-line me-2" style="color:var(--primary)"></i>Child's Timetable</div>
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Day</th><th>Subject</th><th>Time</th></tr></thead>
          <tbody>
            <?php if (empty($timetable ?? [])): ?>
            <tr><td colspan="3" class="text-center text-muted py-3">No timetable available.</td></tr>
            <?php else: foreach ($timetable as $t): ?>
            <tr>
              <td><?= htmlspecialchars($t['day']) ?></td>
              <td><?= htmlspecialchars($t['subject_name']) ?></td>
              <td class="small text-muted"><?= substr($t['start_time'],0,5) ?> – <?= substr($t['end_time'],0,5) ?></td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="ri-file-list-line me-2" style="color:var(--primary)"></i>Assignments</div>
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Subject</th><th>Title</th><th>Due</th></tr></thead>
          <tbody>
            <?php if (empty($assignments ?? [])): ?>
            <tr><td colspan="3" class="text-center text-muted py-3">No assignments.</td></tr>
            <?php else: foreach ($assignments as $a): ?>
            <tr>
              <td><?= htmlspecialchars($a['subject_name']) ?></td>
              <td><?= htmlspecialchars($a['title']) ?></td>
              <td class="small <?= strtotime($a['due_date']) < time() ? 'text-danger' : 'text-muted' ?>">
                <?= date('d M', strtotime($a['due_date'])) ?>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
