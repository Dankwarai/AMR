<?php
  $isEdit = isset($exam);
  $title  = $isEdit ? 'Edit Exam' : 'Create Exam';
  $action = $isEdit ? APP_URL . "/exams/{$exam['id']}/update" : APP_URL . '/exams/store';
?>
<?= $this->breadcrumbs(['Home' => '/dashboard', 'CBT Exams' => '/exams', $title => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div><h4><i class="ri-add-line me-2" style="color:var(--primary)"></i><?= $title ?></h4></div>
  <a href="<?= APP_URL ?>/exams" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>
<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= $action ?>" enctype="multipart/form-data">
        <?= $this->csrfField() ?>
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Exam Title <span class="text-danger">*</span></label>
          <input type="text" name="title" class="form-control" placeholder="e.g. 2026 Mid-Term Mathematics" value="<?= $isEdit ? htmlspecialchars($exam['title']) : '' ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Class</label>
          <select name="class_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($classes as $c): ?>
              <option value="<?= $c['id'] ?>" <?= ($isEdit && $exam['class_id'] == $c['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['section_name'].' — '.$c['name'].' '.$c['arm']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Subject</label>
          <select name="subject_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($subjects as $s): ?>
              <option value="<?= $s['id'] ?>" <?= ($isEdit && $exam['subject_id'] == $s['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Term</label>
          <select name="term_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($terms as $t): ?>
              <option value="<?= $t['id'] ?>" <?= ($isEdit && $exam['term_id'] == $t['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['session_name'].' — '.$t['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Exam Type</label>
          <select name="exam_type" class="form-select" id="examTypeSelect" required onchange="toggleExamTypeFields(this.value)" <?= $isEdit ? 'disabled' : '' ?>>
            <option value="cbt" <?= ($isEdit && $exam['exam_type'] === 'cbt') ? 'selected' : '' ?>>CBT (Online MCQ)</option>
            <option value="pen_paper" <?= ($isEdit && $exam['exam_type'] === 'pen_paper') ? 'selected' : '' ?>>Pen & Paper (Manual Grading)</option>
          </select>
          <?php if($isEdit): ?>
            <input type="hidden" name="exam_type" value="<?= $exam['exam_type'] ?>">
            <small class="text-muted">Type cannot be changed after creation</small>
          <?php endif; ?>
        </div>
        <?php if (!empty($externalTypes)): ?>
        <div class="col-md-6">
          <label class="form-label">External Exam Pattern (optional)</label>
          <select name="external_type_id" class="form-select">
            <option value="">None (Internal)</option>
            <?php foreach ($externalTypes as $et): ?>
              <option value="<?= $et['id'] ?>" <?= ($isEdit && ($exam['external_type_id']??0) == $et['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($et['name']) ?> — <?= htmlspecialchars($et['description'] ?? '') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">Scores will be mapped to external grade (e.g. WAEC A1-F9)</small>
        </div>
        <?php endif; ?>
        <div class="col-md-6" id="maxScoreField" style="display:none;">
          <label class="form-label">Max Score</label>
          <input type="number" name="max_score" class="form-control" value="<?= $isEdit ? $exam['max_score'] : '100' ?>" min="1">
          <small class="text-muted">Total marks obtainable for this paper</small>
        </div>
        <div class="col-md-6" id="paperUploadField" style="display:none;">
          <label class="form-label">Upload Question Paper (PDF/Image)</label>
          <input type="file" name="question_paper" class="form-control" accept=".pdf,image/*">
          <?php if($isEdit && !empty($exam['question_paper_path'])): ?>
            <small class="text-success"><i class="ri-checkbox-circle-line"></i> Paper already uploaded. Uploading a new one will replace it.</small>
          <?php else: ?>
            <small class="text-muted">Optional: For teachers/admin reference</small>
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label">Duration (minutes)</label>
          <input type="number" name="duration" class="form-control" value="<?= $isEdit ? $exam['duration'] : '60' ?>" min="5" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Start Date/Time (optional)</label>
          <input type="datetime-local" name="start_at" class="form-control" value="<?= ($isEdit && $exam['start_at']) ? date('Y-m-d\TH:i', strtotime($exam['start_at'])) : '' ?>">
        </div>
      </div>
      <div class="mt-4">
        <button type="submit" class="btn-primary-custom" id="submitBtn">
          <i class="ri-save-line me-1"></i>
          <span id="btnText"><?= $isEdit ? 'Update Exam' : 'Create Exam' ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleExamTypeFields(type) {
    const maxScoreField = document.getElementById('maxScoreField');
    const paperUploadField = document.getElementById('paperUploadField');
    const btnText = document.getElementById('btnText');
    const isEdit = <?= $isEdit ? 'true' : 'false' ?>;

    if (type === 'pen_paper') {
        maxScoreField.style.display = 'block';
        paperUploadField.style.display = 'block';
        if(!isEdit) btnText.innerText = 'Create Pen & Paper Exam';
    } else {
        maxScoreField.style.display = 'none';
        paperUploadField.style.display = 'none';
        if(!isEdit) btnText.innerText = 'Create & Add Questions';
    }
}

// Run once on load to set initial state
document.addEventListener('DOMContentLoaded', () => {
    toggleExamTypeFields(document.getElementById('examTypeSelect').value);
});
</script>
