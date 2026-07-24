<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-exchange-line me-2" style="color:var(--primary)"></i>Borrow Records</h4>
    <p>Track book borrowing and returns <span class="badge bg-warning text-dark ms-2" style="font-weight:400;">Borrows</span></p>
  </div>
  <a href="<?= APP_URL ?>/library" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Book Inventory</a>
</div>

<?php
$active   = array_filter($borrows, fn($b) => !$b['returned_at']);
$overdue  = array_filter($active, fn($b) => strtotime($b['due_date']) < time());
$returned = array_filter($borrows, fn($b) => $b['returned_at']);
?>
<div class="row g-2 mb-4">
  <div class="col-md-4 col-6">
    <div class="card p-3 text-center">
      <div style="font-size:1.5rem;font-weight:700;"><?= count($active) ?></div>
      <div style="font-size:.75rem;color:#888;">Active Borrows</div>
    </div>
  </div>
  <div class="col-md-4 col-6">
    <div class="card p-3 text-center">
      <div style="font-size:1.5rem;font-weight:700;color:#dc3545;"><?= count($overdue) ?></div>
      <div style="font-size:.75rem;color:#888;">Overdue</div>
    </div>
  </div>
  <div class="col-md-4 col-6">
    <div class="card p-3 text-center">
      <div style="font-size:1.5rem;font-weight:700;color:var(--primary);"><?= count($returned) ?></div>
      <div style="font-size:.75rem;color:#888;">Returned</div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Book</th><th>Borrower</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Fine</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($borrows)): ?>
        <tr><td colspan="7" class="text-center py-4 text-muted">No borrow records.</td></tr>
        <?php else: ?>
        <?php foreach ($borrows as $b): ?>
        <?php $overdue = !$b['returned_at'] && strtotime($b['due_date']) < time(); ?>
        <tr>
          <td><?= htmlspecialchars($b['title']) ?></td>
          <td><?= htmlspecialchars($b['first_name'].' '.$b['last_name']) ?></td>
          <td><?= date('d M Y', strtotime($b['borrowed_at'])) ?></td>
          <td>
            <span class="badge <?= $overdue ? 'bg-danger' : 'bg-secondary' ?>">
              <?= date('d M Y', strtotime($b['due_date'])) ?>
            </span>
          </td>
          <td><?= $b['returned_at'] ? date('d M Y', strtotime($b['returned_at'])) : '<span class="badge bg-warning text-dark">Pending</span>' ?></td>
          <td><?= $b['fine'] > 0 ? ($settings['currency'] ?? 'NGN').' '.number_format($b['fine'],2) : '—' ?></td>
          <td>
            <?php if (!$b['returned_at']): ?>
            <form id="return-book-<?= $b['id'] ?>" method="POST" action="<?= APP_URL ?>/library/<?= $b['id'] ?>/return" style="display:none;">
              <?= $this->csrfField() ?>
            </form>
            <button type="button" class="btn btn-sm btn-outline-success"
               onclick="confirmWarnSubmit(document.getElementById('return-book-<?= $b['id'] ?>'), 'Mark as Returned?', 'This book will be marked as returned.', 'Yes, mark returned')">Return</button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
