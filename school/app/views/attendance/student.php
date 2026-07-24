<?php
$present  = count(array_filter($records, fn($r) => $r['status'] === 'present'));
$absent   = count(array_filter($records, fn($r) => $r['status'] === 'absent'));
$late     = count(array_filter($records, fn($r) => $r['status'] === 'late'));
$total    = count($records);
$rate     = $total ? round($present / $total * 100) : 0;
?>
<div class="page-header animate__animated animate__fadeIn">
  <h4><i class="ri-checkbox-circle-line me-2" style="color:var(--primary)"></i>My Attendance</h4>
  <p><?= $term ? htmlspecialchars($term['name']) . ' &mdash; ' . date('d M Y', strtotime($term['start_date'])) . ' to ' . date('d M Y', strtotime($term['end_date'])) : 'No active term' ?></p>
</div>

<!-- Term-wide Stat Cards -->
<div class="row g-3 mb-4">
  <?php foreach ([
    ['Present', $present, 'green',  'ri-checkbox-circle-line'],
    ['Absent',  $absent,  'red',    'ri-close-circle-line'],
    ['Late',    $late,    'maroon', 'ri-time-line'],
    ['Rate',    $rate.'%','blue',   'ri-bar-chart-line'],
  ] as [$label, $val, $color, $icon]): ?>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon <?= $color ?>"><i class="<?= $icon ?>"></i></div>
      <div><div class="stat-value"><?= $val ?></div><div class="stat-label"><?= $label ?></div></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php if (empty($byMonth)): ?>
<div class="card border-0">
  <div class="card-body text-center text-muted py-5">
    <i class="ri-calendar-close-line" style="font-size:2.5rem;opacity:.4;"></i>
    <p class="mt-2 mb-0">No attendance records for this term.</p>
  </div>
</div>
<?php else: ?>

<!-- Month-by-Month Accordion -->
<div class="accordion" id="attendanceAccordion">
  <?php $monthIdx = 0; foreach ($byMonth as $monthLabel => $monthRecords):
    $mPresent = count(array_filter($monthRecords, fn($r) => $r['status'] === 'present'));
    $mAbsent  = count(array_filter($monthRecords, fn($r) => $r['status'] === 'absent'));
    $mLate    = count(array_filter($monthRecords, fn($r) => $r['status'] === 'late'));
    $mTotal   = count($monthRecords);
    $mRate    = $mTotal ? round($mPresent / $mTotal * 100) : 0;
    $collapseId = 'month-' . $monthIdx;
    $isFirst  = ($monthIdx === count($byMonth) - 1); // open the latest month
  ?>
  <div class="accordion-item border-0 mb-2" style="border-radius:12px;overflow:hidden;box-shadow:0 1px 6px rgba(0,0,0,.06);">
    <h2 class="accordion-header">
      <button class="accordion-button <?= $isFirst ? '' : 'collapsed' ?>"
              type="button"
              data-bs-toggle="collapse"
              data-bs-target="#<?= $collapseId ?>"
              aria-expanded="<?= $isFirst ? 'true' : 'false' ?>">
        <div class="d-flex align-items-center justify-content-between w-100 me-3 flex-wrap gap-2">
          <span style="font-weight:600;"><?= htmlspecialchars($monthLabel) ?></span>
          <div class="d-flex gap-3 small">
            <span class="text-success"><i class="ri-checkbox-circle-fill me-1"></i><?= $mPresent ?> Present</span>
            <span class="text-danger"><i class="ri-close-circle-fill me-1"></i><?= $mAbsent ?> Absent</span>
            <?php if ($mLate): ?>
            <span class="text-warning"><i class="ri-time-fill me-1"></i><?= $mLate ?> Late</span>
            <?php endif; ?>
            <span class="badge" style="background:var(--primary);border-radius:20px;padding:3px 10px;">
              <?= $mRate ?>%
            </span>
          </div>
        </div>
      </button>
    </h2>
    <div id="<?= $collapseId ?>" class="accordion-collapse collapse <?= $isFirst ? 'show' : '' ?>">
      <div class="accordion-body p-0">
        <!-- Mini progress bar -->
        <div class="progress mx-3 mt-2" style="height:6px;border-radius:4px;">
          <div class="progress-bar"
               style="width:<?= $mRate ?>%;background:var(--primary);border-radius:4px;"
               role="progressbar" aria-valuenow="<?= $mRate ?>" aria-valuemin="0" aria-valuemax="100">
          </div>
        </div>
        <table class="table table-hover mb-0 mt-2">
          <thead><tr><th>Date</th><th>Day</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($monthRecords as $r):
              $badge = match($r['status']) {
                'present' => 'bg-success',
                'absent'  => 'bg-danger',
                'late'    => 'bg-warning text-dark',
                'excused' => 'bg-info text-dark',
                default   => 'bg-secondary',
              };
            ?>
            <tr>
              <td><?= date('d M Y', strtotime($r['date'])) ?></td>
              <td class="text-muted"><?= date('l', strtotime($r['date'])) ?></td>
              <td><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php $monthIdx++; endforeach; ?>
</div>
<?php endif; ?>
