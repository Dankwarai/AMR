<div class="page-header d-flex justify-content-between align-items-start">
  <div><h4><i class="ri-message-3-line me-2" style="color:var(--primary)"></i>Messages</h4></div>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#composeModal">
    <i class="ri-edit-line me-1"></i> Compose
  </button>
</div>

<div class="row g-4">
  <!-- Inbox -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="ri-inbox-line me-2" style="color:var(--primary)"></i>Inbox</div>
      <div class="card-body p-0">
        <?php if (empty($inbox)): ?>
          <p class="text-center text-muted py-4">No messages.</p>
        <?php else: ?>
        <?php foreach ($inbox as $m): ?>
        <a href="<?= APP_URL ?>/messages/thread/<?= $m['sender_id'] ?>"
           class="d-flex gap-3 p-3 border-bottom text-decoration-none <?= !$m['is_read'] ? 'bg-light' : '' ?>"
           style="color:inherit;">
          <div style="width:40px;height:40px;border-radius:50%;background:var(--primary);color:#fff;
                      display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
            <?= strtoupper(substr($m['first_name'], 0, 1)) ?>
          </div>
          <div style="flex:1;min-width:0;">
            <div class="d-flex justify-content-between">
              <strong style="font-size:.875rem;"><?= htmlspecialchars($m['first_name'].' '.$m['last_name']) ?></strong>
              <small class="text-muted"><?= date('d M', strtotime($m['sent_at'])) ?></small>
            </div>
            <div style="font-size:.82rem;color:#888;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= htmlspecialchars(substr($m['body'], 0, 60)) ?>
            </div>
          </div>
          <?php if (!$m['is_read']): ?>
            <div style="width:8px;height:8px;border-radius:50%;background:var(--primary);margin-top:6px;flex-shrink:0;"></div>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Sent -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="ri-send-plane-line me-2" style="color:var(--maroon)"></i>Sent</div>
      <div class="card-body p-0">
        <?php if (empty($sent)): ?>
          <p class="text-center text-muted py-4">No sent messages.</p>
        <?php else: ?>
        <?php foreach ($sent as $m): ?>
        <a href="<?= APP_URL ?>/messages/thread/<?= $m['receiver_id'] ?>"
           class="d-flex gap-3 p-3 border-bottom text-decoration-none" style="color:inherit;">
          <div style="width:40px;height:40px;border-radius:50%;background:var(--maroon);color:#fff;
                      display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
            <?= strtoupper(substr($m['first_name'], 0, 1)) ?>
          </div>
          <div style="flex:1;min-width:0;">
            <div class="d-flex justify-content-between">
              <strong style="font-size:.875rem;">To: <?= htmlspecialchars($m['first_name'].' '.$m['last_name']) ?></strong>
              <small class="text-muted"><?= date('d M', strtotime($m['sent_at'])) ?></small>
            </div>
            <div style="font-size:.82rem;color:#888;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= htmlspecialchars(substr($m['body'], 0, 60)) ?>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Compose Modal -->
<div class="modal fade" id="composeModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">New Message</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/messages/send">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">To</label>
            <select name="receiver_id" class="form-select" required>
              <option value="">— Select Recipient —</option>
              <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?> (<?= ucfirst(str_replace('_',' ',$u['role'])) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Message</label>
            <textarea name="body" class="form-control" rows="5" required></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom"><i class="ri-send-plane-line me-1"></i>Send</button>
        </div>
      </form>
    </div>
  </div>
</div>
