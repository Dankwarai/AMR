<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-pencil-ruler-line me-2" style="color:var(--primary)"></i>
      Exams — <?= htmlspecialchars($class['name'] . ' ' . $class['arm']) ?>
    </h4>
    <p><?= htmlspecialchars($class['section_name']) ?> · Submit exams to the Exam Officer for activation</p>
  </div>
  <a href="<?= APP_URL ?>/my-class" class="btn btn-outline-secondary">
    <i class="ri-arrow-left-line me-1"></i> Dashboard
  </a>
</div>

<!-- Exam Officers Alert -->
<?php if (empty($examOfficers)): ?>
<div class="alert" style="background:rgba(245,158,11,.1);border-left:4px solid #f59e0b;border-radius:8px;color:#92400e;padding:12px 16px;margin-bottom:16px;">
  <i class="ri-error-warning-line me-2"></i>
  <strong>No Exam Officers found.</strong> Please ask your admin to assign an Exam Officer role to a staff member.
</div>
<?php endif; ?>

<div class="row g-4">

  <!-- Left: Exam list -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header py-2 px-4" style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <i class="ri-list-check-2 me-2"></i><strong>Class Exams</strong>
        <?php if ($term): ?>
          <span style="font-size:.72rem;opacity:.75;margin-left:8px;">· <?= htmlspecialchars($term['name']) ?></span>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($exams)): ?>
        <div class="text-center text-muted py-5">
          <i class="ri-pencil-ruler-line" style="font-size:2.5rem;opacity:.3;"></i>
          <p class="mt-2 mb-0">No exams created for this class yet.</p>
          <a href="<?= APP_URL ?>/exams/create" class="btn-primary-custom mt-3 d-inline-block">
            <i class="ri-add-line me-1"></i> Create Exam
          </a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-custom mb-0">
            <thead>
              <tr>
                <th>Subject</th>
                <th class="text-center">Questions</th>
                <th class="text-center">Taken By</th>
                <th class="text-center">Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($exams as $e): ?>
              <tr>
                <td>
                  <div style="font-weight:600;"><?= htmlspecialchars($e['subject_name']) ?></div>
                  <div style="font-size:.72rem;color:#aaa;">
                    <?= htmlspecialchars($e['title']) ?> · <?= $e['duration'] ?> min
                    <?php if ($e['start_at']): ?>
                      · <?= date('d M H:i', strtotime($e['start_at'])) ?>
                    <?php endif; ?>
                  </div>
                </td>
                <td class="text-center">
                  <span class="badge bg-secondary"><?= $e['question_count'] ?></span>
                </td>
                <td class="text-center">
                  <span class="badge" style="background:var(--primary-light);color:var(--primary);">
                    <?= $e['taken_count'] ?>
                  </span>
                </td>
                <td class="text-center">
                  <?php if ($e['is_active']): ?>
                    <span class="badge bg-success">Active</span>
                  <?php else: ?>
                    <span class="badge bg-warning text-dark">Draft</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= APP_URL ?>/exams/<?= $e['id'] ?>/questions"
                       class="btn btn-sm btn-outline-secondary" title="View Questions">
                      <i class="ri-question-line"></i>
                    </a>
                    <?php if (!empty($examOfficers)): ?>
                    <button class="btn btn-sm btn-outline-primary" title="Send to Exam Officer"
                            onclick="openSendModal(<?= $e['id'] ?>, '<?= htmlspecialchars($e['subject_name'], ENT_QUOTES) ?>')">
                      <i class="ri-send-plane-line"></i>
                    </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Right: Info + Create -->
  <div class="col-lg-4">

    <!-- How it works -->
    <div class="card mb-4">
      <div class="card-header py-2 px-4" style="background:var(--primary);color:#fff;border-radius:var(--radius) var(--radius) 0 0;">
        <i class="ri-information-line me-2"></i><strong>How It Works</strong>
      </div>
      <div class="card-body" style="font-size:.82rem;">
        <div class="d-flex gap-3 mb-3">
          <div style="width:28px;height:28px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0;">1</div>
          <div><strong>Create the Exam</strong> — Go to CBT Exams and create an exam with questions for this class.</div>
        </div>
        <div class="d-flex gap-3 mb-3">
          <div style="width:28px;height:28px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0;">2</div>
          <div><strong>Send to Exam Officer</strong> — Click the send button and choose an Exam Officer. They'll receive a notification.</div>
        </div>
        <div class="d-flex gap-3">
          <div style="width:28px;height:28px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0;">3</div>
          <div><strong>Exam Officer Activates</strong> — The officer reviews and activates the exam so students can take it.</div>
        </div>
      </div>
    </div>

    <!-- Create Exam shortcut -->
    <div class="card">
      <div class="card-body text-center py-4">
        <i class="ri-add-circle-line" style="font-size:2.5rem;color:var(--primary);opacity:.5;"></i>
        <div style="font-weight:600;margin:8px 0 4px;">Create New Exam</div>
        <div style="font-size:.78rem;color:#aaa;margin-bottom:16px;">Add questions and set duration</div>
        <a href="<?= APP_URL ?>/exams/create" class="btn-primary-custom d-block">
          <i class="ri-add-line me-1"></i> Create Exam
        </a>
        <a href="<?= APP_URL ?>/exams" class="btn btn-outline-secondary d-block mt-2">
          <i class="ri-list-check-2 me-1"></i> All Exams
        </a>
      </div>
    </div>

  </div>
</div>

<!-- ── Send to Exam Officer Modal ─────────────────────────────────────── -->
<div class="modal fade" id="sendExamModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="background:var(--primary);color:#fff;border-radius:14px 14px 0 0;">
        <h5 class="modal-title">
          <i class="ri-send-plane-line me-2"></i>Submit Exam to Officer
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/my-class/exams/send">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <input type="hidden" name="exam_id" id="modalExamId">

          <div class="mb-3">
            <label class="form-label fw-semibold">Exam</label>
            <div class="form-control bg-light" id="modalExamName" style="color:#555;"></div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Send To (Exam Officer) <span class="text-danger">*</span></label>
            <select name="officer_id" class="form-select" required>
              <option value="">— Select Exam Officer —</option>
              <?php foreach ($examOfficers as $o): ?>
              <option value="<?= $o['id'] ?>">
                <?= htmlspecialchars($o['first_name'] . ' ' . $o['last_name']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Optional Note</label>
            <textarea name="note" class="form-control" rows="3"
                      placeholder="e.g. Please schedule for next Monday morning…"></textarea>
          </div>

          <div style="background:rgba(245,158,11,.08);border-left:3px solid #f59e0b;padding:10px 14px;border-radius:6px;font-size:.78rem;color:#92400e;">
            <i class="ri-information-line me-1"></i>
            The Exam Officer will receive a notification and message. They can then activate the exam for students.
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">
            <i class="ri-send-plane-line me-1"></i> Send to Officer
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openSendModal(examId, examName) {
  document.getElementById('modalExamId').value   = examId;
  document.getElementById('modalExamName').textContent = examName;
  new bootstrap.Modal(document.getElementById('sendExamModal')).show();
}
</script>
