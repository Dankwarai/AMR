<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div>
    <h4><i class="ri-shield-user-line me-2" style="color:var(--primary)"></i>Users & Roles</h4>
    <p>Manage system users and their access roles</p>
  </div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#createModal">
    <i class="ri-user-add-line me-2"></i>Add User
  </button>
</div>

<div id="usersTableContainer">
  <?php require APP . '/views/users/_table.php'; ?>
</div>

<script>
document.addEventListener('submit', function(e) {
  const form = e.target.closest('#usersFilterForm');
  if (!form) return;
  e.preventDefault();
  const params = new URLSearchParams(new FormData(form));
  params.set('ajax', '1');
  fetch('<?= APP_URL ?>/users?' + params.toString())
    .then(r => r.text())
    .then(html => {
      document.getElementById('usersTableContainer').innerHTML = html;
      history.replaceState(null, '', '<?= APP_URL ?>/users?' + params.toString());
    });
});

document.addEventListener('change', function(e) {
  if (e.target.matches('[data-filter-onchange]') && e.target.closest('#usersFilterForm')) {
    const form = e.target.closest('#usersFilterForm');
    const params = new URLSearchParams(new FormData(form));
    params.set('ajax', '1');
    fetch('<?= APP_URL ?>/users?' + params.toString())
      .then(r => r.text())
      .then(html => {
        document.getElementById('usersTableContainer').innerHTML = html;
        history.replaceState(null, '', '<?= APP_URL ?>/users?' + params.toString());
      });
  }
});
</script>
