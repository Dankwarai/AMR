<div class="page-header">
  <h4><i class="ri-bank-card-line me-2" style="color:var(--primary)"></i>My Payments</h4>
  <p>View outstanding fees and make online payments</p>
</div>

<div class="card mb-4">
  <div class="card-header"><i class="ri-bill-line me-2" style="color:var(--maroon)"></i>Outstanding Fees</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Category</th><th>Class</th><th>Term</th><th>Amount</th><th>Balance</th><th></th></tr></thead>
        <tbody>
          <?php if (empty($outstanding)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted"><i class="ri-checkbox-circle-line me-2" style="color:var(--primary)"></i>No outstanding fees!</td></tr>
          <?php else: foreach ($outstanding as $f): ?>
          <tr>
            <td><strong><?= htmlspecialchars($f['category']) ?></strong></td>
            <td><?= htmlspecialchars($f['class_name']) ?></td>
            <td><?= htmlspecialchars($f['term_name']) ?></td>
            <td><?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($f['amount'], 2) ?></td>
            <td><span style="color:var(--red);font-weight:600;"><?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($f['balance'], 2) ?></span></td>
            <td class="text-nowrap">
              <a href="<?= APP_URL ?>/payment/initiate?fee_id=<?= $f['id'] ?>" class="btn-primary-custom btn-sm"><i class="ri-secure-payment-line me-1"></i>Pay Now</a>
              <a href="<?= APP_URL ?>/finance/invoice/<?= $studentId ?>/<?= $f['term_id'] ?>/pdf" target="_blank" class="btn btn-sm btn-outline-secondary" title="Download Invoice"><i class="ri-file-download-line"></i></a>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><i class="ri-history-line me-2" style="color:var(--primary)"></i>Payment History</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-custom mb-0">
        <thead><tr><th>Date</th><th>Category</th><th>Term</th><th>Amount</th><th>Method</th><th>Receipt</th></tr></thead>
        <tbody>
          <?php if (empty($history)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No payment history yet.</td></tr>
          <?php else: foreach ($history as $p): ?>
          <tr>
            <td><?= date('d/m/Y', strtotime($p['payment_date'])) ?></td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td><?= htmlspecialchars($p['term_name']) ?></td>
            <td><?= ($settings['currency'] ?? 'NGN') . ' ' . number_format($p['amount_paid'], 2) ?></td>
            <td><span class="badge" style="background:<?= $p['payment_method']==='online' ? 'rgba(59,130,246,.12)' : 'var(--primary-light)' ?>;color:<?= $p['payment_method']==='online' ? '#3b82f6' : 'var(--primary)' ?>;"><?= $p['payment_method']==='online' ? '🌐 Online' : '💵 Cash' ?></span></td>
            <td><a href="<?= APP_URL ?>/finance/receipt/<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="ri-receipt-line"></i></a></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
