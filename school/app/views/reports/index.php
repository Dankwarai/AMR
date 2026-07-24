<div class="page-header">
  <h4><i class="ri-pie-chart-2-line me-2" style="color:var(--primary)"></i>Reports & Analytics</h4>
  <p>School-wide performance overview</p>
</div>

<!-- Summary stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card"><div class="stat-icon green"><i class="ri-group-line"></i></div>
      <div><div class="stat-value" data-count="<?= $stats['students'] ?>"><?= $stats['students'] ?></div><div class="stat-label">Students</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card"><div class="stat-icon maroon"><i class="ri-user-star-line"></i></div>
      <div><div class="stat-value" data-count="<?= $stats['teachers'] ?>"><?= $stats['teachers'] ?></div><div class="stat-label">Teachers</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card"><div class="stat-icon blue"><i class="ri-building-line"></i></div>
      <div><div class="stat-value" data-count="<?= $stats['classes'] ?>"><?= $stats['classes'] ?></div><div class="stat-label">Classes</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card"><div class="stat-icon green"><i class="ri-money-dollar-circle-line"></i></div>
      <div>
        <div class="stat-value" data-count="<?= (int)$stats['collected'] ?>" data-prefix="<?= $settings['currency'] ?? 'NGN' ?> ">
          <?= ($settings['currency'] ?? 'NGN') . ' ' . number_format((float)$stats['collected'], 0) ?>
        </div>
        <div class="stat-label">Fees Collected</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <!-- Students by section -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><i class="ri-pie-chart-line me-2" style="color:var(--primary)"></i>Students by Section</div>
      <div class="card-body"><canvas id="sectionChart" height="200"></canvas></div>
    </div>
  </div>

  <!-- Attendance rate -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><i class="ri-checkbox-circle-line me-2" style="color:var(--primary)"></i>Attendance (Last 30 Days)</div>
      <div class="card-body"><canvas id="attChart" height="200"></canvas></div>
    </div>
  </div>

  <!-- Monthly fee collection -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><i class="ri-bar-chart-2-line me-2" style="color:var(--maroon)"></i>Monthly Fee Collection</div>
      <div class="card-body"><canvas id="feeChart" height="200"></canvas></div>
    </div>
  </div>
</div>

<!-- Top students -->
<div class="card">
  <div class="card-header"><i class="ri-trophy-line me-2" style="color:var(--primary)"></i>Top 5 Students by Average Score</div>
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>#</th><th>Student</th><th>Class</th><th>Avg Score</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($topStudents)): ?>
        <tr><td colspan="5" class="text-center py-4 text-muted">No results data yet.</td></tr>
        <?php else: ?>
        <?php foreach ($topStudents as $i => $s): ?>
        <tr>
          <td><?= ['🥇','🥈','🥉'][$i] ?? ($i+1) ?></td>
          <td>
            <strong><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></strong>
            <code class="ms-1" style="font-size:.75rem;"><?= htmlspecialchars($s['student_id']) ?></code>
          </td>
          <td><?= htmlspecialchars($s['class_name']) ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div style="flex:1;height:8px;background:#f0f0f0;border-radius:4px;">
                <div style="width:<?= $s['avg_score'] ?>%;height:100%;background:var(--primary);border-radius:4px;"></div>
              </div>
              <strong><?= $s['avg_score'] ?>%</strong>
            </div>
          </td>
          <td>
            <a href="<?= APP_URL ?>/students/<?= $s['student_id'] ?>/profile" class="btn btn-sm btn-outline-secondary">
              <i class="ri-eye-line"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const primary = '<?= $settings['color_primary'] ?? '#546B41' ?>';
const maroon  = '<?= $settings['color_maroon']  ?? '#800000' ?>';
const red     = '<?= $settings['color_red']     ?? '#DC2626' ?>';

// Students by section
new Chart(document.getElementById('sectionChart'), {
  type: 'doughnut',
  data: {
    labels: [<?= implode(',', array_map(fn($r) => json_encode(htmlspecialchars((string)$r['section'], ENT_QUOTES, 'UTF-8')), $bySection)) ?>],
    datasets: [{ data: [<?= implode(',', array_column($bySection, 'total')) ?>],
      backgroundColor: [primary, maroon, red, '#3b82f6'], borderWidth: 0 }]
  },
  options: { responsive: true, cutout: '65%', animation: { animateRotate: true, duration: 1200 } }
});

// Attendance
<?php
$attMap = array_column($attRate, 'total', 'status');
$present = $attMap['present'] ?? 0;
$absent  = $attMap['absent']  ?? 0;
$late    = $attMap['late']    ?? 0;
?>
new Chart(document.getElementById('attChart'), {
  type: 'doughnut',
  data: {
    labels: ['Present','Absent','Late'],
    datasets: [{ data: [<?= $present ?>, <?= $absent ?>, <?= $late ?>],
      backgroundColor: [primary, red, '#f59e0b'], borderWidth: 0 }]
  },
  options: { responsive: true, cutout: '65%', animation: { duration: 1200 } }
});

// Monthly fees
new Chart(document.getElementById('feeChart'), {
  type: 'bar',
  data: {
    labels: [<?= implode(',', array_map(fn($r) => json_encode(htmlspecialchars((string)$r['month'], ENT_QUOTES, 'UTF-8')), $monthlyFees)) ?>],
    datasets: [{ label: 'Collected', data: [<?= implode(',', array_column($monthlyFees, 'total')) ?>],
      backgroundColor: primary, borderRadius: 6 }]
  },
  options: { responsive: true, plugins: { legend: { display: false } }, animation: { duration: 1000 } }
});
</script>
