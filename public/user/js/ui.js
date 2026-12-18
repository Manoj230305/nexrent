/* ==========================================================================
   NexRent User Portal - UI, Smooth Scroll Reveals, Parallax, Selects & Live Search
   ========================================================================== */
(function (window, document) {
  'use strict';

  let revealObserver = null;

  function escapeHtml(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text ?? '').replace(/[&<>"']/g, function (m) {
      return map[m];
    });
  }

  function showToast(message, type) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = 'toast ' + (type === 'success' ? 'toast-success' : '');
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(function () {
      toast.remove();
    }, 3500);
  }

  function revealElements(root) {
    const targets = (root || document).querySelectorAll('[data-reveal]');
    if (!targets.length) return;

    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      targets.forEach(function (el) {
        el.classList.add('is-revealed');
      });
      return;
    }

    if (!revealObserver) {
      revealObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          const delay = Number(el.getAttribute('data-reveal-delay') || 0);
          if (delay > 0) {
            el.style.transitionDelay = delay + 'ms';
          }
          el.classList.add('is-revealed');
          revealObserver.unobserve(el);
        });
      }, { threshold: 0.04, rootMargin: '0px 0px -8px 0px' });
    }

    targets.forEach(function (el) {
      if (el.classList.contains('is-revealed')) return;
      const rect = el.getBoundingClientRect();
      if (rect.top < window.innerHeight * 0.96) {
        const delay = Number(el.getAttribute('data-reveal-delay') || 0);
        if (delay > 0) el.style.transitionDelay = delay + 'ms';
        el.classList.add('is-revealed');
      } else {
        revealObserver.observe(el);
      }
    });
  }

  function initScrollEffects() {
    const header = document.getElementById('site-header');
    const heroBg = document.querySelector('[data-parallax]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let ticking = false;

    function updateOnScroll() {
      const y = window.scrollY || window.pageYOffset || 0;
      if (header) {
        header.classList.toggle('is-scrolled', y > 18);
      }
      if (heroBg && !reduced && y < 960) {
        const offset = Math.min(54, y * 0.08);
        const scale = (1.03 + Math.min(0.06, y * 0.00012)).toFixed(4);
        heroBg.style.transform = 'scale(' + scale + ') translate3d(0, ' + offset.toFixed(1) + 'px, 0)';
      }
      ticking = false;
    }

    window.addEventListener('scroll', function () {
      if (!ticking) {
        window.requestAnimationFrame(updateOnScroll);
        ticking = true;
      }
    }, { passive: true });

    updateOnScroll();
  }

  function initMobileNav() {
    const header = document.getElementById('site-header');
    const menuBtn = document.getElementById('mobile-menu-toggle');
    if (!header || !menuBtn) return;

    menuBtn.addEventListener('click', function () {
      const isOpen = header.classList.toggle('nav-open');
      menuBtn.setAttribute('aria-expanded', String(isOpen));
    });

    header.querySelectorAll('.nav-link').forEach(function (link) {
      link.addEventListener('click', function () {
        header.classList.remove('nav-open');
        menuBtn.setAttribute('aria-expanded', 'false');
      });
    });
  }

  function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const targetId = btn.getAttribute('data-toggle-password');
        const input = document.getElementById(targetId);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
      });
    });
  }

  function closeAllCustomSelects(exceptWrapper) {
    document.querySelectorAll('.custom-select.is-open').forEach(function (wrapper) {
      if (wrapper === exceptWrapper) return;
      wrapper.classList.remove('is-open');
      const trigger = wrapper.querySelector('.custom-select-trigger');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
      const searchField = wrapper.closest('.search-field');
      if (searchField) searchField.classList.remove('is-dropdown-open');
    });
  }

  function syncCustomSelect(selectEl) {
    const wrapper = selectEl._customSelectWrapper;
    if (!wrapper) return;
    const selectedOption = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];
    const labelEl = wrapper.querySelector('.custom-select-label');
    if (labelEl && selectedOption) {
      labelEl.textContent = selectedOption.textContent;
    }
    wrapper.querySelectorAll('.custom-select-option').forEach(function (optBtn) {
      const isSelected = optBtn.getAttribute('data-value') === selectEl.value;
      optBtn.classList.toggle('is-selected', isSelected);
      optBtn.setAttribute('aria-selected', String(isSelected));
    });
  }

  function initCustomSelects() {
    const selects = document.querySelectorAll('select:not(.custom-select-native)');
    if (!selects.length) return;

    selects.forEach(function (selectEl) {
      selectEl.classList.add('custom-select-native');
      selectEl.setAttribute('tabindex', '-1');

      const wrapper = document.createElement('div');
      wrapper.className = 'custom-select';
      if (selectEl.classList.contains('sort-select')) {
        wrapper.classList.add('variant-sort');
      } else if (selectEl.classList.contains('form-control')) {
        wrapper.classList.add('variant-form');
      }

      const selectedOption = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];

      const trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'custom-select-trigger';
      trigger.setAttribute('aria-haspopup', 'listbox');
      trigger.setAttribute('aria-expanded', 'false');
      if (selectEl.getAttribute('aria-label')) {
        trigger.setAttribute('aria-label', selectEl.getAttribute('aria-label'));
      }
      trigger.innerHTML =
        '<span class="custom-select-label">' +
        (selectedOption ? escapeHtml(selectedOption.textContent) : '') +
        '</span>' +
        '<svg class="custom-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';

      const menu = document.createElement('div');
      menu.className = 'custom-select-menu';
      menu.setAttribute('role', 'listbox');

      Array.prototype.forEach.call(selectEl.options, function (option) {
        const optBtn = document.createElement('button');
        optBtn.type = 'button';
        optBtn.className = 'custom-select-option' + (option.value === selectEl.value ? ' is-selected' : '');
        optBtn.setAttribute('role', 'option');
        optBtn.setAttribute('data-value', option.value);
        optBtn.setAttribute('aria-selected', String(option.value === selectEl.value));
        optBtn.innerHTML =
          '<span>' + escapeHtml(option.textContent) + '</span>' +
          '<svg class="custom-select-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

        optBtn.addEventListener('click', function () {
          const changed = selectEl.value !== option.value;
          selectEl.value = option.value;
          syncCustomSelect(selectEl);
          closeAllCustomSelects();
          trigger.focus();
          if (changed) {
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
          }
        });

        menu.appendChild(optBtn);
      });

      trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        const willOpen = !wrapper.classList.contains('is-open');
        closeAllCustomSelects(wrapper);
        wrapper.classList.toggle('is-open', willOpen);
        trigger.setAttribute('aria-expanded', String(willOpen));
        const searchField = wrapper.closest('.search-field');
        if (searchField) searchField.classList.toggle('is-dropdown-open', willOpen);
      });

      selectEl.addEventListener('change', function () {
        syncCustomSelect(selectEl);
      });

      wrapper.appendChild(trigger);
      wrapper.appendChild(menu);
      selectEl.parentNode.insertBefore(wrapper, selectEl.nextSibling);
      selectEl._customSelectWrapper = wrapper;
    });

    if (!document._rentnestSelectOutsideBound) {
      document.addEventListener('click', function (e) {
        if (!e.target.closest('.custom-select')) {
          closeAllCustomSelects();
        }
      });
      document._rentnestSelectOutsideBound = true;
    }
  }

  function initAutoDismissToasts() {
    document.querySelectorAll('#toast-container .toast').forEach(function (t) {
      setTimeout(function () {
        t.remove();
      }, 3600);
    });
  }

  function initLivePropertySearch() {
    const form = document.getElementById('filter-form');
    const searchInput = document.getElementById('filter-search');
    if (!form || !searchInput) return;

    let timer = null;
    let controller = null;

    async function runSearch() {
      const params = new URLSearchParams();
      new FormData(form).forEach(function (val, key) {
        const s = String(val ?? '').trim();
        if (s !== '') params.set(key, s);
      });
      const availToggle = document.getElementById('filter-available-only');
      if (availToggle && availToggle.checked) {
        params.set('available_only', '1');
      }
      const sortEl = document.getElementById('sort-select');
      if (sortEl && sortEl.value) {
        params.set('sort', sortEl.value);
      }

      const baseUrl = form.getAttribute('action') || window.location.pathname;
      const qs = params.toString();
      const targetUrl = qs ? baseUrl + '?' + qs : baseUrl;

      if (controller) controller.abort();
      controller = new AbortController();

      try {
        const res = await fetch(targetUrl, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          signal: controller.signal
        });
        if (!res.ok) return;

        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');

        const curCount = document.getElementById('results-count');
        const nxtCount = doc.getElementById('results-count');
        if (curCount && nxtCount) curCount.innerHTML = nxtCount.innerHTML;

        const curGrid = document.getElementById('properties-grid');
        const curEmpty = document.getElementById('properties-empty-state');
        const currentContainer = (curGrid || curEmpty)?.parentElement;
        const nxtGrid = doc.getElementById('properties-grid');
        const nxtEmpty = doc.getElementById('properties-empty-state');
        const nxtPagination = doc.querySelector('.pagination-bar');

        if (currentContainer) {
          const isListView = curGrid ? curGrid.classList.contains('is-list-view') : false;
          if (curGrid) curGrid.remove();
          if (curEmpty) curEmpty.remove();
          currentContainer.querySelectorAll('.pagination-bar').forEach(function (el) { el.remove(); });

          if (nxtGrid) {
            const importedGrid = document.importNode(nxtGrid, true);
            if (isListView) importedGrid.classList.add('is-list-view');
            currentContainer.appendChild(importedGrid);
            revealElements(importedGrid);
          } else if (nxtEmpty) {
            currentContainer.appendChild(document.importNode(nxtEmpty, true));
          }
          if (nxtPagination) {
            currentContainer.appendChild(document.importNode(nxtPagination, true));
          }
        }

        window.history.replaceState({}, '', targetUrl);
      } catch (err) {
        if (err && err.name !== 'AbortError') {
          // Ignore transient abort
        }
      }
    }

    searchInput.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(runSearch, 260);
    });

    searchInput.addEventListener('search', function () {
      clearTimeout(timer);
      runSearch();
    });
  }

  function initFaqAccordion() {
    const items = document.querySelectorAll('.faq-item');
    if (!items.length) return;

    items.forEach(function (item) {
      const btn = item.querySelector('.faq-trigger');
      if (!btn) return;
      btn.addEventListener('click', function () {
        const willOpen = !item.classList.contains('is-open');
        items.forEach(function (other) {
          other.classList.remove('is-open');
          const otherBtn = other.querySelector('.faq-trigger');
          if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
        });
        if (willOpen) {
          item.classList.add('is-open');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.documentElement.classList.add('has-reveal');
    initMobileNav();
    initPasswordToggles();
    initCustomSelects();
    initLivePropertySearch();
    initAutoDismissToasts();
    initFaqAccordion();
    initScrollEffects();
    revealElements(document);
  });

  window.RentNestUserUI = {
    showToast: showToast,
    escapeHtml: escapeHtml
  };
})(window, document);
