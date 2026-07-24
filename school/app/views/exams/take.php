<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($exam['title']) ?> — CBT Exam</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
  :root {
    --primary: <?= $settings['color_primary'] ?? '#546B41' ?>;
    --primary-light: <?= $settings['color_primary'] ?? '#546B41' ?>22;
  }

  * { box-sizing: border-box; }

  body {
    background: #f0f4f8;
    font-family: 'Segoe UI', system-ui, sans-serif;
    height: 100vh;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }

  /* ── Top Bar ── */
  .exam-topbar {
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 24px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
    z-index: 100;
  }

  .exam-title { font-weight: 700; font-size: 1rem; color: #1e293b; }
  .exam-meta  { font-size: .8rem; color: #64748b; }

  .timer-badge {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #fff3f3;
    border: 1.5px solid #fca5a5;
    color: #dc2626;
    padding: 6px 16px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 1rem;
    transition: background .3s;
  }
  .timer-badge.warning { background: #fff7ed; border-color: #fdba74; color: #ea580c; }
  .timer-badge.critical { background: #dc2626; border-color: #dc2626; color: #fff; animation: pulse 1s infinite; }
  @keyframes pulse { 0%,100% { opacity:1 } 50% { opacity:.7 } }

  /* ── Layout ── */
  .exam-body {
    display: flex;
    flex: 1;
    overflow: hidden;
  }

  /* ── Sidebar ── */
  .question-nav {
    width: 220px;
    background: #fff;
    border-right: 1px solid #e2e8f0;
    padding: 20px 16px;
    overflow-y: auto;
    flex-shrink: 0;
  }

  .nav-label {
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: #94a3b8;
    margin-bottom: 12px;
  }

  .q-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 6px;
    margin-bottom: 20px;
  }

  .q-dot {
    aspect-ratio: 1;
    border-radius: 8px;
    border: 2px solid #e2e8f0;
    background: #f8fafc;
    font-size: .75rem;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all .15s;
  }
  .q-dot:hover    { border-color: var(--primary); color: var(--primary); }
  .q-dot.answered { background: var(--primary); border-color: var(--primary); color: #fff; }
  .q-dot.active   { border-color: var(--primary); color: var(--primary); box-shadow: 0 0 0 3px var(--primary-light); }

  .nav-legend { display: flex; flex-direction: column; gap: 6px; }
  .legend-item { display: flex; align-items: center; gap: 8px; font-size: .75rem; color: #64748b; }
  .legend-dot  { width: 12px; height: 12px; border-radius: 4px; }

  /* ── Main Content ── */
  .question-area {
    flex: 1;
    overflow-y: auto;
    padding: 32px;
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .question-card {
    background: #fff;
    border-radius: 20px;
    padding: 32px;
    width: 100%;
    max-width: 720px;
    box-shadow: 0 4px 24px rgba(0,0,0,.06);
  }

  .q-number {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--primary-light);
    color: var(--primary);
    font-size: .75rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 999px;
    margin-bottom: 16px;
  }

  .q-text {
    font-size: 1.1rem;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.6;
    margin-bottom: 24px;
  }

  /* ── Options ── */
  .option-item { margin-bottom: 10px; }

  .option-item input[type="radio"] { display: none; }

  .option-label {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    cursor: pointer;
    transition: all .2s;
    background: #f8fafc;
  }
  .option-label:hover { border-color: var(--primary); background: var(--primary-light); }

  .option-item input:checked + .option-label {
    border-color: var(--primary);
    background: var(--primary-light);
  }
  .option-item input:checked + .option-label .opt-letter {
    background: var(--primary);
    color: #fff;
  }

  .opt-letter {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #475569;
    font-weight: 700;
    font-size: .8rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all .2s;
  }

  .opt-text { font-size: .95rem; color: #334155; }

  /* ── Navigation Buttons ── */
  .q-nav-btns {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 28px;
    width: 100%;
    max-width: 720px;
  }

  .btn-nav {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 10px 22px;
    border-radius: 12px;
    font-weight: 600;
    font-size: .9rem;
    border: 2px solid #e2e8f0;
    background: #fff;
    color: #475569;
    cursor: pointer;
    transition: all .2s;
  }
  .btn-nav:hover:not(:disabled) { border-color: var(--primary); color: var(--primary); }
  .btn-nav:disabled { opacity: .4; cursor: not-allowed; }

  .btn-submit {
    background: var(--primary);
    color: #fff;
    border-color: var(--primary);
    padding: 10px 28px;
  }
  .btn-submit:hover { filter: brightness(1.1); color: #fff; }

  /* ── Progress Bar ── */
  .progress-wrap { width: 100%; max-width: 720px; margin-bottom: 20px; }
  .progress-info { display: flex; justify-content: space-between; font-size: .8rem; color: #64748b; margin-bottom: 6px; }
  .progress { height: 6px; border-radius: 999px; background: #e2e8f0; }
  .progress-bar { background: var(--primary); border-radius: 999px; transition: width .4s; }

  /* ── Submit Modal ── */
  .modal-content { border-radius: 20px; border: none; }
  .modal-header  { border-bottom: 1px solid #f1f5f9; padding: 20px 24px; }
  .modal-footer  { border-top: 1px solid #f1f5f9; padding: 16px 24px; }
</style>
</head>
<body>

<?php
  $total     = count($questions);
  $duration  = (int)$exam['duration'];
?>

<!-- Top Bar -->
<div class="exam-topbar">
  <div>
    <div class="exam-title"><?= htmlspecialchars($exam['title']) ?></div>
    <div class="exam-meta"><?= $total ?> Questions &bull; <?= $duration ?> Minutes</div>
  </div>
  <div class="timer-badge" id="timerBadge">
    <i class="bi bi-clock"></i>
    <span id="timerDisplay"><?= $duration ?>:00</span>
  </div>
</div>

<!-- Body -->
<div class="exam-body">

  <!-- Sidebar: Question Navigator -->
  <aside class="question-nav">
    <div class="nav-label">Questions</div>
    <div class="q-grid" id="qGrid">
      <?php for ($i = 0; $i < $total; $i++): ?>
      <div class="q-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" onclick="goTo(<?= $i ?>)">
        <?= $i + 1 ?>
      </div>
      <?php endfor; ?>
    </div>

    <div class="nav-label">Legend</div>
    <div class="nav-legend">
      <div class="legend-item">
        <div class="legend-dot" style="background:var(--primary)"></div> Answered
      </div>
      <div class="legend-item">
        <div class="legend-dot" style="background:#f8fafc;border:2px solid #e2e8f0"></div> Not answered
      </div>
      <div class="legend-item">
        <div class="legend-dot" style="background:#f8fafc;border:2px solid var(--primary);box-shadow:0 0 0 3px var(--primary-light)"></div> Current
      </div>
    </div>
  </aside>

  <!-- Main Question Area -->
  <main class="question-area">

    <!-- Progress -->
    <div class="progress-wrap">
      <div class="progress-info">
        <span>Progress</span>
        <span id="progressText">0 / <?= $total ?> answered</span>
      </div>
      <div class="progress">
        <div class="progress-bar" id="progressBar" style="width:0%"></div>
      </div>
    </div>

    <!-- Question Card -->
    <div class="question-card">
      <div class="q-number">
        <i class="bi bi-question-circle"></i>
        <span id="qLabel">Question 1 of <?= $total ?></span>
      </div>
      <div class="q-text" id="qText"></div>
      <div id="optionsContainer"></div>
    </div>

    <!-- Prev / Next / Submit -->
    <div class="q-nav-btns">
      <button class="btn-nav" id="btnPrev" onclick="goTo(current - 1)" disabled>
        <i class="bi bi-arrow-left"></i> Previous
      </button>
      <button class="btn-nav" id="btnNext" onclick="goTo(current + 1)">
        Next <i class="bi bi-arrow-right"></i>
      </button>
      <button class="btn-nav btn-submit d-none" id="btnSubmit" data-bs-toggle="modal" data-bs-target="#submitModal">
        <i class="bi bi-send-check"></i> Submit Exam
      </button>
    </div>

  </main>
</div>

<!-- Submit Confirmation Modal -->
<div class="modal fade" id="submitModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Submit Exam?</h5>
      </div>
      <div class="modal-body px-4 py-3">
        <p class="text-muted mb-2">Review your progress before submitting:</p>
        <div class="d-flex gap-3">
          <div class="text-center p-3 rounded-3" style="background:#f0fdf4;flex:1">
            <div class="fw-bold fs-4 text-success" id="modalAnswered">0</div>
            <div class="text-muted" style="font-size:.8rem">Answered</div>
          </div>
          <div class="text-center p-3 rounded-3" style="background:#fff7ed;flex:1">
            <div class="fw-bold fs-4 text-warning" id="modalUnanswered">0</div>
            <div class="text-muted" style="font-size:.8rem">Unanswered</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-light rounded-3" data-bs-dismiss="modal">Continue Exam</button>
        <form method="POST" action="<?= APP_URL ?>/exams/<?= $exam['id'] ?>/submit" id="examForm">
        <?= $this->csrfField() ?>
          <?php foreach ($questions as $q): ?>
          <input type="hidden" name="answers[<?= $q['id'] ?>]" id="hidden_<?= $q['id'] ?>" value="">
          <?php endforeach; ?>
          <button type="submit" class="btn rounded-3 text-white" style="background:var(--primary)">
            <i class="bi bi-send-check me-1"></i> Yes, Submit
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const questions = <?= json_encode(array_values($questions)) ?>;
const answers   = {};   // { questionId: selectedOption }
let current     = 0;

// ── Render question ──────────────────────────────────────
function render(index) {
  const q    = questions[index];
  const opts = ['a','b','c','d'];

  document.getElementById('qLabel').textContent = `Question ${index + 1} of ${questions.length}`;
  document.getElementById('qText').textContent  = q.question;

  const container = document.getElementById('optionsContainer');
  container.innerHTML = opts.map(opt => `
    <div class="option-item">
      <input type="radio" name="opt" id="opt_${opt}" value="${opt}"
             ${answers[q.id] === opt ? 'checked' : ''}>
      <label class="option-label" for="opt_${opt}">
        <div class="opt-letter">${opt.toUpperCase()}</div>
        <div class="opt-text">${q['option_' + opt] ?? ''}</div>
      </label>
    </div>
  `).join('');

  // Listen for selection
  opts.forEach(opt => {
    document.getElementById('opt_' + opt).addEventListener('change', () => {
      answers[q.id] = opt;
      document.getElementById('hidden_' + q.id).value = opt;
      updateGrid();
      updateProgress();
    });
  });

  // Nav buttons
  document.getElementById('btnPrev').disabled = index === 0;
  const isLast = index === questions.length - 1;
  document.getElementById('btnNext').classList.toggle('d-none', isLast);
  document.getElementById('btnSubmit').classList.toggle('d-none', !isLast);

  // Grid highlight
  document.querySelectorAll('.q-dot').forEach(d => d.classList.remove('active'));
  document.querySelector(`.q-dot[data-index="${index}"]`).classList.add('active');

  current = index;
}

function goTo(index) {
  if (index < 0 || index >= questions.length) return;
  render(index);
}

function updateGrid() {
  questions.forEach((q, i) => {
    const dot = document.querySelector(`.q-dot[data-index="${i}"]`);
    dot.classList.toggle('answered', !!answers[q.id]);
  });
}

function updateProgress() {
  const done = Object.keys(answers).length;
  const pct  = Math.round(done / questions.length * 100);
  document.getElementById('progressBar').style.width  = pct + '%';
  document.getElementById('progressText').textContent = `${done} / ${questions.length} answered`;
}

// ── Submit modal stats ───────────────────────────────────
document.getElementById('submitModal').addEventListener('show.bs.modal', () => {
  const done = Object.keys(answers).length;
  document.getElementById('modalAnswered').textContent   = done;
  document.getElementById('modalUnanswered').textContent = questions.length - done;
});

// ── Timer ────────────────────────────────────────────────
let timeLeft = <?= $duration * 60 ?>;
const badge  = document.getElementById('timerBadge');
const display = document.getElementById('timerDisplay');

const countdown = setInterval(() => {
  timeLeft--;
  const m = Math.floor(timeLeft / 60);
  const s = timeLeft % 60;
  display.textContent = `${m}:${s.toString().padStart(2,'0')}`;

  badge.className = 'timer-badge';
  if (timeLeft <= 60)  badge.classList.add('critical');
  else if (timeLeft <= 300) badge.classList.add('warning');

  if (timeLeft <= 0) {
    clearInterval(countdown);
    document.getElementById('examForm').submit();
  }
}, 1000);

// ── Anti-cheating ────────────────────────────────────────
document.addEventListener('copy',        e => e.preventDefault());
document.addEventListener('cut',         e => e.preventDefault());
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('keydown', e => {
  if ((e.ctrlKey || e.metaKey) && ['c','v','u','s','a'].includes(e.key.toLowerCase())) e.preventDefault();
  if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I')) e.preventDefault();
});

let violations = 0;
document.addEventListener('visibilitychange', () => {
  if (!document.hidden) return;
  violations++;
  if (violations >= 3) {
    clearInterval(countdown);
    document.getElementById('examForm').submit();
  } else {
    alert(`Warning ${violations}/3: Do not leave this tab.`);
  }
});

function enterFullscreen() {
  const el = document.documentElement;
  (el.requestFullscreen || el.webkitRequestFullscreen || (() => {})).call(el);
}
enterFullscreen();
document.addEventListener('fullscreenchange', () => {
  if (document.fullscreenElement) return;
  violations++;
  if (violations >= 3) { clearInterval(countdown); document.getElementById('examForm').submit(); }
  else { alert(`Warning ${violations}/3: Stay in fullscreen.`); enterFullscreen(); }
});

// ── Init ─────────────────────────────────────────────────
render(0);
</script>
</body>
</html>
