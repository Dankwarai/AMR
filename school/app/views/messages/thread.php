<?php $me = \middleware\Auth::user()['id']; ?>
<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-chat-3-line me-2" style="color:var(--primary)"></i>
      <?= htmlspecialchars($other['first_name'].' '.$other['last_name']) ?>
    </h4>
  </div>
  <a href="<?= APP_URL ?>/messages" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<div class="card mb-3">
  <div class="card-body" style="max-height:500px;overflow-y:auto;" id="chatBox">
    <?php if (empty($thread)): ?>
      <p class="text-center text-muted py-4">No messages yet. Start the conversation.</p>
    <?php else: ?>
    <?php foreach ($thread as $m): ?>
    <?php $isMine = $m['sender_id'] == $me; ?>
    <div class="d-flex <?= $isMine ? 'justify-content-end' : 'justify-content-start' ?> mb-3">
      <div style="max-width:70%;">
        <div style="background:<?= $isMine ? 'var(--primary)' : '#f0f0f0' ?>;
                    color:<?= $isMine ? '#fff' : '#333' ?>;
                    padding:12px 16px;border-radius:<?= $isMine ? '14px 14px 4px 14px' : '14px 14px 14px 4px' ?>;
                    font-size:.875rem;">
          <?= nl2br(htmlspecialchars($m['body'])) ?>
        </div>
        <div style="font-size:.72rem;color:#aaa;margin-top:4px;text-align:<?= $isMine ? 'right' : 'left' ?>;">
          <?= date('d M H:i', strtotime($m['sent_at'])) ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/messages/send" class="d-flex gap-2">
        <?= $this->csrfField() ?>
      <input type="hidden" name="receiver_id" value="<?= $other['id'] ?>">
      <textarea name="body" class="form-control" rows="2" placeholder="Type a message…" required></textarea>
      <button type="submit" class="btn-primary-custom" style="align-self:flex-end;">
        <i class="ri-send-plane-line"></i>
      </button>
    </form>
  </div>
</div>

<script>
// Scroll to bottom
const box = document.getElementById('chatBox');
box.scrollTop = box.scrollHeight;
</script>
