<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-add-circle-line me-2" style="color:var(--primary)"></i>Add Questions to Bank</h4>
    <p>Add one or more questions to the reusable question bank</p>
  </div>
  <a href="<?= APP_URL ?>/question-bank" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back to Bank</a>
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" id="questionForm">
      <?= $this->csrfField() ?>
      <div class="mb-3">
        <label class="form-label">Subject <span class="text-danger">*</span></label>
        <select name="subject_id" class="form-select" required>
          <option value="">Select Subject</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div id="questionsContainer">
        <div class="question-entry border rounded p-3 mb-3 bg-light">
          <div class="row g-2 mb-2">
            <div class="col-md-6">
              <label class="form-label">Difficulty</label>
              <select name="difficulty[]" class="form-select form-select-sm">
                <option value="easy">Easy</option>
                <option value="medium" selected>Medium</option>
                <option value="hard">Hard</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Topic (optional)</label>
              <input name="topic[]" class="form-control form-control-sm" placeholder="e.g. Algebra, Grammar">
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label">Question <span class="text-danger">*</span></label>
            <textarea name="question[]" class="form-control" rows="2" required></textarea>
          </div>
          <div class="row g-2">
            <div class="col-md-3">
              <label class="form-label">Option A <span class="text-danger">*</span></label>
              <input name="option_a[]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Option B <span class="text-danger">*</span></label>
              <input name="option_b[]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Option C <span class="text-danger">*</span></label>
              <input name="option_c[]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Option D <span class="text-danger">*</span></label>
              <input name="option_d[]" class="form-control form-control-sm" required>
            </div>
          </div>
          <div class="row mt-2">
            <div class="col-md-3">
              <label class="form-label">Correct Answer</label>
              <select name="answer[]" class="form-select form-select-sm">
                <option value="a">A</option>
                <option value="b">B</option>
                <option value="c">C</option>
                <option value="d">D</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2 mb-3">
        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addQuestionEntry()">
          <i class="ri-add-line me-1"></i> Add Another Question
        </button>
      </div>

      <button type="submit" class="btn btn-primary-custom">
        <i class="ri-save-line me-1"></i> Save to Bank
      </button>
    </form>
  </div>
</div>

<script>
function addQuestionEntry() {
  const container = document.getElementById('questionsContainer');
  const first = container.querySelector('.question-entry');
  const clone = first.cloneNode(true);
  clone.querySelectorAll('input, textarea, select').forEach(el => el.value = '');
  container.appendChild(clone);
}
</script>
