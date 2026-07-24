<?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal','teacher','exams_officer'])): ?>
<div class="card mb-3">
  <div class="card-body py-2 px-3">
    <form method="GET" action="<?= APP_URL ?>/exams" class="row g-2 align-items-center" id="examsFilterForm">
      <div class="col-auto">
        <span class="text-muted" style="font-size: .85rem;"><i class="ri-filter-3-line"></i> Filter Exams:</span>
      </div>
      <div class="col-auto">
        <select name="section_id" class="form-select form-select-sm" data-filter-onchange="1">
          <option value="0">All Sections</option>
          <?php $currentSection = $_GET['section_id'] ?? 0; ?>
          <?php foreach ($sections as $sec): ?>
            <option value="<?= $sec['id'] ?>" <?= $currentSection == $sec['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($sec['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <select name="class_id" class="form-select form-select-sm" data-filter-onchange="1">
          <option value="0">All Classes</option>
          <?php $currentClass = $_GET['class_id'] ?? 0; ?>
          <?php foreach ($classes as $cls): ?>
            <!-- Only show class if it belongs to selected section (simple UI logic) -->
            <?php if ($currentSection == 0 || $cls['section_id'] == $currentSection): ?>
            <option value="<?= $cls['id'] ?>" <?= $currentClass == $cls['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($cls['name'] . ' ' . $cls['arm']) ?>
            </option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($currentSection > 0 || $currentClass > 0): ?>
      <div class="col-auto">
        <a href="<?= APP_URL ?>/exams" class="btn btn-sm btn-link text-decoration-none text-danger">Clear Filters</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Exam</th><th>Subject</th><th>Type</th><th>Class</th><th>Duration</th><th>Stats</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($exams)): ?>
        <tr><td colspan="8" class="text-center py-4 text-muted">No exams yet.</td></tr>
        <?php else: ?>
        <?php foreach ($exams as $e): ?>
        <tr>
          <td><strong><?= htmlspecialchars($e['title']) ?></strong><div style="font-size:.75rem;color:#888;"><?= htmlspecialchars($e['term_name']) ?></div></td>
          <td><?= htmlspecialchars($e['subject_name']) ?></td>
          <td>
            <span class="badge rounded-pill bg-light text-dark border">
              <?= $e['exam_type'] === 'cbt' ? '<i class="ri-computer-line me-1"></i>CBT' : '<i class="ri-file-edit-line me-1"></i>Paper' ?>
            </span>
          </td>
          <td><?= htmlspecialchars($e['class_name'].' '.$e['arm']) ?></td>
          <td><?= $e['duration'] ?> min</td>
          <td>
            <?php if ($e['exam_type'] === 'cbt'): ?>
              <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/questions" class="text-decoration-none">
                <span class="badge" style="background:var(--primary);" title="Click to manage questions"><?= $e['question_count'] ?> Qs</span>
              </a>
            <?php else: ?>
              <span class="badge bg-info" title="Max Score"><?= $e['max_score'] ?? 100 ?> pts</span>
              <?php if (!empty($e['question_paper_path'])): ?>
                <a href="<?= APP_URL . '/' . $e['question_paper_path'] ?>" target="_blank" class="ms-1 text-primary" title="View Question Paper"><i class="ri-file-pdf-line"></i></a>
              <?php endif; ?>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $e['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
              <?= $e['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <?php if (!empty(\middleware\Auth::user()['student_id'])): ?>
                <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/card" class="btn btn-sm btn-outline-secondary" title="Admission Card">
                  <i class="ri-id-card-line"></i>
                </a>
                <?php if (!empty($e['my_result'])): ?>
                  <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/my-result" class="btn btn-sm btn-outline-success">
                    <i class="ri-checkbox-circle-line me-1"></i>Score: <?= $e['my_result']['score'] ?>/<?= $e['exam_type'] === 'cbt' ? $e['question_count'] : $e['max_score'] ?>
                  </a>
                <?php elseif ($e['exam_type'] === 'cbt' && $e['is_active'] && (empty($e['start_at']) || strtotime($e['start_at']) <= time())): ?>
                  <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/take" class="btn btn-sm btn-outline-primary">
                    <i class="ri-play-line me-1"></i>Start
                  </a>
                <?php elseif (!empty($e['start_at']) && strtotime($e['start_at']) > time()): ?>
                  <span class="badge bg-warning text-dark">Starts <?= date('d M H:i', strtotime($e['start_at'])) ?></span>
                <?php endif; ?>
              <?php else: ?>
                <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/edit" class="btn btn-sm btn-outline-dark" title="Edit Metadata"><i class="ri-edit-line"></i></a>
                <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/check-in" class="btn btn-sm btn-outline-info" title="Digital Check-in"><i class="ri-qr-scan-2-line"></i></a>
                <?php if ($e['exam_type'] === 'cbt'): ?>
                  <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/questions" class="btn btn-sm btn-outline-secondary" title="Questions"><i class="ri-question-line"></i></a>
                <?php else: ?>
                  <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/mark-entry" class="btn btn-sm btn-outline-primary" title="Enter Marks"><i class="ri-edit-2-line"></i></a>
                <?php endif; ?>
                <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/results"   class="btn btn-sm btn-outline-success" title="Analytics & Results"><i class="ri-bar-chart-box-line"></i></a>
                <form id="tog-<?= $e['id'] ?>" method="POST" action="<?= APP_URL ?>/exams/<?= $e['id'] ?>/toggle" style="display:inline"><?= $this->csrfField() ?>
                <button type="submit" class="btn btn-sm <?= $e['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="Toggle Status">
                  <i class="ri-toggle-line"></i>
                </button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
