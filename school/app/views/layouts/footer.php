<?php if (\middleware\Auth::check()): ?>
</main><!-- /#main -->
<?php endif; ?>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Enhanced Master JS -->
<script src="<?= APP_URL ?>/public/js/main.js?v=<?= filemtime(ROOT.'/public/js/main.js') ?>"></script>

<script>
// ── Sidebar: re-sync state after Bootstrap JS loads (mobile-aware) ──
(function() {
  const sidebar   = document.getElementById('sidebar');
  const topbar    = document.getElementById('topbar');
  const main      = document.getElementById('main');
  const overlay   = document.getElementById('sidebar-overlay');
  const toggleBtn = document.getElementById('toggle-sidebar');
  if (!sidebar || !toggleBtn) return;

  const isMobile = () => window.innerWidth < 768;

  function openMobileSidebar() {
    sidebar.classList.add('mobile-open');
    overlay && overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
  function closeMobileSidebar() {
    sidebar.classList.remove('mobile-open');
    overlay && overlay.classList.remove('active');
    document.body.style.overflow = '';
  }

  // Overlay tap to close (in case header script hasn't attached yet)
  if (overlay && !overlay._overlayBound) {
    overlay.addEventListener('click', closeMobileSidebar);
    overlay._overlayBound = true;
  }
})();

// ── Theme toggle ──
(function() {
  const themeToggle = document.getElementById('theme-toggle');
  if (!themeToggle) return;

  const applyTheme = (isDark) => {
    document.documentElement.classList.toggle('dark-theme', isDark);
    document.body.classList.toggle('dark-theme', isDark);
    themeToggle.setAttribute('title', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
    themeToggle.innerHTML = isDark
      ? '<i class="ri-sun-line" style="color:#fbbf24;"></i>'
      : '<i class="ri-moon-line"></i>';
    // Update Chart.js charts if any are on page
    if (window.Chart) {
      const textColor   = isDark ? '#94a3b8' : '#64748b';
      const gridColor   = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
      Chart.defaults.color         = textColor;
      Chart.defaults.borderColor   = gridColor;
      Object.values(Chart.instances || {}).forEach(chart => {
        if (chart.options.scales) {
          Object.values(chart.options.scales).forEach(scale => {
            if (scale.ticks)   scale.ticks.color   = textColor;
            if (scale.grid)    scale.grid.color     = gridColor;
          });
        }
        chart.update('none');
      });
    }
  };

  // Initial state — read from <html>, which the head-inline FOUC script sets
  // synchronously before <body> even exists. Reading from <body> here is a race:
  // this script runs before DOMContentLoaded, so <body> may not have the class
  // yet even though <html> correctly does, which would incorrectly strip it.
  applyTheme(document.documentElement.classList.contains('dark-theme'));

  themeToggle.addEventListener('click', () => {
    const isDark = !document.body.classList.contains('dark-theme');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    // Add transition class, remove it after animation
    document.body.classList.add('theme-transitioning');
    applyTheme(isDark);
    setTimeout(() => document.body.classList.remove('theme-transitioning'), 300);
    // Save per-user preference server-side
    var xhr = new XMLHttpRequest();
    xhr.open('POST', APP_URL + '/user/theme', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.send('theme=' + (isDark ? 'dark' : 'light') + '&csrf_token=' + encodeURIComponent((document.querySelector('meta[name="csrf-token"]') || {}).content || ''));
  });

  // Sync when OS preference changes (e.g. user switches system dark/light)
  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
      if (!localStorage.getItem('theme')) applyTheme(e.matches);
    });
  }
})();

// ── Chart.js: apply theme defaults on initial load ──
(function() {
  if (!window.Chart) return;
  const isDark = document.body.classList.contains('dark-theme');
  Chart.defaults.color       = isDark ? '#94a3b8' : '#64748b';
  Chart.defaults.borderColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
  Chart.defaults.font.family = "'Inter', sans-serif";
})();

// ── Replace Bootstrap alerts with SweetAlert toasts ──
(function() {
  document.querySelectorAll('.alert-success.alert-toast').forEach(el => {
    const msg = (el.dataset.msg || '').trim();
    el.remove();
    if (!msg) return;
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: msg,
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    });
  });

  document.querySelectorAll('.alert-danger.alert-toast').forEach(el => {
    const msg = (el.dataset.msg || '').trim();
    el.remove();
    if (!msg) return;
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: msg,
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 5000,
      timerProgressBar: true
    });
  });
})();

