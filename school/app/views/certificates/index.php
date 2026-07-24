<div class="page-header">
  <h4><i class="ri-award-line me-2" style="color:var(--primary)"></i>Bulk Certificate Generator</h4>
  <p>Generate graduation or completion certificates for a class or section</p>
</div>

<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card">
      <div class="card-header"><i class="ri-settings-3-line me-2" style="color:var(--primary)"></i>Certificate Options</div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/certificates/generate" target="_blank">
        <?= $this->csrfField() ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Academic Session <span class="text-danger">*</span></label>
            <select name="session_id" class="form-select" required>
              <option value="">— Select Session —</option>
              <?php foreach ($sessions as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $s['is_active'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Certificate Type</label>
            <select name="cert_type" class="form-select">
              <option value="Graduation">Graduation Certificate</option>
              <option value="Completion">Completion Certificate</option>
              <option value="Merit">Merit Award</option>
              <option value="Excellence">Excellence Award</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Section (optional)</label>
            <select name="section_id" id="certSection" class="form-select" onchange="filterCertClasses(this.value)">
              <option value="">— All Sections —</option>
              <?php foreach ($sections as $sec): ?>
                <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Class (optional — leave blank for whole section)</label>
            <select name="class_id" id="certClass" class="form-select">
              <option value="">— All Classes in Section —</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" data-section="<?= $c['section_id'] ?>">
                  <?= htmlspecialchars($c['section_name'] . ' — ' . $c['name'] . ' ' . $c['arm']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn-primary-custom w-100">
            <i class="ri-printer-line me-1"></i>Generate & Preview Certificates
          </button>
          <small class="text-muted d-block mt-2 text-center">Opens in a new tab — use browser Print (Ctrl+P) to print or save as PDF.</small>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function filterCertClasses(sectionId) {
  document.querySelectorAll('#certClass option[data-section]').forEach(o => {
    o.style.display = (!sectionId || o.dataset.section === sectionId) ? '' : 'none';
  });
  document.getElementById('certClass').value = '';
}
</script>
