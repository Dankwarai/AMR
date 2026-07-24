<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-line-chart-line me-2" style="color:var(--primary)"></i>GPA &amp; Academic Progress</h4>
    <p><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?> (<?= htmlspecialchars($student['student_id']) ?>) — <?= htmlspecialchars($student['class_name'] ?? '') ?></p>
  </div>
  <a href="<?= APP_URL ?>/results" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i> Results</a>
</div>

<?php if (empty($gpaHistory)): ?>
<div class="card">
  <div class="card-body text-center py-5 text-muted">
    <i class="ri-bar-chart-2-line" style="font-size:3rem;display:block;margin-bottom:12px"></i>
    No GPA data yet. Results must be approved first.
  </div>
</div>
<?php else: ?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm bg-primary text-white">
      <div class="card-body text-center">
        <div class="small opacity-75">Current CGPA</div>
        <div class="h2 mb-0"><?= $cgpa ?></div>
        <small>out of 5.00</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body">
        <div class="small text-muted">Terms Completed</div>
        <div class="h2 mb-0"><?= count($gpaHistory) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body">
        <div class="small text-muted">Highest GPA</div>
        <div class="h2 mb-0 text-success"><?= max(array_column($gpaHistory, 'gpa')) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- GPA History Table -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header bg-white">Term-wise GPA</div>
      <div class="card-body p-0">
        <table class="table table-custom mb-0">
          <thead><tr><th>Session</th><th>Term</th><th>GPA</th><th>Subjects</th></tr></thead>
          <tbody>
            <?php foreach ($gpaHistory as $g): ?>
            <tr>
              <td><?= htmlspecialchars($g['session_name']) ?></td>
              <td><?= htmlspecialchars($g['term_name']) ?></td>
              <td><strong><?= $g['gpa'] ?></strong></td>
              <td><?= (int)$g['total_units'] ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
              <td colspan="2"><strong>CGPA</strong></td>
              <td><strong><?= $cgpa ?></strong></td>
              <td></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- GPA Trend Chart -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header bg-white">GPA Trend</div>
      <div class="card-body">
        <canvas id="gpaChart" style="height:250px"></canvas>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('gpaChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: [<?php foreach ($gpaHistory as $g): ?>'<?= htmlspecialchars($g['session_name'] . ' ' . $g['term_name'], ENT_QUOTES) ?>',<?php endforeach; ?>],
        datasets: [{
            label: 'GPA',
            data: [<?php foreach ($gpaHistory as $g): ?><?= $g['gpa'] ?>,<?php endforeach; ?>],
            backgroundColor: '<?= $settings['color_primary'] ?? '#546B41' ?>',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, max: 5.0, ticks: { stepSize: 0.5 } }
        }
    }
});
</script>
<?php endif; ?>
