<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>

<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-qr-code-line me-2" style="color:var(--primary)"></i>QR Check-In</h4>
    <p><?= htmlspecialchars($session['class_name'] . ' ' . $session['arm']) ?> — <?= date('d M Y', strtotime($session['date'])) ?></p>
  </div>
  <a href="<?= APP_URL ?>/attendance?class_id=<?= $session['class_id'] ?>&date=<?= $session['date'] ?>" class="btn btn-outline-secondary">
    <i class="ri-arrow-left-line me-1"></i>Back to Attendance
  </a>
</div>

<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card text-center">
      <div class="card-body p-5">
        <div id="qrcode" class="d-flex justify-content-center mb-4"></div>
        <p class="text-muted small mb-1">Students scan this with their phone camera to check themselves in.</p>
        <p class="fw-bold" id="countdown" style="font-size:1.1rem;"></p>
        <div class="d-flex justify-content-center gap-4 mt-3">
          <div>
            <div class="fw-bold" style="font-size:1.5rem;color:var(--primary);" id="checkedInCount"><?= $checkedIn ?></div>
            <div class="text-muted small">Checked In</div>
          </div>
          <div>
            <div class="fw-bold" style="font-size:1.5rem;"><?= $total ?></div>
            <div class="text-muted small">Total Students</div>
          </div>
        </div>
        <form method="POST" action="<?= APP_URL ?>/attendance/qr/generate" class="mt-4">
          <?= $this->csrfField() ?>
          <input type="hidden" name="class_id" value="<?= $session['class_id'] ?>">
          <input type="hidden" name="date" value="<?= $session['date'] ?>">
          <button type="submit" class="btn btn-outline-primary"><i class="ri-refresh-line me-1"></i>Generate New Code</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
new QRCode(document.getElementById('qrcode'), {
  text: <?= json_encode($scanUrl) ?>,
  width: 260,
  height: 260,
  correctLevel: QRCode.CorrectLevel.M
});

const expiresAt = new Date(<?= json_encode($session['expires_at']) ?>.replace(' ', 'T')).getTime();
const countdownEl = document.getElementById('countdown');
function tick() {
  const remaining = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
  if (remaining <= 0) {
    countdownEl.textContent = 'This code has expired — generate a new one.';
    countdownEl.classList.add('text-danger');
    clearInterval(timer);
    return;
  }
  const m = Math.floor(remaining / 60), s = remaining % 60;
  countdownEl.textContent = `Expires in ${m}:${s.toString().padStart(2, '0')}`;
}
tick();
const timer = setInterval(tick, 1000);

// Poll the checked-in count every 5s so the teacher sees it update live.
setInterval(() => {
  fetch(<?= json_encode(APP_URL . '/api/attendance-qr-count/' . $session['id']) ?>)
    .then(r => r.ok ? r.json() : null)
    .then(data => { if (data) document.getElementById('checkedInCount').textContent = data.checked_in; })
    .catch(() => {});
}, 5000);
</script>
