<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-alert-line me-2" style="color:var(--primary)"></i>Report Incident</h4>
    <p><?= htmlspecialchars($exam['title']) ?> — <?= htmlspecialchars($exam['subject_name']) ?></p>
  </div>
  <a href="<?= APP_URL ?>/malpractices" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i> All Incidents</a>
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/malpractices/store">
      <?= $this->csrfField() ?>
      <input type="hidden" name="exam_id" value="<?= $exam['id'] ?>">

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Student <span class="text-danger">*</span></label>
          <select name="student_id" class="form-select" required>
            <option value="">Select Student</option>
            <?php foreach ($students as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['last_name'].' '.$s['first_name']) ?> (<?= $s['student_id'] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Incident Type <span class="text-danger">*</span></label>
          <select name="incident_type" class="form-select" required>
            <option value="cheating">Cheating</option>
            <option value="tab_switch">Tab Switch (CBT)</option>
            <option value="copy_paste">Copy/Paste</option>
            <option value="unauthorized_device">Unauthorized Device</option>
            <option value="unauthorized_person">Unauthorized Person</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="4" placeholder="Describe the incident..."></textarea>
        </div>
      </div>

      <button type="submit" class="btn btn-primary-custom mt-3">
        <i class="ri-send-plane-line me-1"></i> Report Incident
      </button>
    </form>
  </div>
</div>
