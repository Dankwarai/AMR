<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-book-2-line me-2" style="color:var(--primary)"></i>Book Inventory</h4>
    <p>Manage library book catalog <span class="badge bg-secondary ms-2" style="font-weight:400;">Books</span></p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/library/borrows" class="btn btn-outline-secondary"><i class="ri-exchange-line me-1"></i>Borrow Records</a>
    <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal'])): ?>
    <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addBookModal">
      <i class="ri-add-line me-1"></i> Add Book
    </button>
    <?php endif; ?>
  </div>
</div>

<?php
$totalBooks = array_sum(array_column($books, 'quantity'));
$availBooks = array_sum(array_column($books, 'available'));
?>
<div class="row g-2 mb-4">
  <div class="col-md-3 col-6">
    <div class="card p-3 text-center">
      <div style="font-size:1.5rem;font-weight:700;"><?= count($books) ?></div>
      <div style="font-size:.75rem;color:#888;">Total Titles</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card p-3 text-center">
      <div style="font-size:1.5rem;font-weight:700;"><?= $totalBooks ?></div>
      <div style="font-size:.75rem;color:#888;">Total Copies</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card p-3 text-center">
      <div style="font-size:1.5rem;font-weight:700;color:var(--primary);"><?= $availBooks ?></div>
      <div style="font-size:.75rem;color:#888;">Available</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card p-3 text-center">
      <div style="font-size:1.5rem;font-weight:700;color:#dc3545;"><?= $totalBooks - $availBooks ?></div>
      <div style="font-size:.75rem;color:#888;">Borrowed</div>
    </div>
  </div>
</div>

<!-- Search -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/library" class="row g-2">
      <div class="col-md-6"><input type="text" name="search" class="form-control" placeholder="Search title, author, ISBN…" value="<?= htmlspecialchars($search) ?>"></div>
      <div class="col-md-2"><button type="submit" class="btn-primary-custom w-100">Search</button></div>
      <div class="col-md-2"><a href="<?= APP_URL ?>/library" class="btn btn-outline-secondary w-100">Reset</a></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Total</th><th>Available</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($books)): ?>
        <tr><td colspan="7" class="text-center py-4 text-muted">No books yet.</td></tr>
        <?php else: ?>
        <?php foreach ($books as $b): ?>
        <tr>
          <td><strong><?= htmlspecialchars($b['title']) ?></strong></td>
          <td><?= htmlspecialchars($b['author'] ?? '—') ?></td>
          <td><code><?= htmlspecialchars($b['isbn'] ?? '—') ?></code></td>
          <td><?= htmlspecialchars($b['category'] ?? '—') ?></td>
          <td><?= $b['quantity'] ?></td>
          <td>
            <span class="badge <?= $b['available'] > 0 ? 'bg-success' : 'bg-danger' ?>">
              <?= $b['available'] ?>
            </span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal']) && $b['available'] > 0): ?>
              <button class="btn btn-sm btn-outline-primary"
                      onclick="borrowBook(<?= $b['id'] ?>)">
                <i class="ri-arrow-right-circle-line"></i> Borrow
              </button>
              <?php endif; ?>
              <?php if (\middleware\Auth::user()['role'] === 'super_admin'): ?>
              <form id="del-book-<?= $b['id'] ?>" method="POST" action="<?= APP_URL ?>/library/<?= $b['id'] ?>/delete" style="display:none;"></form>
              <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteForm(document.getElementById('del-book-<?= $b['id'] ?>'), '<?= htmlspecialchars($b['title'] ?? 'Book #'.$b['id'], ENT_QUOTES) ?>')"><i class="ri-delete-bin-line"></i></button>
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

<!-- Add Book Modal -->
<div class="modal fade" id="addBookModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Add Book</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/library/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Author</label><input type="text" name="author" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">ISBN</label><input type="text" name="isbn" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Category</label><input type="text" name="category" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Quantity</label><input type="number" name="quantity" class="form-control" value="1" min="1"></div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Add Book</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Borrow Modal -->
<div class="modal fade" id="borrowModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Issue Book</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="borrowForm" method="POST">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Borrower</label>
            <select name="user_id" class="form-select" required>
              <option value="">— Select User —</option>
              <?php
              $users = \Database::connect()->query("SELECT id, first_name, last_name FROM users WHERE is_active=1 ORDER BY first_name")->fetchAll();
              foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Issue</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function borrowBook(id) {
  document.getElementById('borrowForm').action = '<?= APP_URL ?>/library/' + id + '/borrow';
  new bootstrap.Modal(document.getElementById('borrowModal')).show();
}
</script>
