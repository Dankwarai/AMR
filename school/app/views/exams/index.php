<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-pencil-ruler-line me-2" style="color:var(--primary)"></i>CBT Examinations</h4>
    <p>Create, manage and take online exams</p>
  </div>
  <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal','teacher'])): ?>
  <a href="<?= APP_URL ?>/exams/create" class="btn-primary-custom">
    <i class="ri-add-line me-1"></i> New Exam
  </a>
  <?php endif; ?>
</div>

<div id="examsTableContainer">
  <?php require APP . '/views/exams/_table.php'; ?>
</div>

<script>
document.addEventListener('submit', function(e) {
  const form = e.target.closest('#examsFilterForm');
  if (!form) return;
  e.preventDefault();
  const params = new URLSearchParams(new FormData(form));
  params.set('ajax', '1');
  fetch('<?= APP_URL ?>/exams?' + params.toString())
    .then(r => r.text())
    .then(html => {
      document.getElementById('examsTableContainer').innerHTML = html;
      history.replaceState(null, '', '<?= APP_URL ?>/exams?' + params.toString());
    });
});

document.addEventListener('change', function(e) {
  if (e.target.matches('[data-filter-onchange]') && e.target.closest('#examsFilterForm')) {
    const form = e.target.closest('#examsFilterForm');
    const params = new URLSearchParams(new FormData(form));
    params.set('ajax', '1');
    fetch('<?= APP_URL ?>/exams?' + params.toString())
      .then(r => r.text())
      .then(html => {
        document.getElementById('examsTableContainer').innerHTML = html;
        history.replaceState(null, '', '<?= APP_URL ?>/exams?' + params.toString());
      });
  }
});
</script>
