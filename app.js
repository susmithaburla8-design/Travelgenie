/**
 * TravelGenie Core Frontend Interactivity, Validation, Animations & Fetch Helpers
 */

(function () {
  'use strict';

  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.addEventListener('DOMContentLoaded', () => {
    // Initialize AOS scroll reveals
    if (typeof AOS !== 'undefined') {
      AOS.init({
        duration: prefersReducedMotion ? 0 : 650,
        once: true,
        offset: 50,
        disable: prefersReducedMotion
      });
    }

    // Selective GSAP Hero Animation
    if (!prefersReducedMotion && typeof gsap !== 'undefined') {
      const heroEls = document.querySelectorAll('.tg-gsap-hero');
      if (heroEls.length > 0) {
        gsap.from(heroEls, {
          y: 26,
          opacity: 0,
          duration: 0.75,
          stagger: 0.12,
          ease: 'power3.out',
          clearProps: 'transform'
        });
      }
    }

    // Animated Counters
    const counters = document.querySelectorAll('[data-tg-counter]');
    if (counters.length > 0) {
      const animateCounter = (el) => {
        const target = parseFloat(el.getAttribute('data-tg-counter') || '0');
        const prefix = el.getAttribute('data-tg-prefix') || '';
        const suffix = el.getAttribute('data-tg-suffix') || '';
        if (prefersReducedMotion || isNaN(target)) {
          el.textContent = prefix + target.toLocaleString() + suffix;
          return;
        }
        let start = 0;
        const duration = 900;
        const startTime = performance.now();
        const step = (now) => {
          const progress = Math.min((now - startTime) / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          const current = Math.round(start + (target - start) * eased);
          el.textContent = prefix + current.toLocaleString() + suffix;
          if (progress < 1) {
            requestAnimationFrame(step);
          }
        };
        requestAnimationFrame(step);
      };

      if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries, obs) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              animateCounter(entry.target);
              obs.unobserve(entry.target);
            }
          });
        }, { threshold: 0.35 });
        counters.forEach((c) => observer.observe(c));
      } else {
        counters.forEach(animateCounter);
      }
    }

    // Auto-dismiss flash alerts after 5.5 seconds
    document.querySelectorAll('.tg-toast-container .alert').forEach((alertEl) => {
      setTimeout(() => {
        if (typeof bootstrap !== 'undefined') {
          const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
          bsAlert.close();
        }
      }, 5500);
    });

    // Global Bootstrap form validation hook
    document.querySelectorAll('.needs-validation').forEach((form) => {
      form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add('was-validated');
      });
    });

    // Confirm destructive actions
    document.querySelectorAll('[data-confirm]').forEach((el) => {
      el.addEventListener('click', (e) => {
        const msg = el.getAttribute('data-confirm') || 'Are you sure you want to continue?';
        if (!window.confirm(msg)) {
          e.preventDefault();
        }
      });
    });
  });

  // Global TravelGenie Utility Namespace
  window.TravelGenie = {
    apiFetch: async function (relativePath, options = {}) {
      const base = (window.TRAVELGENIE_BASE || '').replace(/\/$/, '');
      const url = base + '/' + relativePath.replace(/^\//, '');
      const headers = Object.assign({
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': window.TRAVELGENIE_CSRF || ''
      }, options.headers || {});

      if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
      }

      const res = await fetch(url, Object.assign({}, options, { headers }));
      const data = await res.json().catch(() => ({ ok: false, error: 'Invalid server response' }));
      if (!res.ok || data.ok === false) {
        throw new Error(data.error || ('Request failed (' + res.status + ')'));
      }
      return data;
    },

    toast: function (message, type = 'success') {
      let container = document.querySelector('.tg-toast-container');
      if (!container) {
        container = document.createElement('div');
        container.className = 'tg-toast-container position-fixed top-0 end-0 p-3';
        container.style.zIndex = '1090';
        container.style.marginTop = '72px';
        document.body.appendChild(container);
      }
      const alert = document.createElement('div');
      alert.className = `alert alert-${type} alert-dismissible fade show shadow-lg border-0 rounded-4 d-flex align-items-center gap-2 mb-2`;
      alert.setAttribute('role', 'alert');
      const icon = type === 'success' ? 'bi-check-circle-fill' : (type === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill');
      const iconEl = document.createElement('i');
      iconEl.className = 'bi ' + icon;
      const textEl = document.createElement('div');
      textEl.textContent = message;
      const closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'btn-close';
      closeBtn.setAttribute('data-bs-dismiss', 'alert');
      alert.append(iconEl, textEl, closeBtn);
      container.appendChild(alert);
      setTimeout(() => {
        if (typeof bootstrap !== 'undefined') {
          bootstrap.Alert.getOrCreateInstance(alert).close();
        } else {
          alert.remove();
        }
      }, 4500);
    }
  };
})();
