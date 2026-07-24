<div class="page-header">
  <div>
    <h4><i class="ri-file-text-line me-2" style="color:var(--primary)"></i>Academic Transcript</h4>
    <p><?= htmlspecialchars($data['student_first'].' '.$data['student_last']) ?> (<?= $data['reg_no'] ?>)</p>
  </div>
  <a href="<?= APP_URL ?>/transcripts/<?= $data['id'] ?>/print" class="btn btn-outline-secondary" target="_blank">
    <i class="ri-printer-line me-1"></i> Print
  </a>
  <a href="<?= APP_URL ?>/transcripts" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i> Back</a>
</div>

<div class="card mb-4">
  <div class="card-body">
    <div class="row">
      <div class="col-md-6">
        <strong>Student:</strong> <?= htmlspecialchars($data['student_first'].' '.$data['student_last']) ?><br>
        <strong>Reg No:</strong> <?= $data['reg_no'] ?><br>
        <strong>Class:</strong> <?= htmlspecialchars($data['class_name'].' '.$data['arm']) ?>
      </div>
      <div class="col-md-6">
        <strong>Section:</strong> <?= htmlspecialchars($data['section_name']) ?><br>
        <strong>Generated:</strong> <?= date('d M Y H:i', strtotime($data['generated_at'])) ?><br>
        <strong>By:</strong> <?= htmlspecialchars($data['gen_first'].' '.$data['gen_last']) ?>
      </div>
    </div>
  </div>
</div>

<?php foreach ($data['terms_data'] as $td): ?>
<div class="card mb-3">
  <div class="card-header bg-white fw-bold">
    <?= htmlspecialchars($td['term']['session_name']) ?> — <?= htmlspecialchars($td['term']['term_name']) ?>
    <span class="float-end">GPA: <strong><?= $td['gpa'] ?></strong></span>
  </div>
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Subject</th><th>CA1</th><th>CA2</th><th>Asgn</th><th>Mid</th><th>Exam</th><th>Total</th><th>Grade</th><th>Remark</th></tr></thead>
      <tbody>
        <?php if (empty($td['results'])): ?>
        <tr><td colspan="9" class="text-center text-muted py-3">No results for this term.</td></tr>
        <?php else: ?>
        <?php foreach ($td['results'] as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['subject_name']) ?></td>
          <td><?= $r['ca1'] ?></td><td><?= $r['ca2'] ?></td><td><?= $r['assignment'] ?></td><td><?= $r['midterm'] ?></td><td><?= $r['exam'] ?></td>
          <td><strong><?= $r['total'] ?></strong></td>
          <td><span class="badge bg-<?= $r['grade']==='F'?'danger':($r['grade']==='A'?'success':'primary') ?>"><?= $r['grade'] ?></span></td>
          <td><?= htmlspecialchars($r['remark'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endforeach; ?>

<div class="card">
  <div class="card-body text-center">
    <h5>Cumulative GPA (CGPA): <strong style="color:var(--primary)"><?= $data['cgpa'] ?></strong></h5>
  </div>
</div>
