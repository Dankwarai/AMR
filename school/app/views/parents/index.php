<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-parent-line me-2" style="color:var(--primary)"></i>Parents / Guardians</h4>
    <p>All registered parent accounts and the children linked to them</p>
  </div>
  <a href="<?= APP_URL ?>/parents/create" class="btn-primary-custom">
    <i class="ri-add-line me-1"></i> Register Parent
  </a>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Parent</th><th>Email</th><th>Phone</th><th>Children</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (empty($parents)): ?>
          <tr><td colspan="5" class="text-center py-4 text-muted">No parents registered yet.</td></tr>
          <?php else: ?>
          <?php foreach ($parents as $p): ?>
          <tr>
            <td style="font-weight:600;"><?= htmlspecialchars($p['first_name'].' '.$p['last_name']) ?></td>
            <td><?= htmlspecialchars($p['email'] ?? '—') ?></td>
            <td><?= htmlspecialchars($p['phone'] ?? '—') ?></td>
            <td>
              <?php if ((int)$p['child_count'] > 0): ?>
                <span class="badge bg-success"><?= (int)$p['child_count'] ?> linked</span>
              <?php else: ?>
                <span class="badge bg-warning">No children</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $p['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
