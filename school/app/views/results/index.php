<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-bar-chart-line me-2" style="color:var(--primary)"></i>Result Management</h4>
    <p>View, enter and approve student results</p>
  </div>
</div>

<div id="resultsTableContainer">
  <?php require APP . '/views/results/_table.php'; ?>
</div>

<script>
document.addEventListener('submit', function(e) {
  const form = e.target.closest('#resultsFilterForm');
  if (!form) return;
  e.preventDefault();
  const params = new URLSearchParams(new FormData(form));
  params.set('ajax', '1');
  fetch('<?= APP_URL ?>/results?' + params.toString())
    .then(r => r.text())
    .then(html => {
      document.getElementById('resultsTableContainer').innerHTML = html;
      history.replaceState(null, '', '<?= APP_URL ?>/results?' + params.toString());
    });
});

document.addEventListener('change', function(e) {
  if (e.target.matches('[data-filter-onchange]') && e.target.closest('#resultsFilterForm')) {
    const form = e.target.closest('#resultsFilterForm');
    const params = new URLSearchParams(new FormData(form));
    params.set('ajax', '1');
    fetch('<?= APP_URL ?>/results?' + params.toString())
      .then(r => r.text())
      .then(html => {
        document.getElementById('resultsTableContainer').innerHTML = html;
        history.replaceState(null, '', '<?= APP_URL ?>/results?' + params.toString());
      });
  }
});
</script>
