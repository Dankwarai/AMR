<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-graduation-cap-line me-2" style="color:var(--primary)"></i>Alumni</h4>
    <p>Archive of students who have graduated, transferred, or withdrawn</p>
  </div>
  <a href="<?= APP_URL ?>/students" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back to Students</a>
</div>

<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/alumni" class="row g-2">
      <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search name or student ID…" value="<?= htmlspecialchars($search) ?>"></div>
      <div class="col-md-2"><button type="submit" class="btn-primary-custom w-100">Search</button></div>
      <?php if ($search !== ''): ?>
      <div class="col-md-2"><a href="<?= APP_URL ?>/alumni" class="btn btn-outline-secondary w-100">Reset</a></div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Name</th><th>Student ID</th><th>Final Class</th><th>Reason</th><th>Session</th><th>Archived</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($alumni)): ?>
        <tr><td colspan="7" class="text-center py-4 text-muted">No alumni records yet.</td></tr>
        <?php else: ?>
        <?php foreach ($alumni as $a): ?>
        <tr>
          <td><strong><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></strong><br><span class="small text-muted"><?= htmlspecialchars($a['email']) ?></span></td>
          <td><code><?= htmlspecialchars($a['admission_no']) ?></code></td>
          <td><?= $a['class_name'] ? htmlspecialchars($a['class_name'] . ' ' . $a['arm']) : '—' ?></td>
          <td>
            <span class="badge <?= [
                'graduated'   => 'bg-success',
                'transferred' => 'bg-info',
                'withdrawn'   => 'bg-warning',
                'other'       => 'bg-secondary',
            ][$a['reason']] ?? 'bg-secondary' ?>"><?= ucfirst($a['reason']) ?></span>
            <?php if ($a['notes']): ?><br><span class="small text-muted"><?= htmlspecialchars($a['notes']) ?></span><?php endif; ?>
          </td>
          <td><?= htmlspecialchars($a['session_name'] ?? '—') ?></td>
          <td><?= date('d M Y', strtotime($a['archived_at'])) ?></td>
          <td>
            <form id="restore-<?= $a['student_pk'] ?>" method="POST" action="<?= APP_URL ?>/alumni/<?= $a['student_pk'] ?>/restore" style="display:none;">
              <?= $this->csrfField() ?>
            </form>
            <button class="btn btn-sm btn-outline-secondary" onclick="confirmWarnSubmit(document.getElementById('restore-<?= $a['student_pk'] ?>'), 'Restore to Active?', 'This student will be reactivated and removed from the alumni archive.', 'Yes, restore')">
              <i class="ri-arrow-go-back-line me-1"></i>Restore
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
