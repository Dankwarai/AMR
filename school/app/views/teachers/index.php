<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-user-star-line me-2" style="color:var(--primary)"></i>Teacher Management</h4>
    <p>Manage all teaching staff across sections</p>
  </div>
  <a href="<?= APP_URL ?>/teachers/create" class="btn-primary-custom">
    <i class="ri-user-add-line me-1"></i> Add Teacher
  </a>
</div>

<div id="teachersTableContainer">
  <?php require APP . '/views/teachers/_table.php'; ?>
</div>

<script>
document.addEventListener('submit', function(e) {
  const form = e.target.closest('#teachersFilterForm');
  if (!form) return;
  e.preventDefault();
  const params = new URLSearchParams(new FormData(form));
  params.set('ajax', '1');
  fetch('<?= APP_URL ?>/teachers?' + params.toString())
    .then(r => r.text())
    .then(html => {
      document.getElementById('teachersTableContainer').innerHTML = html;
      history.replaceState(null, '', '<?= APP_URL ?>/teachers?' + params.toString());
    });
});

document.addEventListener('change', function(e) {
  if (e.target.matches('[data-filter-onchange]') && e.target.closest('#teachersFilterForm')) {
    const form = e.target.closest('#teachersFilterForm');
    const params = new URLSearchParams(new FormData(form));
    params.set('ajax', '1');
    fetch('<?= APP_URL ?>/teachers?' + params.toString())
      .then(r => r.text())
      .then(html => {
        document.getElementById('teachersTableContainer').innerHTML = html;
        history.replaceState(null, '', '<?= APP_URL ?>/teachers?' + params.toString());
      });
  }
});
</script>
