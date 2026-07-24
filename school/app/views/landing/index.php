<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
<style>
:root {
  --primary: <?= $settings['color_primary'] ?? '#546B41' ?>;
  --navy: <?= $settings['color_navy'] ?? '#0d1b2a' ?>;
  --accent: <?= $settings['color_accent'] ?? '#3b82f6' ?>;
  --accent2: <?= $settings['color_accent2'] ?? '#06b6d4' ?>;
  --font: 'Plus Jakarta Sans', sans-serif;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: var(--font); color: #1a1a1a; background: #fff; overflow-x: hidden; }
a { text-decoration: none; }

/* ── FLOATING NAVBAR ── */
.nav-wrap {
  position: sticky; top: 16px; z-index: 1000;
  padding: 0 16px;
}
.navbar-pill {
  background: #fff;
  border-radius: 50px;
  box-shadow: 0 4px 32px rgba(0,0,0,.12);
  padding: 10px 24px;
  display: flex; align-items: center; justify-content: space-between;
  max-width: 1100px; margin: 0 auto;
  transition: box-shadow .3s;
}
.navbar-pill:hover { box-shadow: 0 8px 40px rgba(0,0,0,.16); }
.nav-brand { font-weight: 800; color: var(--navy); font-size: 1.05rem; display: flex; align-items: center; gap: 8px; white-space: nowrap; }
.nav-brand img { height: 32px; border-radius: 6px; }
.nav-links { display: flex; align-items: center; gap: 4px; }
.nav-links a { color: #444; font-weight: 600; font-size: .875rem; padding: 8px 14px; border-radius: 8px; transition: .2s; white-space: nowrap; }
.nav-links a:hover, .nav-links a.active { color: var(--accent); background: color-mix(in srgb, var(--accent) 7%, transparent); }
.nav-actions { display: flex; align-items: center; gap: 8px; }
.btn-login { color: var(--navy); font-weight: 700; font-size: .875rem; padding: 9px 20px; border-radius: 8px; border: 1.5px solid #e2e8f0; transition: .2s; }
.btn-login:hover { border-color: var(--accent); color: var(--accent); }
.btn-enroll { background: var(--accent); color: #fff; font-weight: 700; font-size: .875rem; padding: 9px 22px; border-radius: 8px; transition: .2s; }
.btn-enroll:hover { filter: brightness(0.88); }

/* ── MOBILE NAV TOGGLE ── */
.nav-toggle {
  background: none; border: none; color: var(--navy); font-size: 1.4rem;
  width: 40px; height: 40px; display: none; align-items: center; justify-content: center;
  border-radius: 8px; cursor: pointer; transition: .2s;
}
.nav-toggle:hover { background: #f1f5f9; }
.mobile-nav-panel {
  display: none;
  max-width: 1100px; margin: 8px auto 0;
  background: #fff; border-radius: 20px;
  box-shadow: 0 4px 32px rgba(0,0,0,.12);
  padding: 12px; flex-direction: column; gap: 2px;
}
.mobile-nav-panel.open { display: flex; }
.mobile-nav-panel a {
  color: #444; font-weight: 600; font-size: .9rem; padding: 12px 16px; border-radius: 10px; transition: .2s;
}
.mobile-nav-panel a:hover, .mobile-nav-panel a.active { color: var(--accent); background: color-mix(in srgb, var(--accent) 7%, transparent); }
.mobile-nav-panel .mnp-actions { display: flex; gap: 8px; padding: 10px 8px 4px; border-top: 1px solid #f0f0f0; margin-top: 6px; }
.mobile-nav-panel .btn-login, .mobile-nav-panel .btn-enroll { flex: 1; text-align: center; }

@media (max-width: 991.98px) {
  .nav-links, .nav-actions .btn-login { display: none !important; }
  .nav-toggle { display: flex; }
}

/* ── HERO ── */
.hero {
  background: var(--navy);
  min-height: 90vh;
  display: flex; align-items: center;
  padding: 80px 0 120px;
  position: relative; overflow: hidden;
}
.hero::after {
  content: '';
  position: absolute; bottom: 0; left: 0; right: 0; height: 80px;
  background: #f8f9fb;
  clip-path: ellipse(55% 100% at 50% 100%);
}
.hero h1 {
  font-size: clamp(2.4rem, 5vw, 4rem);
  font-weight: 800; color: #fff; line-height: 1.1;
  letter-spacing: -.02em;
}
.hero h1 .accent { color: var(--accent2); }
.hero p { font-size: 1rem; color: rgba(255,255,255,.65); margin: 20px 0 36px; max-width: 460px; line-height: 1.75; }
.btn-hero-solid { background: var(--accent); color: #fff; font-weight: 700; padding: 14px 28px; border-radius: 10px; font-size: .95rem; transition: .2s; display: inline-block; }
.btn-hero-solid:hover { filter: brightness(0.88); transform: translateY(-2px); color: #fff; }
.btn-hero-outline { background: transparent; color: #fff; font-weight: 600; padding: 13px 28px; border-radius: 10px; border: 1.5px solid rgba(255,255,255,.3); font-size: .95rem; transition: .2s; display: inline-block; }
.btn-hero-outline:hover { background: rgba(255,255,255,.08); color: #fff; }

.hero-img-wrap {
  border-radius: 20px; overflow: hidden;
  box-shadow: 0 40px 80px rgba(0,0,0,.5);
  position: relative;
}
.hero-img-wrap img { width: 100%; height: 400px; object-fit: cover; display: block; }
.hero-cert-badge {
  position: absolute; bottom: -20px; left: 24px;
  background: #fff; border-radius: 16px; padding: 16px 20px;
  box-shadow: 0 12px 40px rgba(0,0,0,.2);
  display: flex; align-items: center; gap: 12px;
  min-width: 220px;
}
.hero-cert-badge .cert-icon { color: var(--accent); font-size: 1.3rem; }
.hero-cert-badge strong { font-size: .8rem; font-weight: 800; color: #1a1a1a; display: block; text-transform: uppercase; letter-spacing: .05em; }
.hero-cert-badge span { font-size: .75rem; color: #888; }

/* ── STATS BAR ── */
.stats-bar {
  background: #fff;
  padding: 32px 0;
  border-bottom: 1px solid #f0f0f0;
}
.stat-item { display: flex; align-items: center; gap: 14px; }
.stat-icon-wrap { width: 44px; height: 44px; background: #eef2ff; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--accent); font-size: 1.2rem; flex-shrink: 0; }
.stat-num { font-size: 1.5rem; font-weight: 800; color: var(--navy); line-height: 1; }
.stat-lbl { font-size: .78rem; color: #888; font-weight: 500; margin-top: 2px; }
.stat-divider { width: 1px; height: 40px; background: #f0f0f0; }
</style>
</head>
<body>

<!-- FLOATING NAVBAR -->
<div class="nav-wrap" style="padding-top:16px;">
  <nav class="navbar-pill">
    <a class="nav-brand" href="#">
      <?php if (!empty($settings['school_logo'])): ?>
        <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" alt="logo">
      <?php else: ?>
        <i class="ri-school-line" style="color:var(--accent);font-size:1.3rem;"></i>
      <?php endif; ?>
      <?= htmlspecialchars($settings['school_name'] ?? 'School') ?>
    </a>
    <div class="nav-links d-none d-lg-flex">
      <a href="#" class="active">Home</a>
      <a href="#features">Features</a>
      <a href="#sections">Sections</a>
      <a href="#about">About</a>
      <a href="#register">Admissions</a>
      <a href="<?= APP_URL ?>/status">Check Status</a>
    </div>
    <div class="nav-actions">
      <a href="<?= APP_URL ?>/login" class="btn-login d-none d-md-inline-block">Login</a>
      <a href="#register" class="btn-enroll">Apply Now</a>
      <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="mobileNavPanel">
        <i class="ri-menu-line" id="navToggleIcon"></i>
      </button>
    </div>
  </nav>
  <div class="mobile-nav-panel" id="mobileNavPanel">
    <a href="#" class="active">Home</a>
    <a href="#features">Features</a>
    <a href="#sections">Sections</a>
    <a href="#about">About</a>
    <a href="#register">Admissions</a>
    <a href="<?= APP_URL ?>/status">Check Status</a>
    <div class="mnp-actions">
      <a href="<?= APP_URL ?>/login" class="btn-login">Login</a>
      <a href="#register" class="btn-enroll">Apply Now</a>
    </div>
  </div>
</div>

<!-- HERO -->
<section class="hero">
  <div class="container" style="position:relative;z-index:1;">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <h1>
          Learn.<br>
          Build.<br>
          <span class="accent">Succeed.</span>
        </h1>
        <p>A modern, integrated school management platform connecting students, parents, teachers, and administrators — all in one place.</p>
        <div class="d-flex gap-3 flex-wrap">
          <a href="#features" class="btn-hero-solid">Explore Features</a>
          <a href="#register" class="btn-hero-outline">Get Started</a>
        </div>
      </div>
      <div class="col-lg-7 d-none d-lg-block">
        <div class="hero-img-wrap">
          <img src="<?= APP_URL ?>/public/images/school_building.jpg" alt="<?= htmlspecialchars($settings['school_name'] ?? '') ?>" loading="eager">
          <div class="hero-cert-badge">
            <i class="ri-shield-check-line cert-icon"></i>
            <div>
              <strong>Certified Excellence</strong>
              <span><?= htmlspecialchars($settings['school_name'] ?? '') ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- STATS BAR -->
<section class="stats-bar" style="background:#f8f9fb;">
  <div class="container">
    <div class="d-flex justify-content-around align-items-center flex-wrap gap-4">
      <?php
      // Numeric stats (graduates/courses/teachers) count up on scroll into view via data-count;
      // "location" is a place name, not a number, so it just renders as static text.
      $statItems = [
        ['ri-graduation-cap-line', (int)$stats['graduates'], 'Graduates'],
        ['ri-book-open-line',      (int)$stats['courses'],   'Courses'],
        ['ri-user-star-line',      (int)$stats['teachers'],  'Professional Teachers'],
        ['ri-map-pin-line',        null,                      'Location', $stats['location']],
      ];
      foreach ($statItems as $i => $item):
        [$icon, $count, $label] = $item;
        $staticText = $item[3] ?? null;
      ?>
        <?php if ($i > 0): ?><div class="stat-divider d-none d-md-block"></div><?php endif; ?>
        <div class="stat-item">
          <div class="stat-icon-wrap"><i class="<?= $icon ?>"></i></div>
          <div>
            <div class="stat-num"<?= $count !== null ? ' data-count="' . (int)$count . '"' : '' ?>><?= $count !== null ? (int)$count . '+' : htmlspecialchars((string)$staticText) ?></div>
            <div class="stat-lbl"><?= $label ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<style>
/* ── SECTION HEADING ── */
.sec-title { font-size: clamp(1.5rem,3vw,2rem); font-weight: 800; color: var(--navy); }
.sec-title-underline { width: 48px; height: 3px; background: var(--accent); border-radius: 2px; margin: 12px auto 0; }

/* ── SECTION CARDS (like Prospak's Foundation/Secondary/Specialization) ── */
.prog-card {
  background: #fff; border: 1px solid #e8ecf0; border-radius: 16px;
  padding: 32px 28px; height: 100%; transition: .25s;
}
.prog-card:hover { box-shadow: 0 16px 48px rgba(0,0,0,.1); transform: translateY(-4px); border-color: transparent; }
.prog-card .prog-icon { color: var(--accent); font-size: 1.8rem; margin-bottom: 16px; }
.prog-badge {
  display: inline-block; font-size: .7rem; font-weight: 700;
  padding: 4px 12px; border-radius: 20px; margin-bottom: 14px;
  text-transform: uppercase; letter-spacing: .06em;
}
.badge-green  { background: rgba(16,185,129,.12); color: #059669; }
.badge-grey   { background: #f1f5f9; color: #64748b; }
.badge-dark   { background: var(--navy); color: #fff; }
.prog-card h5 { font-size: 1.15rem; font-weight: 800; color: var(--navy); margin-bottom: 10px; }
.prog-card p  { font-size: .875rem; color: #64748b; line-height: 1.65; margin-bottom: 20px; }
.prog-card .explore-link { color: var(--accent); font-weight: 700; font-size: .875rem; }
.prog-card .explore-link:hover { text-decoration: underline; }

/* ── WHY US (icon + title + desc, no card bg) ── */
.why-grid-item { display: flex; gap: 16px; align-items: flex-start; }
.why-grid-icon { color: var(--accent); font-size: 1.4rem; flex-shrink: 0; margin-top: 2px; }
.why-grid-item h6 { font-weight: 700; font-size: .95rem; color: var(--navy); margin-bottom: 4px; }
.why-grid-item p  { font-size: .85rem; color: #64748b; margin: 0; line-height: 1.6; }

/* ── PACKAGES ── */
.pkg-card {
  background: #fff; border: 1px solid #e8ecf0; border-radius: 14px;
  padding: 28px 24px; height: 100%; transition: .2s;
}
.pkg-card:hover { box-shadow: 0 12px 32px rgba(0,0,0,.08); border-color: transparent; }
.pkg-card .pkg-icon { color: var(--accent); font-size: 1.5rem; margin-bottom: 14px; }
.pkg-card h6 { font-weight: 800; color: var(--navy); margin-bottom: 8px; }
.pkg-card p  { font-size: .85rem; color: #64748b; margin: 0; line-height: 1.6; }
</style>

<!-- SECTIONS / PROGRAMMES -->
<section id="sections" style="background:#fff;padding:80px 0;">
  <div class="container">
    <div class="text-center mb-5">
      <div class="sec-title">What Do You Want to Learn?</div>
      <div class="sec-title-underline mx-auto"></div>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      // Known-section presets (icon/badge/tag/description); anything else gets a sensible generic fallback.
      $sectionPresets = [
        'nursery'     => ['ri-parent-line',   'badge-green', 'Early Years',   'Play-based learning that builds curiosity, social skills, and school readiness.'],
        'primary'     => ['ri-building-line', 'badge-green', 'Beginner Friendly', 'Master the fundamentals of literacy, numeracy, and core academic subjects.'],
        'secondary'   => ['ri-computer-line', 'badge-grey',  'Intermediate',  'Advance into complex subjects, sciences, and preparation for external exams.'],
        'college'     => ['ri-award-line',    'badge-dark',  'Advanced',      'Expert-led tracks in sciences, arts, and commercial disciplines.'],
      ];
      $fallbackCycle = [
        ['ri-book-open-line', 'badge-green'],
        ['ri-computer-line',  'badge-grey'],
        ['ri-award-line',     'badge-dark'],
      ];
      foreach ($sections as $i => $sec):
        $key = strtolower($sec['name']);
        $preset = null;
        foreach ($sectionPresets as $needle => $p) {
            if (str_contains($key, $needle)) { $preset = $p; break; }
        }
        [$icon, $badge] = $preset ? [$preset[0], $preset[1]] : $fallbackCycle[$i % 3];
        $tag  = $preset[2] ?? 'Section';
        $desc = $preset[3] ?? 'Structured academics, dedicated teachers, and a supportive learning environment.';
      ?>
      <div class="col-md-4">
        <div class="prog-card">
          <div class="prog-icon"><i class="<?= $icon ?>"></i></div>
          <div class="prog-badge <?= $badge ?>"><?= htmlspecialchars($tag) ?></div>
          <h5><?= htmlspecialchars($sec['name']) ?></h5>
          <p><?= htmlspecialchars($desc) ?></p>
          <?php if ((int)$sec['class_count'] > 0 || (int)$sec['student_count'] > 0): ?>
          <p style="font-size:.78rem;color:#94a3b8;font-weight:600;margin-bottom:16px;">
            <?= (int)$sec['class_count'] ?> class<?= (int)$sec['class_count'] === 1 ? '' : 'es' ?> &bull; <?= (int)$sec['student_count'] ?> student<?= (int)$sec['student_count'] === 1 ? '' : 's' ?>
          </p>
          <?php endif; ?>
          <a href="#register" class="explore-link">Explore →</a>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($sections)): ?>
      <p class="text-center text-muted">Sections coming soon.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- WHY US -->
<section id="about" style="background:#f8f9fb;padding:80px 0;">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <div class="sec-title">Crafting the next generation of<br>academic leaders.</div>
      </div>
      <div class="col-lg-7">
        <div class="row g-4">
          <?php
          $whys = [
            ['ri-lightbulb-line',       'Hands-on Learning',      'Project-based curriculum that mirrors real-world academic challenges.'],
            ['ri-group-line',           'Small Class Sizes',       'Personalized attention ensuring every student masters every concept.'],
            ['ri-user-star-line',       'Qualified Teachers',      'Learn from professionals dedicated to academic excellence.'],
            ['ri-shield-check-line',    'Certified Excellence',    'Globally recognized standards applied to every programme.'],
            ['ri-calendar-check-line',  'Flexible Schedules',      'Morning and afternoon sessions to fit every family\'s needs.'],
            ['ri-money-dollar-circle-line','Affordable Fees',      'High-quality education accessible through flexible payment plans.'],
          ];
          foreach ($whys as [$icon, $title, $desc]): ?>
          <div class="col-md-6">
            <div class="why-grid-item">
              <i class="<?= $icon ?> why-grid-icon"></i>
              <div>
                <h6><?= $title ?></h6>
                <p><?= $desc ?></p>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PACKAGES / FEATURES -->
<section id="features" style="background:#fff;padding:80px 0;">
  <div class="container">
    <div class="mb-5">
      <div class="sec-title">Comprehensive Packages</div>
      <p style="color:#64748b;margin-top:10px;max-width:500px;">We provide more than just education. Our platform supports the entire school journey.</p>
    </div>
    <div class="row g-4">
      <?php
      $pkgs = [
        ['ri-group-line',                'Student Management',  'Admissions, profiles, promotions, and student ID generation.'],
        ['ri-shield-check-line',         'Results & Grading',   'Auto-calculated scores, grades, positions, and report cards.'],
        ['ri-briefcase-line',            'Career Tracking',     'Monitor student progress and academic performance over time.'],
        ['ri-layout-grid-line',          'LMS Platform',        'Seamless student management, timetables, and resource tracking.'],
      ];
      foreach ($pkgs as [$icon, $title, $desc]): ?>
      <div class="col-sm-6 col-lg-3">
        <div class="pkg-card">
          <div class="pkg-icon"><i class="<?= $icon ?>"></i></div>
          <h6><?= $title ?></h6>
          <p><?= $desc ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<style>
/* ── CTA BANNERS ── */
.cta-banner {
  border-radius: 16px; padding: 36px 40px;
  display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap;
}
.cta-banner.dark { background: var(--navy); }
.cta-banner.blue { background: var(--accent); }
.cta-banner h4 { font-weight: 800; color: #fff; font-size: 1.3rem; margin-bottom: 6px; }
.cta-banner p  { color: rgba(255,255,255,.7); font-size: .9rem; margin: 0; max-width: 500px; }
.cta-banner .badge-pill { background: rgba(255,255,255,.15); color: #fff; font-size: .72rem; font-weight: 700; padding: 4px 12px; border-radius: 20px; display: inline-block; margin-bottom: 10px; }
.btn-cta-white { background: #fff; color: var(--navy); font-weight: 700; padding: 12px 28px; border-radius: 10px; font-size: .9rem; transition: .2s; white-space: nowrap; display: inline-block; }
.btn-cta-white:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.2); color: var(--navy); }
.btn-cta-outline { background: transparent; color: #fff; font-weight: 700; padding: 11px 28px; border-radius: 10px; border: 2px solid rgba(255,255,255,.6); font-size: .9rem; transition: .2s; white-space: nowrap; display: inline-block; }
.btn-cta-outline:hover { background: rgba(255,255,255,.1); color: #fff; }

/* ── TESTIMONIALS ── */
.testi-card {
  background: #fff; border: 1px solid #e8ecf0; border-radius: 16px;
  padding: 28px; height: 100%; transition: .2s;
}
.testi-card:hover { box-shadow: 0 12px 40px rgba(0,0,0,.08); border-color: transparent; }
.quote { font-size: 2.5rem; color: var(--accent); line-height: .8; font-family: Georgia, serif; margin-bottom: 12px; }
.testi-card p { font-size: .9rem; color: #555; line-height: 1.75; font-style: italic; }
.testi-author { display: flex; align-items: center; gap: 12px; margin-top: 20px; }
.author-av { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .9rem; flex-shrink: 0; }
.author-name { font-weight: 700; font-size: .875rem; color: var(--navy); }
.author-role { font-size: .75rem; color: #888; }

/* ── REGISTER ── */
.reg-card { background: #fff; border-radius: 20px; padding: 40px; box-shadow: 0 16px 64px rgba(0,0,0,.1); }
.form-label { font-size: .83rem; font-weight: 700; color: #475569; }
.form-control, .form-select { border-radius: 10px; padding: 11px 14px; border: 1.5px solid #e2e8f0; font-size: .9rem; }
.form-control:focus, .form-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 12%, transparent); }
.btn-submit { background: var(--accent); color: #fff; border: none; padding: 13px; border-radius: 10px; font-weight: 700; font-size: .95rem; width: 100%; transition: .2s; }
.btn-submit:hover { filter: brightness(0.88); transform: translateY(-1px); }
</style>

<!-- CTA BANNERS -->
<section style="background:#f8f9fb;padding:60px 0;">
  <div class="container d-flex flex-column gap-4">
    <div class="cta-banner dark">
      <div>
        <div class="badge-pill">✦ Portal Access</div>
        <h4>Access Your School Portal</h4>
        <p>Students, parents, and staff can log in to view results, timetables, attendance, and more.</p>
      </div>
      <a href="<?= APP_URL ?>/login" class="btn-cta-white">Login Now →</a>
    </div>
    <div class="cta-banner blue">
      <div>
        <h4>Apply for Admission Today</h4>
        <p>Register your interest and our admissions team will contact you within 24 hours.</p>
      </div>
      <a href="#register" class="btn-cta-outline">Apply Now →</a>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section style="background:#fff;padding:80px 0;">
  <div class="container">
    <div class="text-center mb-5">
      <div class="sec-title">What our Students say about us</div>
    </div>
    <div class="row g-4">
      <?php
      $testimonials = [
        ['"The school portal makes it so easy to track my child\'s results and attendance from my phone. Excellent system."', 'Aisha Musa', 'Parent — Primary Section'],
        ['"The CBT exams are well-structured and the instant results help me know where to improve immediately."', 'Ibrahim Yusuf', 'Student — Secondary Section'],
        ['"Managing timetables and results used to take days. Now it takes minutes. This platform is a game changer."', 'Mr. Sani Abdullahi', 'Class Teacher'],
      ];
      foreach ($testimonials as [$quote, $name, $role]): ?>
      <div class="col-md-4">
        <div class="testi-card">
          <div class="quote">"</div>
          <p><?= $quote ?></p>
          <div class="testi-author">
            <div class="author-av"><?= strtoupper($name[0]) ?></div>
            <div>
              <div class="author-name"><?= $name ?></div>
              <div class="author-role"><?= $role ?></div>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- SCHOOL QUOTE / BRANDING -->
<section style="background:var(--navy);padding:64px 0;">
  <div class="container text-center">
    <div style="font-size:3rem;color:var(--accent2);line-height:1;margin-bottom:16px;">"</div>
    <blockquote style="font-size:clamp(1.2rem,2.5vw,1.7rem);font-weight:700;color:#fff;max-width:700px;margin:0 auto;line-height:1.5;">
      <?= htmlspecialchars($settings['school_motto'] ?? 'Excellence, Integrity, and Innovation — the pillars of our academic community.') ?>
    </blockquote>
    <div style="margin-top:20px;font-size:.9rem;color:rgba(255,255,255,.5);font-weight:600;">
      — <?= htmlspecialchars($settings['school_name'] ?? 'School') ?>
    </div>
  </div>
</section>

<?php if (!empty($roles)): ?>
<!-- VACANCY ADVERT -->
<section style="background:#f8f9fb;padding:48px 0;">
  <div class="container">
    <div style="background:linear-gradient(135deg,var(--navy),var(--accent));border-radius:16px;padding:36px 40px;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;">
      <div>
        <div style="display:inline-block;background:rgba(255,255,255,.15);color:#fff;font-size:.72rem;font-weight:700;padding:4px 14px;border-radius:20px;margin-bottom:12px;text-transform:uppercase;letter-spacing:.08em;">
          <i class="ri-megaphone-line me-1"></i> We Are Hiring
        </div>
        <h4 style="color:#fff;font-weight:800;font-size:1.3rem;margin-bottom:8px;">Join Our Team of Educators</h4>
        <p style="color:rgba(255,255,255,.75);font-size:.9rem;margin:0;max-width:480px;">
          We are looking for passionate, qualified teachers and administrative staff to join <?= htmlspecialchars($settings['school_name'] ?? 'School') ?>.
          Apply online below and our team will review your application.
        </p>
      </div>
      <a href="#register" style="background:#fff;color:var(--navy);font-weight:700;padding:13px 28px;border-radius:10px;font-size:.9rem;white-space:nowrap;transition:.2s;display:inline-block;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
        Apply Now →
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- REGISTER / LOGIN SECTION -->
<section id="register" style="background:#fff;padding:100px 0;position:relative;">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <div class="mb-4">
          <div class="badge-pill" style="background:var(--accent);color:#fff;margin-bottom:12px;">Get Started</div>
          <h2 class="sec-title" style="margin-bottom:20px;">Join our community today.</h2>
          <p style="color:#64748b;line-height:1.7;">Create your account to apply for admission. Once approved, you can access your dashboard to monitor academic progress, results, and fees.</p>
        </div>
        
        <div class="d-flex flex-column gap-4 mt-5">
          <div class="d-flex gap-3 align-items-center">
            <div class="stat-icon-wrap" style="background:#f0f9ff;color:#0ea5e9;"><i class="ri-user-add-line"></i></div>
            <div>
              <h6 class="mb-1" style="font-weight:700;">Create Account</h6>
              <p class="mb-0 small text-muted">Fill the form to start your application journey.</p>
            </div>
          </div>
          <div class="d-flex gap-3 align-items-center">
            <div class="stat-icon-wrap" style="background:#f0fdf4;color:#22c55e;"><i class="ri-shield-user-line"></i></div>
            <div>
              <h6 class="mb-1" style="font-weight:700;">Wait for Approval</h6>
              <p class="mb-0 small text-muted">Administrators will review and activate your portal.</p>
            </div>
          </div>
          <div class="d-flex gap-3 align-items-center">
            <div class="stat-icon-wrap" style="background:#fdf2f8;color:#ec4899;"><i class="ri-dashboard-line"></i></div>
            <div>
              <h6 class="mb-1" style="font-weight:700;">Start Learning</h6>
              <p class="mb-0 small text-muted">Access resources, results, and timetables instantly.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <?php if (!empty($_SESSION['reg_success'])): ?>
          <div class="alert alert-success rounded-3 mb-4 animate__animated animate__fadeIn">
            <i class="ri-checkbox-circle-line me-2"></i><?= htmlspecialchars($_SESSION['reg_success']) ?>
            <div class="mt-2"><a href="<?= APP_URL ?>/login" class="btn btn-sm btn-success">Login Now →</a></div>
          </div>
          <?php unset($_SESSION['reg_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['reg_error'])): ?>
          <div class="alert alert-danger rounded-3 mb-4 animate__animated animate__shakeX">
            <i class="ri-error-warning-line me-2"></i><?= htmlspecialchars($_SESSION['reg_error']) ?>
          </div>
          <?php unset($_SESSION['reg_error']); ?>
        <?php endif; ?>

        <div class="reg-card animate__animated animate__fadeInUp" style="padding:0; overflow:hidden;">
          <ul class="nav nav-tabs nav-justified border-0" id="authTab" role="tablist" style="background:#f8fafc;">
            <li class="nav-item" role="presentation">
              <button class="nav-link active border-0 py-3 fw-bold" id="apply-tab" data-bs-toggle="tab" data-bs-target="#apply-pane" type="button" role="tab" style="font-size:.9rem; border-radius:0;">Apply Now</button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link border-0 py-3 fw-bold" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-pane" type="button" role="tab" style="font-size:.9rem; border-radius:0;">Already have an account?</button>
            </li>
          </ul>
          
          <div class="tab-content p-4 p-md-5" id="authTabContent">
            <!-- REGISTER PANE -->
            <div class="tab-pane fade show active" id="apply-pane" role="tabpanel" tabindex="0">
              <form method="POST" action="<?= APP_URL ?>/register" id="regForm" enctype="multipart/form-data">
        <?= $this->csrfField() ?>
                <div class="row g-3">
                  <div class="col-md-12">
                    <label class="form-label">Position / Role <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <span class="input-group-text bg-light border-end-0"><i class="ri-user-follow-line text-muted"></i></span>
                      <select name="role_id" id="roleSelect" class="form-select border-start-0" required>
                        <option value="">— Select Role —</option>
                        <?php foreach ($roles as $r): ?>
                          <option value="<?= (int)$r['id'] ?>" data-role="<?= htmlspecialchars($r['name']) ?>" data-fields='<?= htmlspecialchars($r['required_fields'] ?? '[]', ENT_QUOTES) ?>'>
                            <?= htmlspecialchars($r['display_name']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>

                  <div class="col-md-12">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <span class="input-group-text bg-light border-end-0"><i class="ri-user-line text-muted"></i></span>
                      <input type="text" name="full_name" class="form-control border-start-0" placeholder="e.g. Amina Yusuf" required>
                    </div>
                  </div>

                  <!-- Dynamic Fields Container -->
                  <div id="dynamicFields" class="row g-3 p-0 m-0">
                    <!-- Student Specific -->
                    <div class="col-md-6 d-none" data-field="parent_name">
                      <label class="form-label">Parent/Guardian Name</label>
                      <input type="text" name="parent_name" class="form-control" placeholder="e.g. Yusuf Ibrahim">
                    </div>
                    <div class="col-md-6 d-none" data-field="parent_phone">
                      <label class="form-label">Parent Phone</label>
                      <input type="text" name="parent_phone" class="form-control" placeholder="080...">
                    </div>
                    <div class="col-md-6 d-none" data-field="section_id">
                      <label class="form-label">Section of Interest</label>
                      <select name="section_id" class="form-select">
                        <option value="">— Select Section —</option>
                        <?php foreach ($sections as $sec): ?>
                          <option value="<?= (int)$sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <!-- Staff Specific -->
                    <div class="col-md-6 d-none" data-field="qualification">
                      <label class="form-label">Highest Qualification</label>
                      <input type="text" name="qualification" class="form-control" placeholder="e.g. B.Ed, M.Sc">
                    </div>
                    <div class="col-md-6 d-none" data-field="department">
                      <label class="form-label">Department</label>
                      <input type="text" name="department" class="form-control" placeholder="e.g. Science, Admin">
                    </div>

                    <!-- Generic Common -->
                    <div class="col-md-6 d-none" data-field="gender">
                      <label class="form-label">Gender</label>
                      <select name="gender" class="form-select">
                        <option value="">— Select —</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                      </select>
                    </div>
                    <div class="col-md-6 d-none" data-field="dob">
                      <label class="form-label">Date of Birth</label>
                      <input type="date" name="dob" class="form-control">
                    </div>
                    <div class="col-md-12 d-none" data-field="avatar">
                      <label class="form-label">Student Photo <span class="text-danger">*</span></label>
                      <input type="file" name="avatar" class="form-control" accept="image/*" onchange="previewImage(this)">
                      <div id="imagePreview" class="mt-2 d-none">
                        <img src="#" alt="Preview" style="max-width: 150px; border-radius: 10px; border: 1px solid #ddd;">
                      </div>
                    </div>
                  </div>

                  <!-- Children Section (multi-child) -->
                  <div id="childrenSection" class="d-none col-12">
                    <hr>
                    <h5 class="fw-bold mb-3" style="color:var(--navy);"><i class="ri-group-line me-2" style="color:var(--accent);"></i>Register Children</h5>
                    <p class="text-muted small mb-3">Add one or more children you want to register.</p>
                    <div id="childrenContainer">
                      <!-- Child 0 template -->
                      <div class="child-entry border rounded-3 p-3 mb-3 bg-light">
                        <div class="row g-3">
                          <div class="col-md-6">
                            <label class="form-label">Child's Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="children[0][full_name]" class="form-control" placeholder="e.g. Aisha Yusuf">
                          </div>
                          <div class="col-md-3">
                            <label class="form-label">Gender</label>
                            <select name="children[0][gender]" class="form-select">
                              <option value="">— Select —</option>
                              <option value="male">Male</option>
                              <option value="female">Female</option>
                            </select>
                          </div>
                          <div class="col-md-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="children[0][dob]" class="form-control">
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Section of Interest <span class="text-danger">*</span></label>
                            <select name="children[0][section_id]" class="form-select">
                              <option value="">— Select Section —</option>
                              <?php foreach ($sections as $sec): ?>
                                <option value="<?= (int)$sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Photo</label>
                            <input type="file" name="children[0][avatar]" class="form-control" accept="image/*">
                          </div>
                        </div>
                        <div class="text-end mt-2">
                          <button type="button" class="btn btn-sm btn-outline-danger remove-child d-none">Remove</button>
                        </div>
                      </div>
                    </div>
                    <button type="button" id="addChildBtn" class="btn btn-sm btn-outline-primary mb-3">
                      <i class="ri-add-line me-1"></i>Add Another Child
                    </button>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label">Gmail Address <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <span class="input-group-text bg-light border-end-0"><i class="ri-mail-line text-muted"></i></span>
                      <input type="email" name="email" class="form-control border-start-0" placeholder="yourname@gmail.com" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Phone Number</label>
                    <div class="input-group">
                      <span class="input-group-text bg-light border-end-0"><i class="ri-phone-line text-muted"></i></span>
                      <input type="text" name="phone" class="form-control border-start-0" placeholder="08012345678">
                    </div>
                  </div>
                  
                  <div class="col-12">
                    <label class="form-label">Create Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <span class="input-group-text bg-light border-end-0"><i class="ri-lock-line text-muted"></i></span>
                      <input type="password" name="password" class="form-control border-start-0" placeholder="••••••••" required>
                    </div>
                    <small class="text-muted mt-1 d-block" style="font-size:.7rem;">Min 8 characters. You'll use this to login later.</small>
                  </div>
                  <div class="col-12 mt-4">
                    <button type="submit" class="btn-submit py-3">Submit Application</button>
                  </div>
                </div>
              </form>
            </div>

            <!-- LOGIN PANE (Quick Access) -->
            <div class="tab-pane fade" id="login-pane" role="tabpanel" tabindex="0">
              <div class="text-center mb-4">
                <h5 class="fw-bold">Welcome Back</h5>
                <p class="small text-muted">Login to your student or parent dashboard</p>
              </div>
              <form method="POST" action="<?= APP_URL ?>/login">
        <?= $this->csrfField() ?>
                <div class="mb-3">
                  <label class="form-label">Email Address</label>
                  <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="ri-mail-line text-muted"></i></span>
                    <input type="email" name="email" class="form-control border-start-0" placeholder="name@example.com" required>
                  </div>
                </div>
                <div class="mb-4">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0">Password</label>
                    <a href="<?= APP_URL ?>/forgot-password" class="small text-decoration-none">Forgot?</a>
                  </div>
                  <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="ri-lock-line text-muted"></i></span>
                    <input type="password" name="password" class="form-control border-start-0" placeholder="••••••••" required>
                  </div>
                </div>
                <button type="submit" class="btn-submit py-3">Sign In</button>
              </form>
              <div class="text-center mt-4 pt-3 border-top">
                <p class="small text-muted mb-0">Administrator? <a href="<?= APP_URL ?>/login" class="fw-bold text-decoration-none">Staff Login →</a></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer style="background:var(--navy);color:rgba(255,255,255,.6);padding:56px 0 24px;">
  <div class="container">
    <div class="row g-4 mb-5">
      <div class="col-lg-4">
        <div style="font-weight:800;color:#fff;font-size:1.05rem;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
          <i class="ri-school-line" style="color:var(--accent2);"></i>
          <?= htmlspecialchars($settings['school_name'] ?? 'School') ?>
        </div>
        <?php if (!empty($settings['school_motto'])): ?>
          <p style="font-size:.875rem;line-height:1.7;margin-bottom:16px;">"<?= htmlspecialchars($settings['school_motto']) ?>"</p>
        <?php endif; ?>
        <p style="font-size:.8rem;color:rgba(255,255,255,.35);">Empowering the next generation with quality education.</p>
      </div>
      <div class="col-lg-2 col-6">
        <div style="font-weight:700;color:#fff;margin-bottom:14px;font-size:.875rem;">Quick Links</div>
        <?php foreach (['#features'=>'Features','#sections'=>'Sections','#about'=>'About','#register'=>'Admissions'] as $href=>$label): ?>
          <div style="margin-bottom:8px;"><a href="<?= $href ?>" style="color:rgba(255,255,255,.55);font-size:.85rem;transition:.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.55)'"><?= $label ?></a></div>
        <?php endforeach; ?>
      </div>
      <div class="col-lg-2 col-6">
        <div style="font-weight:700;color:#fff;margin-bottom:14px;font-size:.875rem;">Portal</div>
        <div style="margin-bottom:8px;"><a href="<?= APP_URL ?>/login" style="color:rgba(255,255,255,.55);font-size:.85rem;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.55)'">Staff Login</a></div>
        <div style="margin-bottom:8px;"><a href="<?= APP_URL ?>/login" style="color:rgba(255,255,255,.55);font-size:.85rem;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.55)'">Student Login</a></div>
        <div style="margin-bottom:8px;"><a href="<?= APP_URL ?>/status" style="color:rgba(255,255,255,.55);font-size:.85rem;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.55)'">Check Status</a></div>
      </div>
      <div class="col-lg-4">
        <div style="font-weight:700;color:#fff;margin-bottom:14px;font-size:.875rem;">Contact Us</div>
        <?php if (!empty($settings['school_address'])): ?>
          <div style="display:flex;gap:8px;margin-bottom:10px;font-size:.85rem;"><i class="ri-map-pin-line" style="color:var(--accent2);flex-shrink:0;margin-top:2px;"></i><?= htmlspecialchars($settings['school_address']) ?></div>
        <?php endif; ?>
        <?php if (!empty($settings['school_phone'])): ?>
          <div style="display:flex;gap:8px;margin-bottom:10px;font-size:.85rem;"><i class="ri-phone-line" style="color:var(--accent2);"></i><?= htmlspecialchars($settings['school_phone']) ?></div>
        <?php endif; ?>
        <?php if (!empty($settings['school_email'])): ?>
          <div style="display:flex;gap:8px;font-size:.85rem;"><i class="ri-mail-line" style="color:var(--accent2);"></i><?= htmlspecialchars($settings['school_email']) ?></div>
        <?php endif; ?>
      </div>
    </div>
    <div style="border-top:1px solid rgba(255,255,255,.08);padding-top:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <div style="font-size:.8rem;">© <?= date('Y') ?> <?= htmlspecialchars($settings['school_name'] ?? 'School') ?>. All rights reserved.</div>
      <a href="<?= APP_URL ?>/login" style="background:var(--accent);color:#fff;padding:9px 22px;border-radius:8px;font-weight:700;font-size:.85rem;">Staff / Student Login →</a>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const t = document.querySelector(a.getAttribute('href'));
    if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth' }); }
  });
});

// Mobile nav toggle
const navToggle = document.getElementById('navToggle');
const navToggleIcon = document.getElementById('navToggleIcon');
const mobileNavPanel = document.getElementById('mobileNavPanel');
function closeMobileNav() {
  mobileNavPanel.classList.remove('open');
  navToggle.setAttribute('aria-expanded', 'false');
  navToggleIcon.className = 'ri-menu-line';
}
navToggle?.addEventListener('click', () => {
  const isOpen = mobileNavPanel.classList.toggle('open');
  navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  navToggleIcon.className = isOpen ? 'ri-close-line' : 'ri-menu-line';
});
mobileNavPanel?.querySelectorAll('a').forEach(a => a.addEventListener('click', closeMobileNav));
document.addEventListener('click', e => {
  if (mobileNavPanel.classList.contains('open') && !mobileNavPanel.contains(e.target) && e.target !== navToggle && !navToggle.contains(e.target)) {
    closeMobileNav();
  }
});

// Count-up
const counters = document.querySelectorAll('.stat-num[data-count]');
const io = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (!entry.isIntersecting) return;
    const el = entry.target, target = parseInt(el.dataset.count);
    let n = 0; const step = Math.max(1, Math.ceil(target / 60));
    const t = setInterval(() => {
      n = Math.min(n + step, target);
      el.textContent = n.toLocaleString() + '+';
      if (n >= target) clearInterval(t);
    }, 30);
    io.unobserve(el);
  });
}, { threshold: 0.5 });
counters.forEach(c => io.observe(c));

// Role-based dynamic form fields
document.getElementById('roleSelect')?.addEventListener('change', function() {
  const selected = this.options[this.selectedIndex];
  const fields = JSON.parse(selected.dataset.fields || '[]');
  const roleName = selected.dataset.role || '';
  
  // Hide all dynamic fields
  document.querySelectorAll('#dynamicFields [data-field]').forEach(div => {
    div.classList.add('d-none');
    div.querySelector('input, select, textarea')?.removeAttribute('required');
  });

  // Show required ones
  fields.forEach(f => {
    const div = document.querySelector(`#dynamicFields [data-field="${f}"]`);
    if (div) {
      div.classList.remove('d-none');
    }
  });

  // Toggle children section for student/parent roles
  const childrenSection = document.getElementById('childrenSection');
  if (roleName === 'student' || roleName === 'parent') {
    childrenSection.classList.remove('d-none');
  } else {
    childrenSection.classList.add('d-none');
  }
});

// Multi-child management
let childIndex = 1;
document.getElementById('addChildBtn')?.addEventListener('click', function() {
  const container = document.getElementById('childrenContainer');
  const template = container.querySelector('.child-entry').cloneNode(true);
  
  // Update all name attributes with the new index
  template.querySelectorAll('[name]').forEach(el => {
    el.name = el.name.replace(/children\[\d+\]/, `children[${childIndex}]`);
    el.value = '';
    if (el.tagName === 'SELECT') el.selectedIndex = 0;
  });
  template.querySelectorAll('input[type="file"]').forEach(el => el.value = '');
  template.dataset.index = childIndex;
  
  // Show the remove button
  const removeBtn = template.querySelector('.remove-child');
  removeBtn.classList.remove('d-none');
  
  container.appendChild(template);
  childIndex++;
});

document.getElementById('childrenContainer')?.addEventListener('click', function(e) {
  if (e.target.classList.contains('remove-child') || e.target.closest('.remove-child')) {
    const btn = e.target.classList.contains('remove-child') ? e.target : e.target.closest('.remove-child');
    const entry = btn.closest('.child-entry');
    if (document.querySelectorAll('.child-entry').length > 1) {
      entry.remove();
    }
  }
});

function previewImage(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const preview = document.getElementById('imagePreview');
      preview.classList.remove('d-none');
      preview.querySelector('img').src = e.target.result;
    }
    reader.readAsDataURL(input.files[0]);
  }
}
</script>
</body>
</html>
