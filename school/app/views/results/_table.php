<!-- Filter -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/results" class="row g-2 align-items-end" id="resultsFilterForm">
      <div class="col-md-4">
        <label class="form-label">Class</label>
        <select name="class_id" class="form-select" required>
          <option value="">— Select Class —</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['section_name'] . ' — ' . $c['name'] . ' ' . $c['arm']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Term</label>
        <select name="term_id" class="form-select" required>
          <option value="">— Select Term —</option>
          <?php foreach ($terms as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $termId == $t['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($t['session_name'] . ' — ' . $t['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn-primary-custom flex-fill"><i class="ri-search-line me-1"></i>Load</button>
        <?php if ($classId && $termId): ?>
          <a href="<?= APP_URL ?>/results/enter/<?= $classId ?>/<?= $termId ?>" class="btn btn-outline-primary">
            <i class="ri-edit-line me-1"></i>Enter Scores
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php if ($classId && $termId): ?>
<!-- Class Analytics -->
<?php if ($classAvgGpa !== 'N/A'): ?>
<div class="row g-2 mb-3">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm bg-primary text-white">
      <div class="card-body py-2 text-center">
        <div class="small opacity-75">Class Avg GPA</div>
        <div class="h4 mb-0"><?= $classAvgGpa ?> / 5.00</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-2">
        <div class="small text-muted">Highest GPA</div>
        <div class="h4 mb-0 text-success"><?= $maxGpa ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-2">
        <div class="small text-muted">Lowest GPA</div>
        <div class="h4 mb-0 text-danger"><?= $minGpa ?></div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
<!-- Approve button -->
<div class="d-flex justify-content-end mb-3">
  <form method="POST" action="<?= APP_URL ?>/results/approve" onsubmit="confirmWarnForm(this, 'Approve Results?', 'All results will be approved and locked. This cannot be undone.', 'Yes, approve & lock'); return false;">
        <?= $this->csrfField() ?>
    <input type="hidden" name="class_id" value="<?= $classId ?>">
    <input type="hidden" name="term_id"  value="<?= $termId ?>">
    <button type="submit" class="btn btn-outline-success"><i class="ri-lock-line me-1"></i>Approve & Lock</button>
  </form>
</div>

<?php if (empty($grouped)): ?>
  <div class="card"><div class="card-body text-center text-muted py-4">No results entered yet. Click "Enter Scores".</div></div>
<?php else: ?>
  <?php foreach ($grouped as $sid => $data): ?>
  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>
        <strong><?= htmlspecialchars($data['info']['name']) ?></strong>
        <code class="ms-2"><?= htmlspecialchars($data['info']['student_id']) ?></code>
      </span>
      <div class="d-flex gap-2 align-items-center">
        <?php if ($data['info']['position']): ?>
          <span class="badge" style="background:var(--maroon);">Position: <?= $data['info']['position'] ?></span>
        <?php endif; ?>
        <?php if (isset($gpas[$sid])): ?>
          <span class="badge bg-info text-dark">GPA: <?= $gpas[$sid] ?></span>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/results/report-card/<?= $sid ?>/<?= $termId ?>"
           class="btn btn-sm btn-outline-secondary" target="_blank">
          <i class="ri-file-pdf-line me-1"></i>Report Card
        </a>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive"><table class="table table-custom mb-0">
        <thead><tr><th>Subject</th><th>CA1</th><th>CA2</th><th>Asgn</th><th>Mid</th><th>Exam</th><th>Total</th><th>Grade</th><th>Remark</th></tr></thead>
        <tbody>
          <?php
          $grandTotal = 0; $count = 0;
          foreach ($data['subjects'] as $r):
            $grandTotal += $r['total']; $count++;
          ?>
          <tr>
            <td><?= htmlspecialchars($r['subject_name']) ?></td>
            <td><?= $r['ca1'] ?></td><td><?= $r['ca2'] ?></td>
            <td><?= $r['assignment'] ?></td><td><?= $r['midterm'] ?></td><td><?= $r['exam'] ?></td>
            <td><strong><?= $r['total'] ?></strong></td>
            <td><span class="badge" style="background:var(--primary);"><?= htmlspecialchars($r['grade'] ?? '—') ?></span></td>
            <td style="font-size:.82rem;"><?= htmlspecialchars($r['remark'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
          <tr style="background:#f9f9f9;font-weight:600;">
            <td colspan="6">Average</td>
            <td><?= $count ? round($grandTotal / $count) : 0 ?></td>
            <td colspan="2"></td>
          </tr>
        </tbody>
      </table></div>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>
