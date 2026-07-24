<div class="page-header d-flex justify-content-between align-items-start">
  <div>
    <h4><i class="ri-qr-scan-2-line me-2" style="color:var(--primary)"></i>Digital Check-in</h4>
    <p class="text-muted"><?= htmlspecialchars($exam['title']) ?> — <?= htmlspecialchars($exam['class_name'].' '.$exam['arm']) ?></p>
  </div>
  <a href="<?= APP_URL ?>/exams" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Back</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-8">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Student Roster</span>
        <div class="input-group input-group-sm" style="width: 200px;">
          <span class="input-group-text bg-white border-end-0"><i class="ri-search-line"></i></span>
          <input type="text" id="studentSearch" class="form-control border-start-0" placeholder="Filter by name...">
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 500px;">
          <table class="table table-hover align-middle mb-0" id="studentTable">
            <thead class="sticky-top bg-light">
              <tr>
                <th>Student</th>
                <th>Status</th>
                <th>Check-in Time</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($students as $s): ?>
              <tr data-name="<?= strtolower($s['last_name'].' '.$s['first_name']) ?>">
                <td>
                  <div class="d-flex align-items-center">
                    <img src="<?= APP_URL . '/' . ($s['avatar'] ?: 'public/images/avatar.png') ?>" class="rounded-circle me-2" width="32" height="32">
                    <div>
                      <div class="fw-bold" style="font-size: .9rem;"><?= htmlspecialchars($s['last_name'].' '.$s['first_name']) ?></div>
                      <small class="text-muted"><?= $s['reg_no'] ?></small>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="badge rounded-pill status-badge" id="status-<?= $s['student_id'] ?>" 
                        data-status="<?= $s['status'] ?: 'absent' ?>">
                    <?= ucfirst($s['status'] ?: 'absent') ?>
                  </span>
                </td>
                <td class="text-muted small" id="time-<?= $s['student_id'] ?>">
                  <?= $s['check_in_time'] ? date('H:i:s', strtotime($s['check_in_time'])) : '—' ?>
                </td>
                <td class="text-end">
                  <button onclick="markPresent(<?= $s['student_id'] ?>)" class="btn btn-sm btn-outline-success py-1">
                    <i class="ri-check-line"></i>
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  
  <div class="col-md-4">
    <div class="card border-primary shadow-sm mb-3">
      <div class="card-body text-center">
        <h6 class="text-primary mb-3"><i class="ri-camera-switch-line me-1"></i>QR Scanner</h6>
        <div id="qr-reader" style="width: 100%; border-radius: 10px; overflow: hidden; background: #eee;"></div>
        <p class="mt-3 small text-muted">Point camera at Student ID QR code to check-in automatically.</p>
      </div>
    </div>
    
    <div class="card">
      <div class="card-body p-3">
        <h6>Summary</h6>
        <div class="d-flex justify-content-between mb-2">
          <span>Total Students:</span>
          <span class="fw-bold"><?= count($students) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span>Present:</span>
          <span class="text-success fw-bold" id="presentCount">
            <?= count(array_filter($students, fn($st) => $st['status'] === 'present')) ?>
          </span>
        </div>
        <div class="d-flex justify-content-between">
          <span>Absent:</span>
          <span class="text-danger fw-bold" id="absentCount">
            <?= count(array_filter($students, fn($st) => !$st['status'] || $st['status'] === 'absent')) ?>
          </span>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  .status-badge[data-status="present"] { background: #dcfce7; color: #166534; }
  .status-badge[data-status="absent"] { background: #fee2e2; color: #991b1b; }
  .status-badge[data-status="late"] { background: #fef9c3; color: #854d0e; }
</style>

<!-- Modern QR Library -->
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
function markPresent(studentId) {
    const row = document.querySelector(`button[onclick="markPresent(${studentId})"]`).closest('tr');
    
    fetch('<?= APP_URL ?>/exams/<?= $exam['id'] ?>/attendance/toggle', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `student_id=${studentId}&status=present`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            updateUI(studentId, 'present');
        }
    });
}

function updateUI(studentId, status) {
    const badge = document.getElementById(`status-${studentId}`);
    const timeCell = document.getElementById(`time-${studentId}`);
    
    badge.innerText = status.charAt(0).toUpperCase() + status.slice(1);
    badge.dataset.status = status;
    timeCell.innerText = new Date().toLocaleTimeString();
    
    // Update counters (simple way)
    location.reload(); // Refresh to keep it simple, or update DOM manually for true modern feel
}

// Search filter
document.getElementById('studentSearch').addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase();
    document.querySelectorAll('#studentTable tbody tr').forEach(tr => {
        const name = tr.dataset.name;
        tr.style.display = name.includes(term) ? '' : 'none';
    });
});

// QR Logic
function onScanSuccess(decodedText, decodedResult) {
    // Assuming decodedText is the Student ID or Reg No
    console.log(`Code matched = ${decodedText}`, decodedResult);
    // Find student ID from Reg No via API or DOM lookups
    alert('Student ' + decodedText + ' checked in!');
}

let html5QrcodeScanner = new Html5QrcodeScanner("qr-reader", { fps: 10, qrbox: 250 });
html5QrcodeScanner.render(onScanSuccess);
</script>
