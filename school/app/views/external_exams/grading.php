<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-settings-line me-2" style="color:var(--primary)"></i>Grading Scale: <?= htmlspecialchars($type['name']) ?></h4>
    <p>Configure grade boundaries and points for <?= htmlspecialchars($type['name']) ?> pattern</p>
  </div>
  <a href="<?= APP_URL ?>/external-exams" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i> Back</a>
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/external-exams/<?= $type['id'] ?>/grading/store">
      <?= $this->csrfField() ?>
      <div class="table-responsive">
        <table class="table table-bordered" id="scaleTable">
          <thead>
            <tr><th>Grade</th><th>Min Score</th><th>Max Score</th><th>Remark</th><th>Grade Point</th><th style="width:40px"></th></tr>
          </thead>
          <tbody>
            <?php if (empty($scale)): ?>
            <tr>
              <td><input name="grade[]" class="form-control form-control-sm" required></td>
              <td><input type="number" name="min_score[]" class="form-control form-control-sm" required></td>
              <td><input type="number" name="max_score[]" class="form-control form-control-sm" required></td>
              <td><input name="remark[]" class="form-control form-control-sm"></td>
              <td><input type="number" step="0.1" name="grade_point[]" class="form-control form-control-sm"></td>
              <td></td>
            </tr>
            <?php else: ?>
            <?php foreach ($scale as $s): ?>
            <tr>
              <td><input name="grade[]" class="form-control form-control-sm" value="<?= htmlspecialchars($s['grade']) ?>" required></td>
              <td><input type="number" name="min_score[]" class="form-control form-control-sm" value="<?= $s['min_score'] ?>" required></td>
              <td><input type="number" name="max_score[]" class="form-control form-control-sm" value="<?= $s['max_score'] ?>" required></td>
              <td><input name="remark[]" class="form-control form-control-sm" value="<?= htmlspecialchars($s['remark'] ?? '') ?>"></td>
              <td><input type="number" step="0.1" name="grade_point[]" class="form-control form-control-sm" value="<?= htmlspecialchars($s['grade_point'] ?? '') ?>"></td>
              <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ri-delete-bin-line"></i></button></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <button type="button" class="btn btn-outline-primary btn-sm mb-3" onclick="addRow()"><i class="ri-add-line me-1"></i> Add Row</button>
      <br>
      <button type="submit" class="btn btn-primary-custom"><i class="ri-save-line me-1"></i> Save Scale</button>
    </form>
  </div>
</div>

<script>
function addRow() {
  const tbody = document.querySelector('#scaleTable tbody');
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td><input name="grade[]" class="form-control form-control-sm" required></td>
    <td><input type="number" name="min_score[]" class="form-control form-control-sm" required></td>
    <td><input type="number" name="max_score[]" class="form-control form-control-sm" required></td>
    <td><input name="remark[]" class="form-control form-control-sm"></td>
    <td><input type="number" step="0.1" name="grade_point[]" class="form-control form-control-sm"></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ri-delete-bin-line"></i></button>
  `;
  tbody.appendChild(tr);
}
</script>
