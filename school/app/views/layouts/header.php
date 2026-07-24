<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></title>

<!-- Bootstrap 5 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<!-- htmx: boosts sidebar navigation to swap #main only, instead of a full page reload -->
<script src="https://cdn.jsdelivr.net/npm/htmx.org@1.9.12"></script>
<!-- Master Stylesheet -->
<link rel="stylesheet" href="<?= APP_URL ?>/public/css/style.css">

<?php
if (!function_exists('_amrHexDarken')) {
    function _amrHexDarken(string $hex, float $f): string {
        $hex = ltrim($hex, '#');
        return sprintf('#%02x%02x%02x',
            max(0, (int)(hexdec(substr($hex, 0, 2)) * $f)),
            max(0, (int)(hexdec(substr($hex, 2, 2)) * $f)),
            max(0, (int)(hexdec(substr($hex, 4, 2)) * $f))
        );
    }
    function _amrHexRgba(string $hex, float $a): string {
        $hex = ltrim($hex, '#');
        return sprintf('rgba(%d,%d,%d,%.2f)',
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
            $a
        );
    }
    /**
     * Darkens a hex color to a target lightness (HSL), keeping hue/saturation
     * so different brand colors stay visually distinct even at low lightness —
     * unlike naive RGB multiplication, which crushes every hue to near-black.
     */
    function _amrHexToShade(string $hex, float $targetL, float $maxS = 0.45): string {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $max = max($r, $g, $b); $min = min($r, $g, $b);
        $h = 0.0; $s = 0.0;
        $d = $max - $min;
        if ($d > 0) {
            $s = $d / (1 - abs(2 * (($max + $min) / 2) - 1));
            switch ($max) {
                case $r: $h = fmod((($g - $b) / $d), 6); break;
                case $g: $h = (($b - $r) / $d) + 2; break;
                default: $h = (($r - $g) / $d) + 4;
            }
            $h *= 60;
            if ($h < 0) $h += 360;
        }
        $s = min($s, $maxS);

        // HSL -> RGB at the target lightness
        $c = (1 - abs(2 * $targetL - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $targetL - $c / 2;
        [$r1, $g1, $b1] = match (true) {
            $h < 60  => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default  => [$c, 0, $x],
        };
        return sprintf('#%02x%02x%02x',
            (int)round(($r1 + $m) * 255),
            (int)round(($g1 + $m) * 255),
            (int)round(($b1 + $m) * 255)
        );
    }
}
$_pc = preg_match('/^#[0-9a-fA-F]{6}$/', $settings['color_primary'] ?? '') ? $settings['color_primary'] : '#546B41';
$_mc = preg_match('/^#[0-9a-fA-F]{6}$/', $settings['color_maroon']  ?? '') ? $settings['color_maroon']  : '#800000';
$_rc = preg_match('/^#[0-9a-fA-F]{6}$/', $settings['color_red']     ?? '') ? $settings['color_red']     : '#DC2626';
$_wc = preg_match('/^#[0-9a-fA-F]{6}$/', $settings['color_white']   ?? '') ? $settings['color_white']   : '#ffffff';
?>
<style>
  :root {
    --primary:       <?= $_pc ?>;
    --primary-dark:  <?= _amrHexDarken($_pc, 0.72) ?>;
    --primary-light: <?= _amrHexRgba($_pc, 0.12) ?>;
    --primary-glow:  <?= _amrHexRgba($_pc, 0.30) ?>;
    --maroon:        <?= $_mc ?>;
    --maroon-light:  <?= _amrHexRgba($_mc, 0.12) ?>;
    --red:           <?= $_rc ?>;
    --white:         <?= $_wc ?>;
    --sidebar-bg:    <?= _amrHexToShade($_pc, 0.16) ?>;
    --sidebar-bg-2:  <?= _amrHexToShade($_pc, 0.11) ?>;
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
    }
  }
</style>
<script>
  // Apply theme before first paint to eliminate FOUC
  (function() {
    var userTheme = '<?= $_SESSION['user']['theme'] ?? '' ?>';
    var stored = localStorage.getItem('theme');
    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    // Logged in with explicit preference: use it. Otherwise fall back to localStorage / OS.
    var isDark = userTheme === 'dark' ? true : (userTheme === 'light' ? false : (stored === 'dark' || (!stored && prefersDark)));
    if (isDark) {
      document.documentElement.classList.add('dark-theme');
      document.body && document.body.classList.add('dark-theme');
    }
    // Ensure body also gets the class once DOM exists
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function() {
        if (document.documentElement.classList.contains('dark-theme')) {
          document.body.classList.add('dark-theme');
        }
      });
    }
  })();
</script>
<meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
</head>
<body>

<!-- ============================================================
     PAGE-LOAD SKELETON OVERLAY
     Shows on every page navigation, hides when page is ready.