/* ── Auto-logout on 15min idle ── */
(function() {
  if (document.getElementById('main') === null) return;
  const LOGOUT_TIMEOUT = 900000; // 15 minutes
  const WARN_BEFORE    = 10000;  // warn 10s before logout
  var lastActivity = Date.now();
  var logoutWarning = null;
  var logoutInterval = null;

  function resetTimer() { lastActivity = Date.now(); }

  ['mousemove','mousedown','keydown','touchstart','scroll'].forEach(function(ev) {
    document.addEventListener(ev, resetTimer, { passive: true });
  });

  function checkIdle() {
    var elapsed = Date.now() - lastActivity;
    if (elapsed >= LOGOUT_TIMEOUT) {
      clearInterval(logoutInterval);
      if (logoutWarning) { logoutWarning.close(); logoutWarning = null; }
      window.location.href = APP_URL + '/logout';
      return;
    }
    if (elapsed >= LOGOUT_TIMEOUT - WARN_BEFORE && !logoutWarning) {
      logoutWarning = Swal.fire({
        icon: 'warning', title: 'Session expiring',
        text: 'You will be logged out due to inactivity',
        toast: true, position: 'top-end', timer: 9000,
        showConfirmButton: false, timerProgressBar: true
      });
    }
  }

  logoutInterval = setInterval(checkIdle, 2000);
})();
</script>

<script>
/* ============================================================
   SKELETON LOADER CONTROLLER
   ============================================================ */
(function () {
  const loader = document.getElementById('page-loader');
  if (!loader) return;

  // Apply current theme immediately to loader
  if (document.documentElement.classList.contains('dark-theme') ||
      document.body.classList.contains('dark-theme')) {
    document.body.classList.add('dark-theme');
  }

  // ── Hide the loader once the page is fully ready ──
  function hideLoader() {
    loader.classList.remove('visible');
    // Remove from DOM after transition to free resources
    setTimeout(() => { loader.style.display = 'none'; }, 200);
  }

  // If page is already fully loaded (cached), hide immediately
  if (document.readyState === 'complete') {
    hideLoader();
  } else {
    // Hide as soon as everything (images, scripts) is loaded
    window.addEventListener('load', hideLoader);
    // Fallback: hide after 4s max no matter what
    setTimeout(hideLoader, 4000);
  }

  // ── Show the loader when navigating away ──
  function showLoader() {
    loader.style.display = 'flex';
    // Force reflow then fade in
    requestAnimationFrame(() => {
      requestAnimationFrame(() => loader.classList.add('visible'));
    });
  }

  // Intercept all internal link clicks
  document.addEventListener('click', function (e) {
    const link = e.target.closest('a[href]');
    if (!link) return;

    const href = link.getAttribute('href');
    if (!href) return;

    // Skip: anchors, javascript:, external, modal triggers
    if (href.startsWith('#'))       return;
    if (href.startsWith('javascript')) return;
    if (link.target === '_blank')   return;
    if (link.dataset.bsToggle)      return; // Bootstrap modal/dropdown triggers

    // Sidebar links are htmx-boosted (swap #main only) unless explicitly opted
    // out (logout, file-download links) — those fall through to the full skeleton.
    if (link.closest('#sidebar') && link.getAttribute('hx-boost') !== 'false') return;

    // Only show for same-origin navigation
    try {
      const url = new URL(href, window.location.origin);
      if (url.origin !== window.location.origin) return;
    } catch (err) { return; }

    showLoader();
  });

  // Show on form submissions (POST navigations)
  document.addEventListener('submit', function (e) {
    const form = e.target;
    // Skip forms that use fetch/XHR or open in new tab
    if (form.target === '_blank') return;
    showLoader();
  });

  // Show on browser back/forward button
  window.addEventListener('pageshow', function (e) {
    // e.persisted = true means restored from bfcache
    if (e.persisted) hideLoader();
  });
})();
</script>

