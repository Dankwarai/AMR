<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-bar-chart-line me-2" style="color:var(--primary)"></i>Attendance Report</h4>
    <p>Summary report by class and date range</p>
  </div>
  <a href="<?= APP_URL ?>/attendance" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/attendance/report" class="row g-2 align-items-end">
      <div class="col-md-4">
        <select name="class_id" class="form-select">
          <option value="">— Select Class —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['section_name'].' — '.$c['name'].' '.$c['arm']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><input type="date" name="from" class="form-control" value="<?= $from ?>"></div>
      <div class="col-md-3"><input type="date" name="to"   class="form-control" value="<?= $to ?>"></div>
      <div class="col-md-2"><button type="submit" class="btn-primary-custom w-100">Generate</button></div>
    </form>
  </div>
</div>

<?php if (!empty($report)): ?>
<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Student</th><th>ID</th><th>Present</th><th>Absent</th><th>Late</th><th>Days</th><th>%</th></tr></thead>
      <tbody>
        <?php foreach ($report as $r): ?>
        <?php $pct = $r['total_days'] ? round(($r['present'] / $r['total_days']) * 100) : 0; ?>
        <tr>
          <td><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
          <td><code><?= htmlspecialchars($r['student_id']) ?></code></td>
          <td><span class="badge bg-success"><?= $r['present'] ?></span></td>
          <td><span class="badge bg-danger"><?= $r['absent'] ?></span></td>
          <td><span class="badge bg-warning text-dark"><?= $r['late'] ?></span></td>
          <td><?= $r['total_days'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div style="flex:1;height:6px;background:#f0f0f0;border-radius:3px;">
                <div style="width:<?= $pct ?>%;height:100%;background:<?= $pct >= 75 ? 'var(--primary)' : 'var(--red)' ?>;border-radius:3px;"></div>
              </div>
              <span style="font-size:.82rem;font-weight:600;"><?= $pct ?>%</span>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
