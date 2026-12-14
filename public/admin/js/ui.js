/* ==========================================================================
   NexRent Admin Portal - UI Shell, Modals, Toasts & Custom Select Enhancer
   ========================================================================== */
(function (window, document) {
  'use strict';

  const ICONS = {
    close: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`,
    chevronDown: `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>`,
    check: `<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`,
    alert: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`
  };

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function ensureToastContainer() {
    let container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  function showToast(message, type = 'success') {
    const container = ensureToastContainer();
    const toast = document.createElement('div');
    toast.className = `toast ${type === 'error' ? 'toast-error' : type === 'warning' ? 'toast-warning' : ''}`;
    toast.setAttribute('role', 'status');
    const iconSvg = type === 'error' || type === 'warning' ? ICONS.alert : ICONS.check;
    toast.innerHTML = `
      <span class="toast-icon" aria-hidden="true">${iconSvg}</span>
      <span class="toast-msg">${escapeHtml(message)}</span>
      <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
    `;
    toast.querySelector('.toast-close').addEventListener('click', () => toast.remove());
    container.appendChild(toast);
    setTimeout(() => {
      if (toast.parentNode) toast.remove();
    }, 3600);
  }

  function ensureModalRoot() {
    let root = document.getElementById('sharedModalBackdrop');
    if (!root) {
      root = document.createElement('div');
      root.id = 'sharedModalBackdrop';
      root.className = 'modal-backdrop';
      root.innerHTML = `
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="sharedModalTitle">
          <div class="modal-header">
            <h3 class="modal-title" id="sharedModalTitle">Details</h3>
            <button type="button" class="modal-close" id="sharedModalClose" aria-label="Close modal">${ICONS.close}</button>
          </div>
          <div class="modal-body" id="sharedModalBody"></div>
          <div class="modal-footer" id="sharedModalFooter"></div>
        </div>
      `;
      document.body.appendChild(root);

      root.addEventListener('click', (e) => {
        if (e.target === root) closeModal();
      });
      root.querySelector('#sharedModalClose').addEventListener('click', closeModal);
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && root.classList.contains('open')) closeModal();
      });
    }
    return root;
  }

  function openModal({ title, bodyHtml, footerHtml = '', small = false }) {
    const root = ensureModalRoot();
    const modal = root.querySelector('.modal');
    modal.classList.toggle('modal-sm', Boolean(small));
    root.querySelector('#sharedModalTitle').textContent = title;
    root.querySelector('#sharedModalBody').innerHTML = bodyHtml;
    const footerEl = root.querySelector('#sharedModalFooter');
    if (footerHtml) {
      footerEl.innerHTML = footerHtml;
      footerEl.classList.remove('hidden');
    } else {
      footerEl.innerHTML = '';
      footerEl.classList.add('hidden');
    }
    root.classList.add('open');
  }

  function closeModal() {
    const root = document.getElementById('sharedModalBackdrop');
    if (root) root.classList.remove('open');
  }

  function bindShellEvents() {
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openBtn = document.getElementById('mobileMenuBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');

    function closeSidebar() {
      if (sidebar) sidebar.classList.remove('open');
      if (backdrop) backdrop.classList.remove('open');
    }

    if (openBtn && sidebar && backdrop) {
      openBtn.addEventListener('click', () => {
        sidebar.classList.add('open');
        backdrop.classList.add('open');
      });
      backdrop.addEventListener('click', closeSidebar);
    }
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);

    const notifTrigger = document.getElementById('notifTrigger');
    const notifMenu = document.getElementById('notifMenu');
    const profileTrigger = document.getElementById('profileTrigger');
    const profileMenu = document.getElementById('profileMenu');

    function closeMenus() {
      if (notifMenu) notifMenu.classList.remove('open');
      if (profileMenu) profileMenu.classList.remove('open');
      if (notifTrigger) notifTrigger.setAttribute('aria-expanded', 'false');
      if (profileTrigger) profileTrigger.setAttribute('aria-expanded', 'false');
    }

    if (notifTrigger && notifMenu) {
      notifTrigger.addEventListener('click', (e) => {
        e.stopPropagation();
        const willOpen = !notifMenu.classList.contains('open');
        closeMenus();
        if (willOpen) {
          notifMenu.classList.add('open');
          notifTrigger.setAttribute('aria-expanded', 'true');
        }
      });
    }

    if (profileTrigger && profileMenu) {
      profileTrigger.addEventListener('click', (e) => {
        e.stopPropagation();
        const willOpen = !profileMenu.classList.contains('open');
        closeMenus();
        if (willOpen) {
          profileMenu.classList.add('open');
          profileTrigger.setAttribute('aria-expanded', 'true');
        }
      });
    }

    document.addEventListener('click', (e) => {
      if (!e.target.closest('.dropdown')) closeMenus();
    });
  }

  function enhanceSelect(select) {
    if (!select || select.dataset.rnEnhanced === 'true') return;
    select.dataset.rnEnhanced = 'true';

    const isFormSelect = select.classList.contains('form-control');
    const wrap = document.createElement('div');
    wrap.className = `rn-select-wrap ${isFormSelect ? 'full is-form-select' : ''}`;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'rn-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    if (select.getAttribute('aria-label')) {
      trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
    }

    const labelSpan = document.createElement('span');
    labelSpan.className = 'rn-select-label';
    const chevronSpan = document.createElement('span');
    chevronSpan.className = 'rn-select-chevron';
    chevronSpan.innerHTML = ICONS.chevronDown;
    trigger.appendChild(labelSpan);
    trigger.appendChild(chevronSpan);

    const menu = document.createElement('div');
    menu.className = 'rn-select-menu';
    menu.setAttribute('role', 'listbox');

    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(select);
    select.classList.add('rn-select-native-hidden');
    select.tabIndex = -1;
    wrap.appendChild(trigger);
    wrap.appendChild(menu);

    function syncVisuals() {
      const selectedOpt = select.options[select.selectedIndex];
      const text = selectedOpt ? selectedOpt.textContent : 'Select...';
      labelSpan.textContent = text;
      labelSpan.classList.toggle('placeholder', !select.value);
      trigger.disabled = select.disabled;
      wrap.classList.toggle('is-invalid', select.classList.contains('is-invalid'));

      menu.querySelectorAll('.rn-select-option').forEach((btn) => {
        const isSelected = btn.dataset.value === select.value;
        btn.classList.toggle('selected', isSelected);
        const checkSlot = btn.querySelector('.rn-select-check');
        if (checkSlot) {
          checkSlot.innerHTML = isSelected ? ICONS.check : '';
        }
      });
    }

    function rebuildOptions() {
      menu.innerHTML = '';
      const appendOptionBtn = (opt) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'rn-select-option';
        btn.setAttribute('role', 'option');
        btn.dataset.value = opt.value;
        btn.disabled = opt.disabled;
        btn.innerHTML = `<span>${escapeHtml(opt.textContent)}</span><span class="rn-select-check"></span>`;
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          if (opt.disabled) return;
          select.value = opt.value;
          select.dispatchEvent(new Event('change', { bubbles: true }));
          wrap.classList.remove('open');
          trigger.setAttribute('aria-expanded', 'false');
          syncVisuals();
        });
        menu.appendChild(btn);
      };

      Array.from(select.children).forEach((child) => {
        if (child.tagName === 'OPTGROUP') {
          const grp = document.createElement('div');
          grp.className = 'rn-select-group-label';
          grp.textContent = child.label;
          menu.appendChild(grp);
          Array.from(child.children).forEach((opt) => {
            if (opt.tagName === 'OPTION') appendOptionBtn(opt);
          });
        } else if (child.tagName === 'OPTION') {
          appendOptionBtn(child);
        }
      });

      syncVisuals();
    }

    const nativeDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    if (nativeDesc && nativeDesc.get && nativeDesc.set) {
      Object.defineProperty(select, 'value', {
        configurable: true,
        get() {
          return nativeDesc.get.call(this);
        },
        set(val) {
          nativeDesc.set.call(this, val);
          syncVisuals();
        }
      });
    }

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      if (select.disabled) return;
      const willOpen = !wrap.classList.contains('open');
      document.querySelectorAll('.rn-select-wrap.open').forEach((other) => {
        if (other !== wrap) {
          other.classList.remove('open');
          const ot = other.querySelector('.rn-select-trigger');
          if (ot) ot.setAttribute('aria-expanded', 'false');
        }
      });
      const rect = trigger.getBoundingClientRect();
      const spaceBelow = window.innerHeight - rect.bottom;
      wrap.classList.toggle('flip-up', willOpen && spaceBelow < 240 && rect.top > 240);
      wrap.classList.toggle('open', willOpen);
      trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });

    select.addEventListener('change', syncVisuals);
    const observer = new MutationObserver(rebuildOptions);
    observer.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'class'] });

    rebuildOptions();
  }

  function enhanceAllSelects() {
    document.querySelectorAll('select').forEach((sel) => enhanceSelect(sel));
  }

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.rn-select-wrap')) {
      document.querySelectorAll('.rn-select-wrap.open').forEach((w) => {
        w.classList.remove('open');
        const t = w.querySelector('.rn-select-trigger');
        if (t) t.setAttribute('aria-expanded', 'false');
      });
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.rn-select-wrap.open').forEach((w) => {
        w.classList.remove('open');
        const t = w.querySelector('.rn-select-trigger');
        if (t) t.setAttribute('aria-expanded', 'false');
      });
    }
  });

  function bindLiveToolbarSearch() {
    document.querySelectorAll('form.toolbar').forEach((form) => {
      const searchInput = form.querySelector('input[type="search"], input[name="q"]');
      const card = form.closest('.card');
      if (!searchInput || !card) return;

      let debounceTimer = null;
      let activeController = null;

      async function runLiveFilter() {
        const params = new URLSearchParams();
        new FormData(form).forEach((val, key) => {
          const strVal = String(val ?? '').trim();
          if (strVal !== '') {
            params.set(key, strVal);
          }
        });

        const baseUrl = form.getAttribute('action') || window.location.pathname;
        const queryString = params.toString();
        const targetUrl = queryString ? `${baseUrl}?${queryString}` : baseUrl;

        if (activeController) {
          activeController.abort();
        }
        activeController = new AbortController();

        try {
          card.style.opacity = '0.72';
          const res = await fetch(targetUrl, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
          });
          if (!res.ok) return;

          const html = await res.text();
          const doc = new DOMParser().parseFromString(html, 'text/html');
          const fetchedForm = doc.querySelector('form.toolbar');
          const fetchedCard = fetchedForm ? fetchedForm.closest('.card') : null;
          if (!fetchedCard) return;

          // Remove everything inside card after the toolbar form, then append fetched results
          while (form.nextElementSibling) {
            form.nextElementSibling.remove();
          }
          let sibling = fetchedForm.nextElementSibling;
          while (sibling) {
            const next = sibling.nextElementSibling;
            card.appendChild(document.importNode(sibling, true));
            sibling = next;
          }

          // Update optional count labels in page header
          ['propertiesCountLabel', 'tenantsCountLabel', 'rentCountLabel'].forEach((id) => {
            const cur = document.getElementById(id);
            const nxt = doc.getElementById(id);
            if (cur && nxt) cur.textContent = nxt.textContent;
          });

          // Sync Clear/Reset link visibility inside filter-group
          const curFilterGroup = form.querySelector('.filter-group');
          const nxtFilterGroup = fetchedForm.querySelector('.filter-group');
          if (curFilterGroup && nxtFilterGroup) {
            curFilterGroup.querySelectorAll('a.btn').forEach((a) => a.remove());
            nxtFilterGroup.querySelectorAll('a.btn').forEach((a) => {
              curFilterGroup.appendChild(document.importNode(a, true));
            });
          }

          window.history.replaceState({}, '', targetUrl);
        } catch (err) {
          if (err && err.name !== 'AbortError') {
            // Fallback silently on transient network interruption
          }
        } finally {
          card.style.opacity = '';
        }
      }

      searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(runLiveFilter, 260);
      });

      searchInput.addEventListener('search', () => {
        clearTimeout(debounceTimer);
        runLiveFilter();
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindShellEvents();
    bindLiveToolbarSearch();
    setTimeout(enhanceAllSelects, 0);

    document.querySelectorAll('#toastContainer .toast').forEach((t) => {
      const btn = t.querySelector('.toast-close');
      if (btn) btn.addEventListener('click', () => t.remove());
      setTimeout(() => {
        if (t.parentNode) t.remove();
      }, 3800);
    });
  });

  window.RentNestAdminUI = {
    openModal,
    closeModal,
    showToast,
    escapeHtml
  };
})(window, document);
