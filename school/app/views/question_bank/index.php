<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-database-2-line me-2" style="color:var(--primary)"></i>Question Bank</h4>
    <p>Reusable questions — create once, use across multiple exams</p>
  </div>
  <a href="<?= APP_URL ?>/question-bank/create" class="btn-primary-custom">
    <i class="ri-add-line me-1"></i> Add Questions
  </a>
</div>

<div class="card mb-3">
  <div class="card-body py-2 px-3">
    <form method="GET" class="row g-2 align-items-center">
      <div class="col-auto">
        <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="0">Select Subject</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $selectedSubject == $s['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['section_name']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <select name="difficulty" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">All Difficulties</option>
          <?php foreach (['easy','medium','hard'] as $d): ?>
            <option value="<?= $d ?>" <?= $selectedDifficulty === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($selectedSubject): ?>
      <div class="col-auto">
        <a href="<?= APP_URL ?>/question-bank" class="btn btn-sm btn-link text-decoration-none text-danger">Clear</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>#</th><th>Question</th><th>Difficulty</th><th>Topic</th><th>Answer</th><th style="width:60px"></th></tr></thead>
      <tbody>
        <?php if (empty($questions)): ?>
        <tr><td colspan="6" class="text-center py-4 text-muted">
          <?= $selectedSubject ? 'No questions in bank for this subject.' : 'Select a subject to view questions.' ?>
        </td></tr>
        <?php else: ?>
        <?php foreach ($questions as $i => $q): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td>
            <div class="fw-bold"><?= htmlspecialchars($q['question']) ?></div>
            <div style="font-size:.8rem;color:#666">
              A: <?= htmlspecialchars($q['option_a']) ?> |
              B: <?= htmlspecialchars($q['option_b']) ?> |
              C: <?= htmlspecialchars($q['option_c']) ?> |
              D: <?= htmlspecialchars($q['option_d']) ?>
            </div>
          </td>
          <td><span class="badge bg-<?= $q['difficulty']==='hard'?'danger':($q['difficulty']==='medium'?'warning':'info') ?>"><?= $q['difficulty'] ?></span></td>
          <td><?= htmlspecialchars($q['topic'] ?: '-') ?></td>
          <td><strong><?= strtoupper($q['answer']) ?></strong></td>
          <td>
            <form method="POST" action="<?= APP_URL ?>/question-bank/<?= $q['id'] ?>/delete" onsubmit="return confirm('Delete this question?')">
              <?= $this->csrfField() ?>
              <button class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
