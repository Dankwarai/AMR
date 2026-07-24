<?= $this->breadcrumbs(['Home' => '/dashboard', 'Assignments' => '/assignments', 'New Assignment' => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div><h4><i class="ri-add-line me-2" style="color:var(--primary)"></i>New Assignment</h4></div>
  <a href="<?= APP_URL ?>/assignments" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>
<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/assignments/store" enctype="multipart/form-data">
        <?= $this->csrfField() ?>
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Title <span class="text-danger">*</span></label>
          <input type="text" name="title" class="form-control" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Class</label>
          <select name="class_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($classes as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['section_name'].' — '.$c['name'].' '.$c['arm']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Subject</label>
          <select name="subject_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($subjects as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Term</label>
          <select name="term_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($terms as $t): ?>
              <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['session_name'].' — '.$t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Due Date</label>
          <input type="date" name="due_date" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Max Score</label>
          <input type="number" name="max_score" class="form-control" value="10" min="1" max="100">
        </div>
        <div class="col-12">
          <label class="form-label">Description / Instructions</label>
          <textarea name="description" class="form-control" rows="4"></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Attachment (PDF, DOC, video)</label>
          <input type="file" name="file" class="form-control">
        </div>
      </div>
      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn-primary-custom"><i class="ri-save-line me-1"></i>Create Assignment</button>
        <a href="<?= APP_URL ?>/assignments" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
