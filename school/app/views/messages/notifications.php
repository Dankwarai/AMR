<div class="page-header d-flex justify-content-between align-items-start">
  <div><h4><i class="ri-notification-3-line me-2" style="color:var(--primary)"></i>Notifications</h4></div>
  <?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal'])): ?>
  <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#announceModal">
    <i class="ri-megaphone-line me-1"></i> Broadcast
  </button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-body p-0">
    <?php if (empty($notifications)): ?>
      <p class="text-center text-muted py-4">No notifications.</p>
    <?php else: ?>
    <?php foreach ($notifications as $n): ?>
    <div class="d-flex gap-3 p-3 border-bottom">
      <div style="width:40px;height:40px;border-radius:50%;background:var(--primary-light);
                  display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <i class="ri-notification-3-line" style="color:var(--primary);"></i>
      </div>
      <div>
        <div style="font-weight:600;font-size:.875rem;"><?= htmlspecialchars($n['title']) ?></div>
        <div style="font-size:.82rem;color:#555;"><?= htmlspecialchars($n['body'] ?? '') ?></div>
        <div style="font-size:.75rem;color:#aaa;margin-top:4px;"><?= date('d M Y H:i', strtotime($n['created_at'])) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Broadcast Modal -->
<?php if (in_array(\middleware\Auth::user()['role'], ['super_admin','principal'])): ?>
<div class="modal fade" id="announceModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f0f0f0;">
        <h5 class="modal-title">Broadcast Announcement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/notifications/broadcast">
        <?= $this->csrfField() ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Target Role (leave blank for all)</label>
            <select name="role" class="form-select">
              <option value="">All Users</option>
              <?php foreach (\Database::connect()->query("SELECT name, display_name FROM roles WHERE is_active=1 AND name NOT IN ('student') OR name='student' ORDER BY display_name")->fetchAll() as $r): ?>
              <option value="<?= htmlspecialchars($r['name']) ?>"><?= htmlspecialchars($r['display_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Message</label>
            <textarea name="body" class="form-control" rows="4"></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f0f0f0;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary-custom"><i class="ri-megaphone-line me-1"></i>Broadcast</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
