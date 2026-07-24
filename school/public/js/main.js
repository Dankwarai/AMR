/**
 * School Management System — Enhanced Frontend JS
 * Glassmorphism UI, animations, SweetAlert enhancements
 */

// ── Global SweetAlert2 Configuration ──
const Toast = Swal.mixin({
  toast: true,
  position: 'top-end',
  showConfirmButton: false,
  timer: 3500,
  timerProgressBar: true,
  didOpen: (toast) => {
    toast.addEventListener('mouseenter', Swal.stopTimer);
    toast.addEventListener('mouseleave', Swal.resumeTimer);
  }
});

// ── Notification Helpers ──
window.showToast = function(icon, title, message = '') {
  Toast.fire({ icon, title, text: message });
};

window.showSuccess = function(title, message = '') {
  showToast('success', title, message);
};

window.showError = function(title, message = '') {
  showToast('error', title, message);
};

window.showInfo = function(title, message = '') {
  showToast('info', title, message);
};

window.showWarning = function(title, message = '') {
  showToast('warning', title, message);
};

// ── Delete Confirmation (form submit) ──
window.confirmDeleteForm = function(form, name) {
  Swal.fire({
    title: 'Are you sure?',
    text: `"${name}" will be permanently deleted.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#DC2626',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, delete it!',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-danger px-4 py-2 rounded-3 fw-bold',
      cancelButton: 'btn btn-light px-4 py-2 rounded-3 fw-bold me-2',
      popup: 'rounded-4',
      title: 'fw-bold'
    },
    buttonsStyling: false
  }).then(result => { if (result.isConfirmed) form.submit(); });
};

// ── Delete Confirmation (anchor/href) ──
window.confirmDeleteHref = function(url, name) {
  Swal.fire({
    title: 'Are you sure?',
    text: `"${name}" will be permanently deleted.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#DC2626',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, delete it!',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-danger px-4 py-2 rounded-3 fw-bold',
      cancelButton: 'btn btn-light px-4 py-2 rounded-3 fw-bold me-2',
      popup: 'rounded-4',
      title: 'fw-bold'
    },
    buttonsStyling: false
  }).then(result => { if (result.isConfirmed) window.location.href = url; });
};

// ── Warning Action Confirmation (form submit) ──
window.confirmWarnForm = function(form, title, text, confirmText = 'Yes, proceed') {
  Swal.fire({
    title,
    text,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#D97706',
    cancelButtonColor: '#64748b',
    confirmButtonText: confirmText,
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-warning px-4 py-2 rounded-3 fw-bold',
      cancelButton: 'btn btn-light px-4 py-2 rounded-3 fw-bold me-2',
      popup: 'rounded-4',
      title: 'fw-bold'
    },
    buttonsStyling: false
  }).then(result => { if (result.isConfirmed) form.submit(); });
};

// ── Warning Action Confirmation (anchor/href) ──
window.confirmWarnHref = function(url, title, text, confirmText = 'Yes, proceed') {
  Swal.fire({
    title,
    text,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#D97706',
    cancelButtonColor: '#64748b',
    confirmButtonText: confirmText,
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-warning px-4 py-2 rounded-3 fw-bold',
      cancelButton: 'btn btn-light px-4 py-2 rounded-3 fw-bold me-2',
      popup: 'rounded-4',
      title: 'fw-bold'
    },
    buttonsStyling: false
  }).then(result => { if (result.isConfirmed) window.location.href = url; });
};

// ── Warning Action Confirmation (form submit) ──
window.confirmWarnSubmit = function(form, title, text, confirmText = 'Yes, proceed') {
  Swal.fire({
    title,
    text,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#D97706',
    cancelButtonColor: '#64748b',
    confirmButtonText: confirmText,
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-warning px-4 py-2 rounded-3 fw-bold',
      cancelButton: 'btn btn-light px-4 py-2 rounded-3 fw-bold me-2',
      popup: 'rounded-4',
      title: 'fw-bold'
    },
    buttonsStyling: false
  }).then(result => { if (result.isConfirmed) form.submit(); });
};

