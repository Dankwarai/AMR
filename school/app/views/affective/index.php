<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-heart-pulse-line me-2" style="color:var(--primary)"></i>Affective & Psychomotor Assessment</h4>
    <p>Rate students on non-academic traits (punctuality, neatness, sports, etc.)</p>
  </div>
  <?php if (Auth::hasAnyRole('super_admin','principal')): ?>
  <a href="<?= APP_URL ?>/affective/traits" class="btn btn-outline-secondary">
    <i class="ri-settings-line me-1"></i> Manage Traits
  </a>
  <?php endif; ?>
</div>

<div class="card mb-3">
  <div class="card-body py-2 px-3">
    <form method="GET" class="row g-2 align-items-center">
      <div class="col-auto">
        <select name="class_id" class="form-select form-select-sm" required onchange="this.form.submit()">
          <option value="">Select Class</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name'].' '.$c['arm']) ?> (<?= htmlspecialchars($c['section_name']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <select name="term_id" class="form-select form-select-sm" required onchange="this.form.submit()">
          <option value="">Select Term</option>
          <?php foreach ($terms as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $termId == $t['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($t['session_name'].' - '.$t['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if ($classId && $termId && !empty($students)): ?>
<form method="POST" action="<?= APP_URL ?>/affective/save">
  <?= $this->csrfField() ?>
  <input type="hidden" name="class_id" value="<?= $classId ?>">
  <input type="hidden" name="term_id" value="<?= $termId ?>">

  <div class="table-responsive">
    <table class="table table-custom table-bordered">
      <thead>
        <tr>
          <th rowspan="2" class="align-middle" style="min-width:180px">Student</th>
          <th colspan="<?= count($traits) ?>" class="text-center">Traits</th>
        </tr>
        <tr>
          <?php foreach ($traits as $t): ?>
            <th class="text-center" style="min-width:100px;font-size:.8rem">
              <?= htmlspecialchars($t['name']) ?>
              <div><small class="badge bg-<?= $t['category']==='affective'?'info':'secondary' ?>"><?= $t['category'] ?></small></div>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($students as $stu): ?>
        <tr>
          <td><strong><?= htmlspecialchars($stu['first_name'].' '.$stu['last_name']) ?></strong></td>
          <?php foreach ($traits as $t):
            $existing = $scores[$stu['id']][$t['id']] ?? null;
            $val = $existing['score'] ?? 'B';
          ?>
          <td class="text-center">
            <select name="scores[<?= $stu['id'] ?>][<?= $t['id'] ?>][score]" class="form-select form-select-sm d-inline-block" style="width:auto">
              <?php foreach (['A','B','C','D','E'] as $opt): ?>
                <option value="<?= $opt ?>" <?= $val === $opt ? 'selected' : '' ?>><?= $opt ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <button type="submit" class="btn btn-primary-custom">
    <i class="ri-save-line me-1"></i> Save Scores
  </button>
</form>
<?php elseif ($classId && $termId): ?>
  <div class="alert alert-info">No students found in this class.</div>
<?php endif; ?>
