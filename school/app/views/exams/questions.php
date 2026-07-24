<?= $this->breadcrumbs(['Home' => '/dashboard', 'CBT Exams' => '/exams', $exam['title'] => null]) ?>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-question-line me-2" style="color:var(--primary)"></i>Questions — <?= htmlspecialchars($exam['title']) ?></h4>
    <p><?= count($questions) ?> questions added</p>
  </div>
  <a href="<?= APP_URL ?>/exams" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<div class="row g-4">
  <!-- Add question form -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Add Question(s)</span>
        <button type="button" class="btn btn-sm btn-outline-secondary py-0" onclick="addQuestionBlock()">+ Add Another</button>
      </div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/exams/<?= $exam['id'] ?>/questions/add" id="questionsForm">
        <?= $this->csrfField() ?>
          <div id="questionsContainer">
            <div class="question-block mb-4 p-3 border rounded bg-light position-relative">
              <div class="mb-3">
                <label class="form-label fw-bold text-primary">Question</label>
                <textarea name="question[]" class="form-control" rows="2" required></textarea>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6">
                  <label class="form-label" style="font-size:.8rem;">Option A</label>
                  <input type="text" name="option_a[]" class="form-control form-control-sm" required>
                </div>
                <div class="col-6">
                  <label class="form-label" style="font-size:.8rem;">Option B</label>
                  <input type="text" name="option_b[]" class="form-control form-control-sm" required>
                </div>
                <div class="col-6">
                  <label class="form-label" style="font-size:.8rem;">Option C</label>
                  <input type="text" name="option_c[]" class="form-control form-control-sm" required>
                </div>
                <div class="col-6">
                  <label class="form-label" style="font-size:.8rem;">Option D</label>
                  <input type="text" name="option_d[]" class="form-control form-control-sm" required>
                </div>
              </div>
              <div class="mb-1">
                <label class="form-label" style="font-size:.8rem;">Correct Answer</label>
                <select name="answer[]" class="form-select form-select-sm" required>
                  <option value="a">A</option><option value="b">B</option>
                  <option value="c">C</option><option value="d">D</option>
                </select>
              </div>
            </div>
          </div>
          <button type="submit" class="btn-primary-custom w-100"><i class="ri-save-line me-1"></i>Save All Questions</button>
        </form>
      </div>
    </div>
  </div>

<script>
function addQuestionBlock() {
    const container = document.getElementById('questionsContainer');
    const firstBlock = container.querySelector('.question-block');
    const newBlock = firstBlock.cloneNode(true);
    
    // Clear the values in the cloned block
    newBlock.querySelector('textarea').value = '';
    const inputs = newBlock.querySelectorAll('input[type="text"]');
    inputs.forEach(input => input.value = '');
    newBlock.querySelector('select').selectedIndex = 0;
    
    // Add a remove button if it doesn't exist
    if (!newBlock.querySelector('.remove-btn')) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm btn-danger remove-btn position-absolute top-0 end-0 m-2';
        btn.innerHTML = '<i class="ri-close-line"></i>';
        btn.onclick = function() { this.closest('.question-block').remove(); };
        newBlock.appendChild(btn);
    }
    
    container.appendChild(newBlock);
}
</script>

  <!-- Questions list -->
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between">
        <span>Questions List (<?= count($questions) ?>)</span>
        <div>
          <a class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="collapse" href="#bankImport" role="button">
            <i class="ri-database-2-line me-1"></i> Import from Bank
          </a>
        </div>
      </div>
      <div class="card-body p-0">
        <?php if (empty($questions)): ?>
          <p class="text-center text-muted py-4">No questions yet.</p>
        <?php else: ?>
        <?php foreach ($questions as $i => $q): ?>
        <div class="p-3 border-bottom">
          <div class="d-flex justify-content-between">
            <strong style="font-size:.875rem;">Q<?= $i+1 ?>. <?= htmlspecialchars($q['question']) ?></strong>
            <a href="#" onclick="confirmDeleteHref('<?= APP_URL ?>/exams/questions/<?= $q['id'] ?>/delete', 'Question <?= $i+1 ?>'); return false;"
               class="btn btn-sm btn-outline-danger ms-2"><i class="ri-delete-bin-line"></i></a>
          </div>
          <div class="mt-2 row g-1" style="font-size:.82rem;">
            <?php foreach (['a','b','c','d'] as $opt): ?>
            <div class="col-6">
              <span class="badge <?= $q['answer'] === $opt ? 'bg-success' : 'bg-light text-dark' ?>">
                <?= strtoupper($opt) ?>. <?= htmlspecialchars($q['option_'.$opt]) ?>
              </span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Question Bank Import -->
    <div class="collapse" id="bankImport">
      <div class="card border-primary">
        <div class="card-header bg-primary text-white">Import from Question Bank</div>
        <div class="card-body">
          <?php if (empty($bankQuestions)): ?>
            <p class="text-muted mb-0">No questions in bank for <?= htmlspecialchars($exam['subject_name']) ?>. 
              <a href="<?= APP_URL ?>/question-bank/create" class="text-primary">Add questions to bank first.</a>
            </p>
          <?php else: ?>
          <form method="POST" action="<?= APP_URL ?>/question-bank/import-to-exam/<?= $exam['id'] ?>">
            <?= $this->csrfField() ?>
            <div class="mb-2">
              <button type="button" class="btn btn-sm btn-link p-0" onclick="document.querySelectorAll('.bank-check').forEach(c=>c.checked=true)">Select All</button>
              <button type="button" class="btn btn-sm btn-link p-0 ms-2" onclick="document.querySelectorAll('.bank-check').forEach(c=>c.checked=false)">Clear</button>
            </div>
            <div style="max-height:300px;overflow-y:auto">
              <?php foreach ($bankQuestions as $bq): ?>
              <div class="form-check mb-1">
                <input class="form-check-input bank-check" type="checkbox" name="question_ids[]" value="<?= $bq['id'] ?>" 
                  <?= in_array($bq['id'], $linkedBankIds) ? 'checked disabled' : '' ?>>
                <label class="form-check-label" style="font-size:.85rem">
                  [<?= ucfirst($bq['difficulty']) ?>] <?= htmlspecialchars($bq['question']) ?>
                  <small class="text-muted">(Ans: <?= strtoupper($bq['answer']) ?>)</small>
                  <?php if (in_array($bq['id'], $linkedBankIds)): ?>
                    <span class="badge bg-success ms-1">Imported</span>
                  <?php endif; ?>
                </label>
              </div>
              <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-outline-primary btn-sm mt-2">
              <i class="ri-import-line me-1"></i> Import Selected
            </button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
