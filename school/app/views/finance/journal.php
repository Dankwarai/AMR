<?php
$currency = $settings['currency'] ?? 'NGN';
$fmt = fn($n) => $currency . ' ' . number_format((float)$n, 2);
?>
<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-book-open-line me-2" style="color:var(--primary)"></i>General Journal</h4>
    <p>Ledger entries — automatic postings and manual adjustments</p>
  </div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#journalModal">
    <i class="ri-add-line me-1"></i> New Entry
  </button>
</div>

<div class="card">
  <div class="card-header">Recent Entries (last 50)</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Date</th><th>Description</th><th>Source</th><th>Lines</th><th class="text-end">Amount</th><th>By</th></tr></thead>
        <tbody>
          <?php if (empty($entries)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No journal entries yet.</td></tr>
          <?php else: ?>
          <?php foreach ($entries as $e):
            $entryLines = $lines[$e['id']] ?? [];
            $entryTotal = array_sum(array_column($entryLines, 'debit'));
          ?>
          <tr>
            <td class="text-nowrap"><?= date('d M Y', strtotime($e['entry_date'])) ?></td>
            <td><?= htmlspecialchars($e['description']) ?></td>
            <td>
              <span class="badge <?= $e['source_type'] === 'manual' ? 'bg-primary' : 'bg-light text-dark' ?>">
                <?= ucfirst($e['source_type']) ?>
              </span>
            </td>
            <td class="small">
              <?php foreach ($entryLines as $l): ?>
                <div>
                  <?php if ((float)$l['debit'] > 0): ?>
                    <span class="text-muted">Dr</span> <?= htmlspecialchars($l['code'].' '.$l['account_name']) ?> — <?= $fmt($l['debit']) ?>
                  <?php else: ?>
                    <span class="text-muted ms-3">Cr</span> <?= htmlspecialchars($l['code'].' '.$l['account_name']) ?> — <?= $fmt($l['credit']) ?>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </td>
            <td class="text-end fw-semibold"><?= $fmt($entryTotal) ?></td>
            <td class="small text-muted"><?= htmlspecialchars($e['created_by_name'] ?? 'System') ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- New Journal Entry Modal -->
<div class="modal fade" id="journalModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title"><i class="ri-book-open-line me-2"></i>New Journal Entry</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/finance/journal/store">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="date" name="entry_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" placeholder="e.g. Bank charges for June" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Debit Account <span class="text-muted small">(value goes in / expense up)</span></label>
            <select name="debit_code" class="form-select" required>
              <option value="">— Select Account —</option>
              <?php foreach ($accounts as $a): ?>
                <option value="<?= htmlspecialchars($a['code']) ?>"><?= htmlspecialchars($a['code'].' — '.$a['name'].' ('.$a['type'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Credit Account <span class="text-muted small">(value goes out / income up)</span></label>
            <select name="credit_code" class="form-select" required>
              <option value="">— Select Account —</option>
              <?php foreach ($accounts as $a): ?>
                <option value="<?= htmlspecialchars($a['code']) ?>"><?= htmlspecialchars($a['code'].' — '.$a['name'].' ('.$a['type'].')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Amount</label>
            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom">Post Entry</button>
        </div>
      </form>
    </div>
  </div>
</div>
