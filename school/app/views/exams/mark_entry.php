<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-edit-2-line me-2" style="color:var(--primary)"></i>Enter Exam Marks</h4>
    <p class="text-muted"><?= htmlspecialchars($exam['title']) ?> (<?= htmlspecialchars($exam['subject_name']) ?> — <?= htmlspecialchars($exam['class_name'].' '.$exam['arm']) ?>)</p>
  </div>
  <a href="<?= APP_URL ?>/exams" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<div class="alert alert-info py-2">
  <i class="ri-information-line me-1"></i> Max Score for this exam is <strong><?= $exam['max_score'] ?></strong>. Any score entered above this will be capped.
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/exams/<?= $exam['id'] ?>/marks/save">
        <?= $this->csrfField() ?>
      <div class="table-responsive">
        <table class="table table-custom">
          <thead>
            <tr>
              <th>#</th>
              <th>Reg No</th>
              <th>Student Name</th>
              <th style="width: 150px;">Score / <?= $exam['max_score'] ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $i => $s): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><code><?= htmlspecialchars($s['reg_no']) ?></code></td>
              <td><?= htmlspecialchars($s['last_name'] . ' ' . $s['first_name']) ?></td>
              <td>
                <input type="number" name="scores[<?= $s['student_id'] ?>]" 
                       class="form-control form-control-sm" 
                       value="<?= $s['score'] ?>" 
                       min="0" max="<?= $exam['max_score'] ?>" step="0.5">
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mt-4">
        <button type="submit" class="btn-primary-custom"><i class="ri-save-line me-1"></i>Save All Marks</button>
      </div>
    </form>
  </div>
</div>
