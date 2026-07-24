<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-edit-line me-2" style="color:var(--primary)"></i>Enter Scores</h4>
    <p><?= htmlspecialchars($class['section_name'] . ' — ' . $class['name'] . ' ' . $class['arm']) ?> &bull; <?= htmlspecialchars($term['name']) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= APP_URL ?>/results/csv-template/<?= $classId ?>/<?= $termId ?>" class="btn btn-outline-secondary btn-sm">
      <i class="ri-download-line me-1"></i>Download Template
    </a>
    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
      <i class="ri-upload-line me-1"></i>Upload CSV
    </button>
    <a href="<?= APP_URL ?>/results?class_id=<?= $classId ?>&term_id=<?= $termId ?>" class="btn btn-outline-secondary btn-sm">
      <i class="ri-arrow-left-line me-1"></i>Back
    </a>
  </div>
</div>

<!-- CSV Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title"><i class="ri-upload-line me-2"></i>Upload Score CSV</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/results/upload-csv" enctype="multipart/form-data">
        <?= $this->csrfField() ?>
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <input type="hidden" name="term_id"  value="<?= $termId ?>">
        <div class="modal-body">
          <p style="font-size:.875rem;" class="text-muted">Download the template first, fill in the scores, then upload here. Existing scores will be overwritten (approved results are protected).</p>
          <input type="file" name="csv" class="form-control" accept=".csv" required>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Upload & Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <form method="POST" action="<?= APP_URL ?>/results/save">
      <?= $this->csrfField() ?>
      <input type="hidden" name="class_id" value="<?= $classId ?>">
      <input type="hidden" name="term_id"  value="<?= $termId ?>">
      <div class="table-responsive" style="max-height:72vh;overflow:auto;">
        <table class="table table-custom mb-0" style="font-size:.82rem;">
          <thead>
            <tr>
              <th style="min-width:160px;position:sticky;left:0;z-index:3;background:var(--primary);">Student</th>
              <?php foreach ($subjects as $sub): ?>
                <th colspan="5" class="text-center" style="min-width:280px;">
                  <?= htmlspecialchars($sub['name']) ?>
                  <div style="font-weight:400;font-size:.7rem;color:rgba(255,255,255,.7);">CA1·CA2·Asgn·Mid·Exam</div>
                </th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $st): ?>
            <tr>
              <td style="position:sticky;left:0;z-index:2;background:#fff;box-shadow:2px 0 4px rgba(0,0,0,.06);">
                <div style="font-weight:600;"><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?></div>
              </td>
              <?php foreach ($subjects as $sub):
                $e = $existing[$st['id']][$sub['id']] ?? [];
              ?>
              <td><input type="number" name="scores[<?= $st['id'] ?>][<?= $sub['id'] ?>][ca1]"
                         class="form-control form-control-sm" style="width:52px;" min="0" max="10"
                         value="<?= $e['ca1'] ?? 0 ?>"></td>
              <td><input type="number" name="scores[<?= $st['id'] ?>][<?= $sub['id'] ?>][ca2]"
                         class="form-control form-control-sm" style="width:52px;" min="0" max="10"
                         value="<?= $e['ca2'] ?? 0 ?>"></td>
              <td><input type="number" name="scores[<?= $st['id'] ?>][<?= $sub['id'] ?>][assignment]"
                         class="form-control form-control-sm" style="width:52px;" min="0" max="10"
                         value="<?= $e['assignment'] ?? 0 ?>"></td>
              <td><input type="number" name="scores[<?= $st['id'] ?>][<?= $sub['id'] ?>][midterm]"
                         class="form-control form-control-sm" style="width:52px;" min="0" max="10"
                         value="<?= $e['midterm'] ?? 0 ?>"></td>
              <td><input type="number" name="scores[<?= $st['id'] ?>][<?= $sub['id'] ?>][exam]"
                         class="form-control form-control-sm" style="width:60px;" min="0" max="60"
                         value="<?= $e['exam'] ?? 0 ?>"></td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="p-3 border-top d-flex gap-2 flex-wrap align-items-center">
        <button type="submit" class="btn-primary-custom">
          <i class="ri-save-line me-1"></i>Save All Scores
        </button>
        <span id="autosaveStatus" class="text-muted" style="font-size:.8rem;"></span>
        <a href="<?= APP_URL ?>/results/push-to-admin?class_id=<?= $classId ?>&term_id=<?= $termId ?>"
           class="btn btn-outline-warning"
           onclick="confirmWarnHref('<?= APP_URL ?>/results/push-to-admin?class_id=<?= $classId ?>&term_id=<?= $termId ?>', 'Push to Admin?', 'These results will be submitted to admin for approval.', 'Yes, push'); return false;">
          <i class="ri-send-plane-line me-1"></i>Push to Admin
        </a>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  const SAVE_URL  = '<?= APP_URL ?>/results/save-one';
  const CSRF      = '<?= $this->csrfToken() ?>';
  const CLASS_ID  = '<?= $classId ?>';
  const TERM_ID   = '<?= $termId ?>';
  const status    = document.getElementById('autosaveStatus');
  let saveTimer   = null;

  function rowInputs(studentId, subjectId) {
    return document.querySelectorAll(
      `input[name^="scores[${studentId}][${subjectId}]"]`
    );
  }

  function autosave(input) {
    // Parse scores[studentId][subjectId][component]
    const m = input.name.match(/scores\[(\d+)\]\[(\d+)\]\[(\w+)\]/);
    if (!m) return;
    const [, studentId, subjectId] = m;

    clearTimeout(saveTimer);
    saveTimer = setTimeout(function () {
      const inputs = rowInputs(studentId, subjectId);
      const body   = new URLSearchParams({
        csrf_token: CSRF,
        class_id:   CLASS_ID,
        term_id:    TERM_ID,
        student_id: studentId,
        subject_id: subjectId,
      });
      inputs.forEach(function (inp) {
        const cm = inp.name.match(/\[(\w+)\]$/);
        if (cm) body.set(cm[1], inp.value);
      });

      status.textContent = 'Saving…';
      fetch(SAVE_URL, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: body,
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.ok) {
            status.textContent = '✓ Saved' + (d.grade ? ' (' + d.grade + ')' : '');
            setTimeout(function () { status.textContent = ''; }, 3000);
          } else {
            status.textContent = '✗ Error saving';
          }
        })
        .catch(function () { status.textContent = '✗ Network error'; });
    }, 600);
  }

  document.querySelectorAll('input[name^="scores["]').forEach(function (inp) {
    inp.addEventListener('blur', function () { autosave(inp); });
  });
})();
</script>