<script>
// ── Brand color live preview (used on super_admin / proprietor dashboards) ──
function liveColorPreview(input) {
  const val = input.value;
  const root = document.documentElement.style;
  const darken = (hex, f) => {
    const r = Math.max(0, Math.round(parseInt(hex.slice(1,3),16) * f));
    const g = Math.max(0, Math.round(parseInt(hex.slice(3,5),16) * f));
    const b = Math.max(0, Math.round(parseInt(hex.slice(5,7),16) * f));
    return '#' + [r,g,b].map(x => x.toString(16).padStart(2,'0')).join('');
  };
  const rgba = (hex, a) => {
    const r = parseInt(hex.slice(1,3),16);
    const g = parseInt(hex.slice(3,5),16);
    const b = parseInt(hex.slice(5,7),16);
    return `rgba(${r},${g},${b},${a})`;
  };
  switch (input.name) {
    case 'color_primary':
      root.setProperty('--primary',      val);
      root.setProperty('--primary-dark', darken(val, 0.72));
      root.setProperty('--primary-light',rgba(val, 0.12));
      root.setProperty('--primary-glow', rgba(val, 0.30));
      root.setProperty('--sidebar-bg',   darken(val, 0.17));
      root.setProperty('--sidebar-bg-2', darken(val, 0.22));
      break;
    case 'color_maroon':
      root.setProperty('--maroon',       val);
      root.setProperty('--maroon-light', rgba(val, 0.12));
      break;
    case 'color_red':
      root.setProperty('--red', val);
      break;
    case 'color_white':
      root.setProperty('--white', val);
      break;
  }
}

// ── Live/debounced search on GET filter forms ──
(function () {
  let debounceTimer = null;

  document.querySelectorAll('form[method="GET"]').forEach(function (form) {
    // Debounce text search inputs
    form.querySelectorAll('input[name="search"], input[type="search"]').forEach(function (input) {
      input.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () { form.submit(); }, 400);
      });
    });

    // Immediate submit for filter selects (section, class, term, etc.)
    form.querySelectorAll('select').forEach(function (sel) {
      sel.addEventListener('change', function () {
        clearTimeout(debounceTimer);
        form.submit();
      });
    });
  });
})();
</script>

<script>
// ── Submit button loading state (prevent double-submit) ──
(function () {
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form.dataset.noSpinner) return;         // opt-out per form
    if (form.target === '_blank') return;

    const btn = form.querySelector('[type="submit"]:not([data-no-spinner])');
    if (!btn || btn.disabled) return;

    btn.disabled = true;
    btn.dataset.originalHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Please wait…';
  });

  // Re-enable buttons when page is restored from bfcache (back button)
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('[type="submit"][data-original-html]').forEach(function (btn) {
      btn.innerHTML  = btn.dataset.originalHtml;
      btn.disabled   = false;
      delete btn.dataset.originalHtml;
    });
  });
})();
</script>

<script>
/* ============================================================
   HTMX-BOOSTED SIDEBAR NAVIGATION
   Sidebar links swap #main only (see header.php's <ul class="nav-menu">
   hx-boost attrs) — the sidebar/topbar DOM is never rebuilt, so we
   re-sync in JS what the server would otherwise have baked into the
   sidebar markup on every full request: which link is "active", and
   which submenu should be "open".
   ============================================================ */
(function () {
  const progressBar = document.getElementById('htmx-progress-bar');
  if (!progressBar || !window.htmx) return;

  document.body.addEventListener('htmx:beforeRequest', function (e) {
    if (!e.target.closest || !e.target.closest('#sidebar')) return;
    progressBar.classList.add('visible');
  });
  document.body.addEventListener('htmx:afterRequest', function (e) {
    if (!e.target.closest || !e.target.closest('#sidebar')) return;
    progressBar.classList.remove('visible');
  });

  function resyncSidebarActiveState() {
    const path = window.location.pathname + window.location.search;
    document.querySelectorAll('#sidebar .nav-item.open').forEach(el => el.classList.remove('open'));
    document.querySelectorAll('#sidebar .nav-link-item.active, #sidebar .nav-link-item.parent-active')
      .forEach(el => el.classList.remove('active', 'parent-active'));

    document.querySelectorAll('#sidebar a.nav-link-item[href]').forEach(a => {
      let hrefPath;
      try { hrefPath = new URL(a.getAttribute('href'), window.location.origin).pathname; }
      catch (err) { return; }
      if (!hrefPath || !path.includes(hrefPath)) return;

      a.classList.add('active');
      const submenu = a.closest('.nav-sub');
      if (!submenu) return;
      const parentItem = submenu.closest('.nav-item');
      if (!parentItem) return;
      parentItem.classList.add('open');
      const parentLink = parentItem.querySelector(':scope > .nav-link-item');
      if (parentLink) parentLink.classList.add('parent-active');
    });
  }

  // Re-run one-time init routines against the freshly-swapped #main content,
  // since DOMContentLoaded (which normally drives these) only fires once.
  document.body.addEventListener('htmx:afterSettle', function (e) {
    if (!e.target || e.target.id !== 'main') return;
    resyncSidebarActiveState();
    if (typeof window.animateCountUp === 'function') window.animateCountUp();
    document.querySelectorAll('#main [data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
  });
})();
</script>
</body>
</html>