// ── Confirm Dialog ──
window.confirmAction = async function(options) {
  const {
    title = 'Are you sure?',
    text = '',
    icon = 'warning',
    confirmText = 'Yes, proceed',
    cancelText = 'Cancel',
    confirmColor = '#DC2626',
    callback = null
  } = options;

  const result = await Swal.fire({
    title,
    text,
    icon,
    showCancelButton: true,
    confirmButtonColor: confirmColor,
    cancelButtonColor: '#64748b',
    confirmButtonText: confirmText,
    cancelButtonText: cancelText,
    reverseButtons: true,
    customClass: {
      confirmButton: 'btn btn-danger px-4 py-2 rounded-3 fw-bold',
      cancelButton: 'btn btn-light px-4 py-2 rounded-3 fw-bold me-2',
      popup: 'rounded-4',
      title: 'fw-bold'
    },
    buttonsStyling: false
  });

  if (result.isConfirmed && callback) {
    callback();
  }
  return result;
};

// ── Scroll Reveal ──
function revealOnScroll() {
  document.querySelectorAll('.fade-in-section:not(.visible)').forEach(el => {
    const rect = el.getBoundingClientRect();
    const windowHeight = window.innerHeight;
    if (rect.top < windowHeight - 60) {
      el.classList.add('visible');
    }
  });
}

document.addEventListener('DOMContentLoaded', revealOnScroll);
window.addEventListener('scroll', revealOnScroll);

// ── Form validation with SweetAlert ──
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
      const requiredFields = this.querySelectorAll('[required]');
      let firstInvalid = null;
      requiredFields.forEach(field => {
        if (!field.value.trim()) {
          field.classList.add('is-invalid');
          if (!firstInvalid) firstInvalid = field;
        } else {
          field.classList.remove('is-invalid');
        }
      });

      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.focus();
        showWarning('Required Fields', 'Please fill in all required fields.');
      }
    });

    // Clear validation on input
    form.querySelectorAll('[required]').forEach(field => {
      field.addEventListener('input', () => {
        if (field.value.trim()) {
          field.classList.remove('is-invalid');
        }
      });
    });
  });
});

// ── Enhanced tooltip initialization ──
document.addEventListener('DOMContentLoaded', function() {
  const tooltipTriggers = document.querySelectorAll('[data-bs-toggle="tooltip"]');
  if (tooltipTriggers.length) {
    [...tooltipTriggers].map(el => new bootstrap.Tooltip(el));
  }
});

// ── Nav item click animation ──
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.nav-link-item').forEach(item => {
    item.addEventListener('click', function(e) {
      this.style.transform = 'scale(0.96)';
      setTimeout(() => { this.style.transform = ''; }, 150);
    });
  });
});

// ── Enhanced number count-up ──
function animateCountUp() {
  document.querySelectorAll('.stat-value[data-count]').forEach(el => {
    if (el.dataset.countAnimated) return;
    el.dataset.countAnimated = 'true';

    const target = +el.dataset.count;
    const prefix = el.dataset.prefix || '';
    let current = 0;
    const duration = 2000;
    const steps = 60;
    const increment = target / steps;
    const intervalTime = duration / steps;

    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        el.textContent = prefix + target.toLocaleString();
        clearInterval(timer);
      } else {
        el.textContent = prefix + Math.floor(current).toLocaleString();
      }
    }, intervalTime);
  });
}

document.addEventListener('DOMContentLoaded', animateCountUp);

// ── Sidebar enhancements ──
document.addEventListener('DOMContentLoaded', function() {
  const sidebar = document.getElementById('sidebar');

  // Collapse sidebar on mobile when clicking outside
  if (window.innerWidth <= 768) {
    document.addEventListener('click', function(e) {
      if (sidebar && sidebar.classList.contains('mobile-open') && !sidebar.contains(e.target) && !e.target.closest('#toggle-sidebar')) {
        sidebar.classList.remove('mobile-open');
      }
    });
  }

  // Tooltip for collapsed sidebar items
  if (sidebar) {
    const observer = new MutationObserver(() => {
      if (sidebar.classList.contains('collapsed')) {
        document.querySelectorAll('.nav-link-item').forEach(el => {
          el.setAttribute('data-bs-toggle', 'tooltip');
          el.setAttribute('data-bs-placement', 'right');
          el.setAttribute('title', el.querySelector('.nav-label')?.textContent || '');
        });
      } else {
        document.querySelectorAll('.nav-link-item').forEach(el => {
          el.removeAttribute('data-bs-toggle');
          el.removeAttribute('title');
        });
      }
    });
    observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
  }

  // ── Remove duplicate theme toggle handler — handled inline in footer.php ──
});
