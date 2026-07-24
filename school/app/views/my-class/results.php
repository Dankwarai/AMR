<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-bar-chart-line me-2" style="color:var(--primary)"></i>Results — <?= htmlspecialchars($class['name'] . ' ' . $class['arm']) ?></h4>
    <p><?= $term ? htmlspecialchars($term['name']) . ' Term' : 'No active term' ?></p>
  </div>
  <?php if ($term): ?>
  <a href="<?= APP_URL ?>/results/enter/<?= $class['id'] ?>/<?= $term['id'] ?>" class="btn-primary-custom">
    <i class="ri-edit-line me-1"></i>Enter Results
  </a>
  <?php endif; ?>
</div>

<?php if (empty($subjects)): ?>
<div class="card"><div class="card-body text-center text-muted py-5">No subjects assigned to this class yet.</div></div>
<?php else: ?>
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Subject</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($subjects as $sub): ?>
          <tr>
            <td><strong><?= htmlspecialchars($sub['name']) ?></strong></td>
            <td>
              <?php if ($term): ?>
              <a href="<?= APP_URL ?>/results/enter/<?= $class['id'] ?>/<?= $term['id'] ?>" class="btn btn-sm btn-outline-primary">
                <i class="ri-edit-line me-1"></i>Enter / Edit
              </a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>