============================================================ -->
<div id="page-loader">
  <!-- Animated top progress bar -->
  <div class="sk-progress-bar"></div>

  <!-- Fake Sidebar -->
  <div class="sk-sidebar">
    <div class="sk-brand">
      <div class="sk-brand-logo"></div>
      <div class="sk-brand-text">
        <div class="sk-nav-label" style="width:80%;"></div>
        <div class="sk-nav-label" style="width:50%; margin-top:4px; opacity:.6;"></div>
      </div>
    </div>
    <div class="sk-nav-section"></div>
    <div class="sk-nav-item"></div>
    <div class="sk-nav-section"></div>
    <div class="sk-nav-item"></div>
    <div class="sk-nav-item" style="opacity:.7;"></div>
    <div class="sk-nav-item" style="opacity:.5;"></div>
    <div class="sk-nav-section"></div>
    <div class="sk-nav-item"></div>
    <div class="sk-nav-item" style="opacity:.7;"></div>
    <div class="sk-nav-section"></div>
    <div class="sk-nav-item"></div>
    <div class="sk-nav-item" style="opacity:.6;"></div>
    <div class="sk-nav-item" style="opacity:.4;"></div>
  </div>

  <!-- Fake Topbar -->
  <div class="sk-topbar">
    <div class="skeleton-block sk-topbar-title"></div>
    <div class="sk-topbar-spacer"></div>
    <div class="skeleton-block sk-topbar-title" style="width:100px;"></div>
    <div class="skeleton-block sk-topbar-avatar"></div>
  </div>

  <!-- Fake Main Content -->
  <div class="sk-main">
    <div class="skeleton-block sk-page-header"></div>

    <!-- Stat cards -->
    <div class="sk-cards">
      <div class="skeleton-block sk-card"></div>
      <div class="skeleton-block sk-card"></div>
      <div class="skeleton-block sk-card"></div>
      <div class="skeleton-block sk-card"></div>
    </div>

    <!-- Table / Content block -->
    <div class="sk-table">
      <div class="skeleton-block sk-table-head"></div>
      <div class="skeleton-block sk-table-row" style="width:95%;"></div>
      <div class="skeleton-block sk-table-row" style="width:88%;"></div>
      <div class="skeleton-block sk-table-row" style="width:92%;"></div>
      <div class="skeleton-block sk-table-row" style="width:85%;"></div>
      <div class="skeleton-block sk-table-row" style="width:90%;"></div>
      <div class="skeleton-block sk-table-row" style="width:78%;"></div>
      <div class="skeleton-block sk-table-row" style="width:93%;"></div>
      <div class="skeleton-block sk-table-row" style="width:87%;"></div>
    </div>
  </div>
</div>

<!-- Slim top progress bar for boosted sidebar navigation (sidebar itself never reloads) -->
<div id="htmx-progress-bar"></div>

<?php if (\middleware\Auth::check()): ?>
<?php
$user      = \middleware\Auth::user();
$userRoles = $user['roles'] ?? [$user['role'] ?? 'guest'];
$uri       = $_SERVER['REQUEST_URI'];
$active    = fn(string $path) => str_contains($uri, $path) ? 'active' : '';
$navSections = \Database::connect()->query("SELECT id, name FROM sections ORDER BY id")->fetchAll();
$currentSid = \middleware\Auth::sectionId();
if ($currentSid) {
  $navSections = array_filter($navSections, fn($s) => (int)$s['id'] === $currentSid);
}

// Inclusive teacher check
$isCM      = \middleware\Auth::isClassMaster() && !$gate->anyRole('proprietor');
$isTeacher = !$gate->anyRole('proprietor') && ($gate->anyRole('teacher', 'vice_principal') || $isCM);
?>

