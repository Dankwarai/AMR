<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-bar-chart-box-line me-2" style="color:var(--primary)"></i>Exam Analytics & Results</h4>
    <p class="text-muted"><?= htmlspecialchars($exam['title']) ?> (<?= htmlspecialchars($exam['subject_name']) ?>)</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/exams/<?= $exam['id'] ?>/push-to-term" class="btn btn-primary-custom" onclick="return confirm('This will copy these scores to the term results sheet. Existing scores for this subject will be overwritten. Continue?')">
      <i class="ri-upload-cloud-2-line me-1"></i> Push to Master Results
    </a>
    <a href="<?= APP_URL ?>/exams" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
  </div>
</div>

<!-- Stats Cards -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm bg-primary text-white">
      <div class="card-body">
        <div class="small opacity-75">Class Average</div>
        <div class="h3 mb-0"><?= $stats['avg'] ?> / <?= $stats['max_possible'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <div class="small text-muted">Pass Rate (>=40%)</div>
        <div class="h3 mb-0 text-success"><?= $stats['pass_rate'] ?>%</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body">
        <div class="small text-muted">Highest Score</div>
        <div class="h3 mb-0 text-primary"><?= $stats['max'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body">
        <div class="small text-muted">Lowest Score</div>
        <div class="h3 mb-0 text-danger"><?= $stats['min'] ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Leaderboard -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header bg-white py-3">Performance Roster</div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-custom mb-0">
            <thead>
              <tr>
                <th>Student</th>
                <th>Score</th>
                <?php if ($externalType): ?>
                <th><?= htmlspecialchars($externalType['name']) ?> Grade</th>
                <?php endif; ?>
                <th>Percent</th>
                <th>Remarks</th>
              </tr>
            </thead>
            <tbody>
              <?php if(empty($leaderboard)): ?>
                <tr><td colspan="<?= $externalType ? 5 : 4 ?>" class="text-center py-4 text-muted">No results found for this exam.</td></tr>
              <?php else: ?>
              <?php foreach ($leaderboard as $r): 
                $perc = ($r['score'] / $stats['max_possible']) * 100;
                $statusClass = $perc >= 40 ? 'text-success' : 'text-danger';
              ?>
              <tr>
                <td>
                  <div class="fw-bold"><?= htmlspecialchars($r['last_name'] . ' ' . $r['first_name']) ?></div>
                  <small class="text-muted"><?= $r['student_id'] ?></small>
                </td>
                <td class="h5 mb-0 <?= $statusClass ?>"><?= $r['score'] ?></td>
                <?php if ($externalType): ?>
                <td><span class="badge bg-dark"><?= htmlspecialchars($r['external_grade'] ?? 'N/A') ?></span></td>
                <?php endif; ?>
                <td>
                  <div class="progress" style="height: 6px; width: 100px;">
                    <div class="progress-bar <?= $perc >= 40 ? 'bg-success' : 'bg-danger' ?>" style="width: <?= $perc ?>%"></div>
                  </div>
                  <small><?= round($perc, 1) ?>%</small>
                </td>
                <td>
                   <span class="badge <?= $perc >= 40 ? 'bg-success-light text-success' : 'bg-danger-light text-danger' ?>">
                     <?= $perc >= 75 ? 'Excellent' : ($perc >= 40 ? 'Passed' : 'At Risk') ?>
                   </span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  
  <div class="col-lg-4">
    <div class="card mb-4">
      <div class="card-header bg-white">Score Distribution</div>
      <div class="card-body">
        <canvas id="distributionChart" style="height: 200px;"></canvas>
      </div>
    </div>
    
    <div class="card border-warning">
      <div class="card-header bg-warning text-dark border-0">Data Insights</div>
      <div class="card-body small">
        <?php if ($stats['pass_rate'] < 50): ?>
          <p class="text-danger mb-0"><i class="ri-error-warning-line me-1"></i> <strong>Critical:</strong> More than half the class failed to meet the 40% benchmark.</p>
        <?php else: ?>
          <p class="text-success mb-0"><i class="ri-checkbox-circle-line me-1"></i> Class performance is healthy.</p>
        <?php endif; ?>
        <hr class="my-2">
        <p class="text-muted mb-0">Total Submissions: <?= $stats['total'] ?></p>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('distributionChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['0-20%', '21-40%', '41-60%', '61-80%', '81-100%'],
        datasets: [{
            label: 'Students',
            data: [
                <?= count(array_filter($leaderboard, fn($r) => ($r['score']/$stats['max_possible']*100) <= 20)) ?>,
                <?= count(array_filter($leaderboard, fn($r) => ($r['score']/$stats['max_possible']*100) > 20 && ($r['score']/$stats['max_possible']*100) <= 40)) ?>,
                <?= count(array_filter($leaderboard, fn($r) => ($r['score']/$stats['max_possible']*100) > 40 && ($r['score']/$stats['max_possible']*100) <= 60)) ?>,
                <?= count(array_filter($leaderboard, fn($r) => ($r['score']/$stats['max_possible']*100) > 60 && ($r['score']/$stats['max_possible']*100) <= 80)) ?>,
                <?= count(array_filter($leaderboard, fn($r) => ($r['score']/$stats['max_possible']*100) > 80)) ?>,
            ],
            backgroundColor: '<?= $settings['color_primary'] ?? '#546B41' ?>',
            borderRadius: 5
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>

<style>
  .bg-success-light { background: #dcfce7; color: #166534; }
  .bg-danger-light { background: #fee2e2; color: #991b1b; }
</style>
