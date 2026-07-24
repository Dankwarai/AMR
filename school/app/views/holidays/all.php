<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4><i class="ri-list-check me-2" style="color:var(--primary)"></i>All Holidays — <?= $year ?></h4>
  </div>
  <a href="<?= APP_URL ?>/holidays" class="btn btn-outline-secondary"><i class="ri-calendar-line me-1"></i>Calendar View</a>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-custom mb-0">
      <thead><tr><th>Date</th><th>Name</th><th>Section</th><th>Recurring</th></tr></thead>
      <tbody>
        <?php if (empty($holidays)): ?>
        <tr><td colspan="4" class="text-center py-4 text-muted">No holidays for <?= $year ?>.</td></tr>
        <?php else: ?>
        <?php foreach ($holidays as $h): ?>
        <tr>
          <td><?= date('d M Y', strtotime($h['date'])) ?></td>
          <td><strong><?= htmlspecialchars($h['name']) ?></strong></td>
          <td><?= htmlspecialchars($h['section_name'] ?? 'All Sections') ?></td>
          <td><?= $h['is_recurring'] ? '<span class="badge bg-info">Yearly</span>' : '—' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="mt-3">
  <?php for ($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
    <a href="?year=<?= $y ?>" class="btn btn-sm <?= $y == $year ? 'btn-primary-custom' : 'btn-outline-secondary' ?> me-1 mb-1"><?= $y ?></a>
  <?php endfor; ?>
</div>