<!-- Sidebar -->
<nav id="sidebar">
  <div class="brand">
    <div class="brand-logo">
      <?php if (!empty($settings['school_logo'])): ?>
        <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" alt="logo">
      <?php else: ?>
        <i class="ri-school-line" style="color:var(--primary);font-size:1.3rem;"></i>
      <?php endif; ?>
    </div>
    <div class="brand-text">
      <h6>
        <?= htmlspecialchars($settings['school_name'] ?? 'School') ?>
        <?php if ($userRoles[0] === 'proprietor'): ?>
          <i class="ri-vip-crown-2-fill ms-1" style="color:#f59e0b;font-size:.9rem;" title="School Owner"></i>
        <?php endif; ?>
      </h6>
      <small>
        <?php
        $roleLabel = match($userRoles[0]) {
            'proprietor' => 'School Owner',
            'super_admin' => 'System Admin',
            'head_master' => 'Head Master',
            default => ucfirst(str_replace('_', ' ', $userRoles[0])),
        };
        echo $roleLabel;
        ?>
        <?php
        $brandSid = \middleware\Auth::sectionId();
        if ($brandSid):
          $secStmt = \Database::connect()->prepare("SELECT name FROM sections WHERE id=?");
          $secStmt->execute([$brandSid]);
          $secLabel = $secStmt->fetchColumn();
          if ($secLabel) echo ' &bull; ' . htmlspecialchars($secLabel);
        endif;
        ?>
      </small>
      <div style="font-size:.65rem;color:#999;line-height:1.3;margin-top:2px;">
        <?= htmlspecialchars($settings['school_address'] ?? '') ?>
        <?php if (!empty($settings['school_phone'])): ?><br><?= htmlspecialchars($settings['school_phone']) ?><?php endif; ?>
      </div>
    </div>
  </div>

  <ul class="nav-menu" role="tree" aria-label="Main navigation"
      hx-boost="true" hx-target="#main" hx-select="#main" hx-swap="outerHTML" hx-push-url="true">
    <li class="nav-section">Main</li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/dashboard" class="nav-link-item <?= $active('dashboard') ?>" title="Dashboard">
        <i class="ri-dashboard-line"></i><span class="nav-label">Dashboard</span>
      </a>
    </li>


    <?php if ($gate->anyRole('super_admin','principal','head_master','vice_principal')): ?>
    <li class="nav-section">Academic</li>

    <!-- Students -->
    <li class="nav-item <?= str_contains($uri,'/students') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/students') ? 'parent-active' : '' ?>" title="Students" onclick="toggleNav(this)">
        <i class="ri-group-line"></i><span class="nav-label">Students</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/students" class="nav-link-item <?= $uri===APP_URL.'/students'||$uri==='/school/students'?'active':'' ?>"><span class="nav-label">All Students</span></a></li>
        <li><a href="<?= APP_URL ?>/students/create" class="nav-link-item <?= $active('/students/create') ?>"><span class="nav-label">Add Student</span></a></li>
        <?php foreach ($navSections as $navSec): ?>
        <li><a href="<?= APP_URL ?>/students?section=<?= $navSec['id'] ?>" class="nav-link-item"><span class="nav-label"><?= htmlspecialchars($navSec['name']) ?> Students</span></a></li>
        <?php endforeach; ?>
        <?php if ($gate->anyRole('super_admin','principal','head_master','accountant')): ?>
        <li><a href="<?= APP_URL ?>/parents" class="nav-link-item <?= $active('/parents') ?>"><span class="nav-label">Parents / Guardians</span></a></li>
        <li><a href="<?= APP_URL ?>/parents/create" class="nav-link-item <?= $active('/parents/create') ?>"><span class="nav-label">Register Parent</span></a></li>
        <?php endif; ?>
        <?php if ($gate->anyRole('super_admin','principal','head_master')): ?>
        <li><a href="<?= APP_URL ?>/alumni" class="nav-link-item <?= $active('/alumni') ?>"><span class="nav-label">Alumni</span></a></li>
        <?php endif; ?>
      </ul>
    </li>

    <!-- Teachers -->
    <li class="nav-item <?= str_contains($uri,'/teachers') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/teachers') ? 'parent-active' : '' ?>" title="Teachers" onclick="toggleNav(this)">
        <i class="ri-user-star-line"></i><span class="nav-label">Teachers</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/teachers" class="nav-link-item <?= $active('/teachers') ?>"><span class="nav-label">All Teachers</span></a></li>
        <li><a href="<?= APP_URL ?>/teachers/create" class="nav-link-item <?= $active('/teachers/create') ?>"><span class="nav-label">Add Teacher</span></a></li>
        <?php foreach ($navSections as $navSec): ?>
        <li><a href="<?= APP_URL ?>/teachers?section=<?= $navSec['id'] ?>" class="nav-link-item"><span class="nav-label"><?= htmlspecialchars($navSec['name']) ?> Teachers</span></a></li>
        <?php endforeach; ?>
      </ul>
    </li>

    <!-- Library -->
    <li class="nav-item <?= str_contains($uri,'/library') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/library') ? 'parent-active' : '' ?>" title="Library" onclick="toggleNav(this)">
        <i class="ri-book-2-line"></i><span class="nav-label">Library</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/library" class="nav-link-item"><span class="nav-label">Book Inventory</span></a></li>
        <li><a href="<?= APP_URL ?>/library/borrows" class="nav-link-item <?= $active('/library/borrows') ?>"><span class="nav-label">Borrow Records</span></a></li>
      </ul>
    </li>

    <li class="nav-item">
      <a href="<?= APP_URL ?>/transport" class="nav-link-item <?= $active('/transport') ?>" title="Transport">
        <i class="ri-bus-line"></i><span class="nav-label">Transport</span>
      </a>
    </li>
    <?php endif; ?>

    <?php if ($isTeacher): ?>
    <li class="nav-section">Subject Teaching</li>

    <li class="nav-item <?= str_contains($uri,'/results') && !str_contains($uri,'/my-class') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/results') && !str_contains($uri,'/my-class') ? 'parent-active' : '' ?>" title="Results Entry" onclick="toggleNav(this)">
        <i class="ri-bar-chart-line"></i><span class="nav-label">Results Entry</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/results" class="nav-link-item <?= $uri===APP_URL.'/results' ? 'active' : '' ?>"><span class="nav-label">Enter Scores</span></a></li>
      </ul>
    </li>

    <li class="nav-item <?= str_contains($uri,'/assignments') && !str_contains($uri,'/my-class') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/assignments') && !str_contains($uri,'/my-class') ? 'parent-active' : '' ?>" title="My Assignments" onclick="toggleNav(this)">
        <i class="ri-file-list-line"></i><span class="nav-label">My Assignments</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/assignments" class="nav-link-item <?= $uri===APP_URL.'/assignments' ? 'active' : '' ?>"><span class="nav-label">View All</span></a></li>
        <li><a href="<?= APP_URL ?>/assignments/create" class="nav-link-item <?= $uri===APP_URL.'/assignments/create' ? 'active' : '' ?>"><span class="nav-label">New Assignment</span></a></li>
      </ul>
    </li>

    <li class="nav-item <?= str_contains($uri,'/exams') && !str_contains($uri,'/my-class') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/exams') && !str_contains($uri,'/my-class') ? 'parent-active' : '' ?>" title="Subject Exams" onclick="toggleNav(this)">
        <i class="ri-pencil-ruler-line"></i><span class="nav-label">Subject Exams</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/exams" class="nav-link-item <?= $uri===APP_URL.'/exams' ? 'active' : '' ?>"><span class="nav-label">Manage Exams</span></a></li>
        <li><a href="<?= APP_URL ?>/exams/create" class="nav-link-item <?= $uri===APP_URL.'/exams/create' ? 'active' : '' ?>"><span class="nav-label">New Exam</span></a></li>
        <li><a href="<?= APP_URL ?>/question-bank" class="nav-link-item"><span class="nav-label">Question Bank</span></a></li>
        <li><a href="<?= APP_URL ?>/exam-schedule" class="nav-link-item"><span class="nav-label">Exam Schedule</span></a></li>
      </ul>
    </li>

    <li class="nav-item"><a href="<?= APP_URL ?>/attendance" class="nav-link-item <?= $uri===APP_URL.'/attendance' ? 'active' : '' ?>" title="Daily Attendance"><i class="ri-checkbox-circle-line"></i><span class="nav-label">Daily Attendance</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/timetable"  class="nav-link-item <?= $uri===APP_URL.'/timetable' ? 'active' : '' ?>"  title="My Schedule"><i class="ri-calendar-schedule-line"></i><span class="nav-label">My Schedule</span></a></li>
    <?php endif; ?>

    <?php if ($isCM): ?>
    <li class="nav-section" style="color:var(--primary); font-weight:800; border-top:1px solid color-mix(in srgb, var(--primary) 10%, transparent); padding-top:12px; margin-top:8px;">Class Management</li>
    <li class="nav-item <?= str_contains($uri,'/my-class') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/my-class') ? 'parent-active' : '' ?>" title="Class Master" onclick="toggleNav(this)">
        <i class="ri-user-star-line"></i><span class="nav-label">Management Portal</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/my-class"              class="nav-link-item <?= $uri===APP_URL.'/my-class' || rtrim($uri,'/')===APP_URL.'/my-class' ? 'active' : '' ?>"><span class="nav-label"><i class="ri-dashboard-line me-1"></i>Class Dashboard</span></a></li>
        <li><a href="<?= APP_URL ?>/my-class/students"     class="nav-link-item <?= str_contains($uri,'/my-class/students')    ? 'active' : '' ?>"><span class="nav-label"><i class="ri-group-line me-1"></i>Student List</span></a></li>
        <li><a href="<?= APP_URL ?>/my-class/attendance"   class="nav-link-item <?= str_contains($uri,'/my-class/attendance')  ? 'active' : '' ?>"><span class="nav-label"><i class="ri-checkbox-circle-line me-1"></i>Daily Register</span></a></li>
        <li><a href="<?= APP_URL ?>/my-class/results"      class="nav-link-item <?= str_contains($uri,'/my-class/results')     ? 'active' : '' ?>"><span class="nav-label"><i class="ri-bar-chart-line me-1"></i>Result BroadSheet</span></a></li>
        <li><a href="<?= APP_URL ?>/my-class/assignments"  class="nav-link-item <?= str_contains($uri,'/my-class/assignments') ? 'active' : '' ?>"><span class="nav-label"><i class="ri-file-list-line me-1"></i>Assignment Tracker</span></a></li>
        <li><a href="<?= APP_URL ?>/my-class/timetable"    class="nav-link-item <?= str_contains($uri,'/my-class/timetable')   ? 'active' : '' ?>"><span class="nav-label"><i class="ri-calendar-schedule-line me-1"></i>Class Schedule</span></a></li>
        <li><a href="<?= APP_URL ?>/my-class/exams"        class="nav-link-item <?= str_contains($uri,'/my-class/exams')       ? 'active' : '' ?>" style="color:var(--primary);font-weight:600;"><span class="nav-label"><i class="ri-send-plane-line me-1"></i>Finalize Exams</span></a></li>
        <li><a href="<?= APP_URL ?>/my-class/export-students" class="nav-link-item" hx-boost="false"><span class="nav-label"><i class="ri-download-line me-1"></i>Export Student Data</span></a></li>
      </ul>
    </li>
    <?php endif; ?>

    <?php if ($gate->anyRole('exams_officer')): ?>
    <li class="nav-section">Exams</li>
    <li class="nav-item <?= str_contains($uri,'/exams') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/exams') ? 'parent-active' : '' ?>" title="CBT Exams" onclick="toggleNav(this)">
        <i class="ri-pencil-ruler-line"></i><span class="nav-label">CBT Exams</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/exams"          class="nav-link-item"><span class="nav-label">Manage Exams</span></a></li>
        <li><a href="<?= APP_URL ?>/exams/create"   class="nav-link-item"><span class="nav-label">Create Exam</span></a></li>
        <?php foreach ($navSections as $navSec): ?>
        <li><a href="<?= APP_URL ?>/exams?section=<?= $navSec['id'] ?>" class="nav-link-item"><span class="nav-label"><?= htmlspecialchars($navSec['name']) ?> Exams</span></a></li>
        <?php endforeach; ?>
      </ul>
    </li>
    <li class="nav-item"><a href="<?= APP_URL ?>/results"  class="nav-link-item <?= $active('/results') ?>"  title="Results"><i class="ri-bar-chart-line"></i><span class="nav-label">Results</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/reports"  class="nav-link-item <?= $active('/reports') ?>"  title="Reports"><i class="ri-file-chart-line"></i><span class="nav-label">Reports</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/affective" class="nav-link-item <?= $active('/affective') ?>" title="Affective & Psychomotor"><i class="ri-heart-pulse-line"></i><span class="nav-label">Affective Scores</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/transcripts" class="nav-link-item <?= $active('/transcripts') ?>" title="Transcripts"><i class="ri-file-text-line"></i><span class="nav-label">Transcripts</span></a></li>
    <?php endif; ?>

    <?php if ($gate->anyRole('super_admin', 'principal', 'head_master', 'accountant')): ?>
    <li class="nav-section">Finance</li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/finance/dashboard" class="nav-link-item <?= $active('/finance/dashboard') ?>" title="Finance Dashboard">
        <i class="ri-funds-line"></i><span class="nav-label">Dashboard</span>
      </a>
    </li>
    <li class="nav-item <?= str_contains($uri,'/finance/fees') || $uri===APP_URL.'/finance' || str_contains($uri,'/finance/debtors') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/finance/fees') || $uri===APP_URL.'/finance' || str_contains($uri,'/finance/debtors') ? 'parent-active' : '' ?>" title="Fees & Payments" onclick="toggleNav(this)">
        <i class="ri-bank-card-line"></i><span class="nav-label">Fees & Payments</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/finance" class="nav-link-item <?= $active('/finance') && !$active('/finance/fees') && !$active('/finance/dashboard') && !$active('/finance/salaries') && !$active('/finance/expenses') && !$active('/finance/journal') ? 'active' : '' ?>">Overview</a></li>
        <li><a href="<?= APP_URL ?>/finance/fees" class="nav-link-item <?= $active('/finance/fees') ?>">Fee Structures</a></li>
        <li><a href="<?= APP_URL ?>/finance/debtors" class="nav-link-item <?= $active('/finance/debtors') ?>">Debtors</a></li>
      </ul>
    </li>
    <li class="nav-item"><a href="<?= APP_URL ?>/finance/salaries" class="nav-link-item <?= $active('/finance/salaries') ?>" title="Salaries"><i class="ri-money-dollar-circle-line"></i><span class="nav-label">Salaries</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/finance/expenses" class="nav-link-item <?= $active('/finance/expenses') ?>" title="Expenses"><i class="ri-shopping-cart-line"></i><span class="nav-label">Expenses</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/finance/journal" class="nav-link-item <?= $active('/finance/journal') ?>" title="Journal"><i class="ri-book-open-line"></i><span class="nav-label">Journal</span></a></li>
    <?php endif; ?>

    <?php if (!$gate->anyRole('proprietor') && $gate->anyRole('student')): ?>
    <li class="nav-section">My Portal</li>
    <li class="nav-item"><a href="<?= APP_URL ?>/results"     class="nav-link-item <?= $active('/results') ?>"     title="Results"><i class="ri-bar-chart-line"></i><span class="nav-label">My Results</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/results/gpa/<?= htmlspecialchars($user['student_id'] ?? 0) ?>" class="nav-link-item" title="GPA"><i class="ri-line-chart-line"></i><span class="nav-label">My GPA</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/attendance"  class="nav-link-item <?= $active('/attendance') ?>"  title="Attendance"><i class="ri-checkbox-circle-line"></i><span class="nav-label">My Attendance</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/assignments" class="nav-link-item <?= $active('/assignments') ?>" title="Assignments"><i class="ri-file-list-line"></i><span class="nav-label">Assignments</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/timetable"   class="nav-link-item <?= $active('/timetable') ?>"   title="Timetable"><i class="ri-calendar-schedule-line"></i><span class="nav-label">Timetable</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/exams"       class="nav-link-item <?= $active('/exams') ?>"       title="CBT Exams"><i class="ri-pencil-ruler-line"></i><span class="nav-label">CBT Exams</span></a></li>
    <?php endif; ?>

    <?php if (!$gate->anyRole('proprietor') && $gate->anyRole('parent')): ?>
    <li class="nav-section">My Children</li>
    <li class="nav-item"><a href="<?= APP_URL ?>/dashboard" class="nav-link-item <?= $active('dashboard') ?>" title="Overview"><i class="ri-parent-line"></i><span class="nav-label">Overview</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/payment"   class="nav-link-item <?= $active('/payment') ?>"   title="Payments"><i class="ri-bank-card-line"></i><span class="nav-label">Payments</span></a></li>
    <?php endif; ?>

    <li class="nav-section">General</li>
    <li class="nav-item"><a href="<?= APP_URL ?>/holidays" class="nav-link-item <?= $active('/holidays') ?>" title="Calendar"><i class="ri-calendar-event-line"></i><span class="nav-label">Calendar</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/messages"      class="nav-link-item <?= $active('/messages') ?>"      title="Messages"><i class="ri-message-3-line"></i><span class="nav-label">Messages</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/notifications" class="nav-link-item <?= $active('/notifications') ?>" title="Notifications"><i class="ri-notification-3-line"></i><span class="nav-label">Notifications</span></a></li>

    <?php if ($gate->anyRole('super_admin', 'principal', 'head_master', 'proprietor')): ?>
    <li class="nav-section">System</li>
    <li class="nav-item <?= str_contains($uri,'/settings') ? 'open' : '' ?>">
      <span class="nav-link-item <?= str_contains($uri,'/settings') ? 'parent-active' : '' ?>" title="Settings" onclick="toggleNav(this)">
        <i class="ri-settings-3-line"></i><span class="nav-label">Settings</span><i class="ri-arrow-right-s-line nav-arrow"></i>
      </span>
      <ul class="nav-sub">
        <li><a href="<?= APP_URL ?>/settings?tab=school"        class="nav-link-item"><span class="nav-label">School Info</span></a></li>
        <li><a href="<?= APP_URL ?>/settings?tab=academic"      class="nav-link-item"><span class="nav-label">Academic</span></a></li>
        <li><a href="<?= APP_URL ?>/settings?tab=grading"       class="nav-link-item"><span class="nav-label">Grading Scale</span></a></li>
        <li><a href="<?= APP_URL ?>/settings?tab=sessions"      class="nav-link-item"><span class="nav-label">Sessions & Terms</span></a></li>
        <?php if ($gate->anyRole('super_admin', 'proprietor')): ?>
        <li><a href="<?= APP_URL ?>/settings?tab=notifications" class="nav-link-item"><span class="nav-label">Notifications</span></a></li>
        <li><a href="<?= APP_URL ?>/settings/roles"             class="nav-link-item <?= $active('/settings/roles') ?>"><span class="nav-label">Roles & Vacancies</span></a></li>
        <li><a href="<?= APP_URL ?>/settings/activities"        class="nav-link-item <?= $active('/settings/activities') ?>"><span class="nav-label">Activities</span></a></li>
        <li><a href="<?= APP_URL ?>/settings/sections"          class="nav-link-item <?= $active('/settings/sections') ?>"><span class="nav-label">Sections</span></a></li>
        <li><a href="<?= APP_URL ?>/settings/login-activity"    class="nav-link-item <?= $active('/settings/login-activity') ?>"><span class="nav-label">Login Activity</span></a></li>
        <li><a href="<?= APP_URL ?>/settings/notification-templates" class="nav-link-item <?= $active('/settings/notification-templates') ?>"><span class="nav-label">Notification Templates</span></a></li>
        <li><a href="<?= APP_URL ?>/settings?tab=system"        class="nav-link-item"><span class="nav-label">System Prefs</span></a></li>
        <li><a href="<?= APP_URL ?>/external-exams"           class="nav-link-item <?= $active('/external-exams') ?>"><span class="nav-label">External Exam Types</span></a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>
    <?php if ($gate->anyRole('super_admin', 'proprietor')): ?>
    <li class="nav-item"><a href="<?= APP_URL ?>/users"         class="nav-link-item <?= $active('/users') ?>"         title="Users & Roles"><i class="ri-shield-user-line"></i><span class="nav-label">Users & Roles</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/registrations" class="nav-link-item <?= $active('/registrations') ?>" title="Registrations"><i class="ri-user-received-line"></i><span class="nav-label">Registrations</span></a></li>
    <li class="nav-item"><a href="<?= APP_URL ?>/emails"        class="nav-link-item <?= str_contains($uri,'/emails') ? 'active' : '' ?>" title="Email Center"><i class="ri-mail-send-line"></i><span class="nav-label">Email Center</span></a></li>
    <?php endif; ?>

    <li class="nav-item" style="margin-top:8px;border-top:1px solid rgba(255,255,255,.08);padding-top:8px;">
      <a href="<?= APP_URL ?>/logout" class="nav-link-item" title="Logout" style="color:rgba(255,120,120,.8);" hx-boost="false">
        <i class="ri-logout-box-line"></i><span class="nav-label">Logout</span>
      </a>
    </li>
  </ul>
</nav>

<!-- Topbar -->
<header id="topbar">
  <button id="toggle-sidebar"><i class="ri-menu-line"></i></button>
  
  <div class="d-flex align-items-center gap-3">
    <div style="font-size:.85rem;color:#888;" class="d-none d-md-block">
      <?= date('l, d M Y') ?>
      <?php if (!empty($settings['sport_day']) && date('l') === $settings['sport_day']): ?>
        <span class="badge ms-2" style="background:var(--primary);font-size:.7rem;"><i class="ri-run-line"></i> Sport Day</span>
      <?php endif; ?>
      <?php
      // Show active academic term so staff always know which term they are working in
      static $activeTermLabel = null;
      if ($activeTermLabel === null) {
          $termStmt = \Database::connect()->query(
              "SELECT t.name AS term, a.name AS session
               FROM terms t
               JOIN academic_sessions a ON a.id = t.session_id
               WHERE t.is_active = 1
               LIMIT 1"
          );
          $activeTerm = $termStmt ? $termStmt->fetch() : false;
          $activeTermLabel = $activeTerm
              ? htmlspecialchars($activeTerm['session'] . ' — ' . $activeTerm['term'] . ' Term')
              : null;
      }
      if ($activeTermLabel): ?>
        <span class="badge ms-2" style="background:var(--primary-light);color:var(--primary);border:1px solid var(--primary);font-size:.7rem;font-weight:600;">
          <i class="ri-calendar-check-line me-1"></i><?= $activeTermLabel ?>
        </span>
      <?php elseif ($gate->anyRole('super_admin','principal','head_master','proprietor')): ?>
        <a href="<?= APP_URL ?>/settings?tab=sessions" class="badge ms-2 text-decoration-none"
           style="background:#fff3cd;color:#856404;border:1px solid #ffc107;font-size:.7rem;"
           title="No active term set">
          <i class="ri-alert-line me-1"></i>No active term
        </a>
      <?php endif; ?>
    </div>

    <?php
    $showSwitcher = $gate->anyRole('super_admin', 'proprietor');
    $assignedSections = $user['role_sections'] ?? [];
    if (count($assignedSections) > 1) $showSwitcher = true;
    if ($showSwitcher):
    ?>
    <div class="section-switcher ms-2">
      <form action="<?= APP_URL ?>/set-section" method="POST" id="sectionSwitcherForm" class="d-flex align-items-center">
        <?= $this->csrfField() ?>
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-white border-end-0 text-muted" style="font-size:.75rem;"><i class="ri-filter-3-line"></i></span>
          <select name="section_id" class="form-select border-start-0" style="font-size:.75rem; font-weight:600; min-width:140px;" onchange="document.getElementById('sectionSwitcherForm').submit()">
            <?php if ($gate->anyRole('super_admin', 'proprietor')): ?>
            <option value="0">All Sections</option>
            <?php endif; ?>
            <?php
            $sections = $gate->anyRole('super_admin', 'proprietor')
                ? \Database::connect()->query("SELECT id, name FROM sections")->fetchAll()
                : $assignedSections;
            $currentSid = \middleware\Auth::sectionId();
            foreach ($sections as $sec): ?>
              <option value="<?= (int)($sec['section_id'] ?? $sec['id']) ?>" <?= $currentSid === (int)($sec['section_id'] ?? $sec['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($sec['name'] ?? $sec['section_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
    <?php elseif ($gate->anyRole('parent') && !empty($user['students']) && count($user['students']) > 1): ?>
    <div class="student-switcher ms-2">
      <form action="<?= APP_URL ?>/switch-student" method="POST" id="studentSwitcherForm" class="d-flex align-items-center">
        <?= $this->csrfField() ?>
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-white border-end-0 text-muted" style="font-size:.75rem;"><i class="ri-parent-line"></i></span>
          <select name="student_id" class="form-select border-start-0" style="font-size:.75rem; font-weight:600; min-width:160px;" onchange="document.getElementById('studentSwitcherForm').submit()">
            <?php foreach ($user['students'] as $st): ?>
              <option value="<?= $st['id'] ?>" <?= (int)$user['student_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($st['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
    <?php elseif (!empty($user['section_id'])): ?>
      <div class="badge bg-light text-primary border-0 ms-2" style="font-size:.7rem; padding: 6px 12px;">
        <i class="ri-building-line me-1"></i> 
        <?php
          $secStmt = \Database::connect()->prepare("SELECT name FROM sections WHERE id=?");
        $secStmt->execute([(int)$user['section_id']]);
        $secName = $secStmt->fetchColumn();
          echo htmlspecialchars($secName);
        ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="topbar-right">
    <button class="notif-btn" id="theme-toggle" title="Toggle Theme">
      <i class="ri-moon-line"></i>
    </button>
    <button class="notif-btn" onclick="window.location='<?= APP_URL ?>/notifications'">
      <i class="ri-notification-3-line"></i>
      <span class="notif-badge" id="notifBadge" style="display:none;"></span>
    </button>
    <div class="user-pill dropdown" data-bs-toggle="dropdown">
      <div class="user-avatar" role="img" aria-label="<?= htmlspecialchars($user['name']) ?> avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
      <div class="user-info">
        <strong><?= htmlspecialchars($user['name']) ?></strong>
        <small><?= match($userRoles[0]) {
            'proprietor' => 'School Owner',
            'super_admin' => 'System Admin',
            'head_master' => 'Head Master',
            default => ucfirst(str_replace('_', ' ', $userRoles[0])),
        } ?></small>
      </div>
      <i class="ri-arrow-down-s-line" style="color:#888;"></i>
    </div>
    <ul class="dropdown-menu dropdown-menu-end">
      <li><a class="dropdown-item" href="<?= APP_URL ?>/profile"><i class="ri-user-line me-2"></i>Profile</a></li>
      <li><hr class="dropdown-divider"></li>
      <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout"><i class="ri-logout-box-line me-2"></i>Logout</a></li>
    </ul>
  </div>
</header>

<!-- Mobile sidebar overlay -->
<div id="sidebar-overlay"></div>

<script>
/* This block initializes the sidebar/topbar shell — both now persist across
   htmx-boosted navigations (see the sidebar's hx-boost attrs below), so this
   must run exactly once per real page load, not once per #main swap. Keep it
   outside <main> — putting it back inside would redeclare these consts (and
   re-attach these listeners) on every boosted navigation. */
const sidebar  = document.getElementById('sidebar');
const topbar   = document.getElementById('topbar');
const main     = document.getElementById('main');
const overlay  = document.getElementById('sidebar-overlay');
const toggleBtn = document.getElementById('toggle-sidebar');

const isMobile = () => window.innerWidth < 768;

/* ── Apply persisted desktop collapse on load ── */
if (!isMobile() && localStorage.getItem('sidebar_collapsed') === '1') {
  sidebar.classList.add('collapsed');
  topbar.classList.add('expanded');
  main.classList.add('expanded');
}

/* ── Open/close mobile sidebar ── */
function openMobileSidebar() {
  sidebar.classList.add('mobile-open');
  overlay.classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closeMobileSidebar() {
  sidebar.classList.remove('mobile-open');
  overlay.classList.remove('active');
  document.body.style.overflow = '';
}

/* ── Toggle button handler ── */
toggleBtn.addEventListener('click', () => {
  if (isMobile()) {
    sidebar.classList.contains('mobile-open') ? closeMobileSidebar() : openMobileSidebar();
  } else {
    const collapsed = sidebar.classList.toggle('collapsed');
    topbar.classList.toggle('expanded', collapsed);
    main.classList.toggle('expanded', collapsed);
    localStorage.setItem('sidebar_collapsed', collapsed ? '1' : '0');
  }
});

/* ── Overlay tap closes sidebar ── */
overlay.addEventListener('click', closeMobileSidebar);

/* ── Swipe left to close sidebar on mobile ── */
let touchStartX = 0;
sidebar.addEventListener('touchstart', e => { touchStartX = e.touches[0].clientX; }, { passive: true });
sidebar.addEventListener('touchend', e => {
  const dx = e.changedTouches[0].clientX - touchStartX;
  if (isMobile() && dx < -60) closeMobileSidebar();
}, { passive: true });

/* ── Swipe right from left edge to open sidebar ── */
document.addEventListener('touchstart', e => { touchStartX = e.touches[0].clientX; }, { passive: true });
document.addEventListener('touchend', e => {
  const dx = e.changedTouches[0].clientX - touchStartX;
  if (isMobile() && touchStartX < 30 && dx > 60 && !sidebar.classList.contains('mobile-open')) {
    openMobileSidebar();
  }
}, { passive: true });

/* ── Close mobile sidebar on resize to desktop ── */
window.addEventListener('resize', () => {
  if (!isMobile()) {
    closeMobileSidebar();
    /* Re-apply desktop collapse state */
    if (localStorage.getItem('sidebar_collapsed') === '1') {
      sidebar.classList.add('collapsed');
      topbar.classList.add('expanded');
      main.classList.add('expanded');
    } else {
      sidebar.classList.remove('collapsed');
      topbar.classList.remove('expanded');
      main.classList.remove('expanded');
    }
  }
});

/* ── Close mobile sidebar on nav link click ── */
sidebar.querySelectorAll('a.nav-link-item').forEach(link => {
  link.addEventListener('click', () => { if (isMobile()) closeMobileSidebar(); });
});

/* ── Accordion dropdown toggle ── */
function toggleNav(el) {
  const item = el.closest('.nav-item');
  const isOpen = item.classList.contains('open');
  item.closest('ul').querySelectorAll('.nav-item.open').forEach(i => i.classList.remove('open'));
  if (!isOpen) {
    item.classList.add('open');
    el.setAttribute('aria-expanded', 'true');
  } else {
    el.setAttribute('aria-expanded', 'false');
  }
}

/* ── Keyboard support for sidebar accordion ── */
document.querySelectorAll('.nav-link-item[onclick*="toggleNav"]').forEach(el => {
  el.setAttribute('role', 'button');
  el.setAttribute('tabindex', '0');
  el.setAttribute('aria-expanded', el.closest('.nav-item')?.classList.contains('open') ? 'true' : 'false');
  el.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleNav(el); }
  });
});

/* ── Notification badge (lives in the topbar, not page content) ── */
fetch('<?= APP_URL ?>/api/notifications')
  .then(r => r.json())
  .then(data => {
    const unread = data.filter(n => !parseInt(n.is_read)).length;
    const badge  = document.getElementById('notifBadge');
    const btn    = badge.closest('.notif-btn');
    if (unread > 0) {
      badge.textContent = unread > 9 ? '9+' : unread;
      badge.style.display = 'flex';
      btn.classList.add('pulse');
    } else {
      btn.classList.remove('pulse');
    }
  }).catch(() => {});
</script>

<!-- Main content wrapper -->
<main id="main">

<script>
/* ── Auto-dismiss toasts ── runs per #main swap, since flash messages are page content */
document.querySelectorAll('.alert-toast').forEach(el => {
  const timeout = parseInt(el.dataset.timeout) || 5000;
  setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, timeout);
});
</script>

<?php if (!empty($_SESSION['success'])): ?>
<div class="alert alert-success alert-toast alert-dismissible fade show" role="alert" data-timeout="3000" data-msg="<?= htmlspecialchars($_SESSION['success']) ?>"
     style="position:fixed;top:16px;right:16px;z-index:9999;max-width:400px;box-shadow:0 8px 24px rgba(0,0,0,.12);border-radius:12px;">
  <i class="ri-checkbox-circle-line me-2"></i><?= htmlspecialchars($_SESSION['success']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['success']); endif; ?>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert alert-danger alert-toast alert-dismissible fade show" role="alert" data-timeout="8000" data-msg="<?= htmlspecialchars($_SESSION['error']) ?>"
     style="position:fixed;top:16px;right:16px;z-index:9999;max-width:400px;box-shadow:0 8px 24px rgba(0,0,0,.12);border-radius:12px;">
  <i class="ri-error-warning-line me-2"></i><?= htmlspecialchars($_SESSION['error']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['error']); endif; ?>

<?php endif; // Auth::check() ?>
