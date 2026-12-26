// Modern Web Guidance + CSP-safe progressive enhancement (no inline handlers)
(function () {
  // 1. Invoker Commands fallback for <button command="show-modal" commandfor="...">
  if (!('commandForElement' in HTMLButtonElement.prototype)) {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('button[command][commandfor]');
      if (!btn) return;
      const target = document.getElementById(btn.getAttribute('commandfor'));
      if (!target) return;
      const cmd = btn.getAttribute('command');
      if (cmd === 'show-modal' && typeof target.showModal === 'function') {
        target.showModal();
      } else if ((cmd === 'close' || cmd === 'request-close') && typeof target.close === 'function') {
        target.close(btn.value || '');
      }
    });
  }

  // 2. Dialog closedby="any" fallback + returnValue reset
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const outside = (e, dialog) => {
      const r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
      dialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e, dialog)) dialog.close(); });
    }
  }

  document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('close', () => {
      dialog.returnValue = '';
    });
  });

  // 3. Switch attribute accessibility fallback
  if (!('switch' in HTMLInputElement.prototype)) {
    document.querySelectorAll('input[type="checkbox"][switch]').forEach((el) => {
      el.setAttribute('role', 'switch');
      el.setAttribute('aria-checked', el.checked ? 'true' : 'false');
      el.addEventListener('change', () => {
        el.setAttribute('aria-checked', el.checked ? 'true' : 'false');
      });
    });
  }

  // 4. Desktop sidebar toggle + Mobile/Tablet Navigation Drawer (<dialog> + scroll-snap)
  const appShell = document.getElementById('app-shell');
  const sidebarToggleBtn = document.getElementById('sidebar-toggle-btn');
  const drawer = document.getElementById('mobile-drawer');

  if (appShell && sidebarToggleBtn) {
    if (localStorage.getItem('sidebar-collapsed') === '1') {
      appShell.classList.add('sidebar-collapsed');
    }

    sidebarToggleBtn.addEventListener('click', () => {
      if (window.innerWidth >= 992) {
        const collapsed = appShell.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
        sidebarToggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      } else if (drawer) {
        openDrawer();
      }
    });
  }

  let openDrawer = function () {};
  if (drawer) {
    const scroller = drawer.querySelector('.Drawer-scroller');
    const sheet = drawer.querySelector('.Drawer-sheet');
    const closeBtn = document.getElementById('drawer-close-btn');

    openDrawer = async function () {
      drawer.showModal();
      if (!CSS.supports('scroll-initial-target', 'nearest')) {
        scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'instant' });
        await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
      }
      scroller.scrollTo({ left: 0, behavior: 'auto' });
    };

    function closeDrawer() {
      scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'auto' });
    }

    if (!CSS.supports('animation-timeline: scroll()')) {
      scroller.addEventListener('scroll', () => {
        const ratio = 1 - scroller.scrollLeft / Math.max(1, sheet.offsetWidth);
        drawer.style.setProperty('--drawer-backdrop', String(Math.max(0, Math.min(1, ratio))));
      });
    }

    const visibleThreshold = 1 / Math.max(1, window.innerWidth);
    const observer = new IntersectionObserver(
      (entries) => {
        const entry = entries.at(-1);
        if (!entry) return;
        if (entry.intersectionRatio < visibleThreshold && drawer.open) {
          drawer.close();
          sidebarToggleBtn?.setAttribute('aria-expanded', 'false');
        }
        if (entry.intersectionRatio === 1) {
          sidebarToggleBtn?.setAttribute('aria-expanded', 'true');
        }
      },
      { root: drawer, threshold: [visibleThreshold, 1] }
    );
    observer.observe(sheet);

    closeBtn?.addEventListener('click', closeDrawer);
    drawer.addEventListener('click', (event) => {
      if (!sheet.contains(event.target)) closeDrawer();
    });
    drawer.addEventListener('cancel', (event) => {
      if (event.cancelable) {
        event.preventDefault();
        closeDrawer();
      }
    });
  }

  // 5. CSP-safe auto-submit select, confirm forms, View & Edit row modals
  document.addEventListener('click', (e) => {
    const viewBtn = e.target.closest('.js-view-row');
    if (viewBtn) {
      const dialog = document.getElementById('modal-detail-row');
      const titleEl = document.getElementById('modal-detail-title');
      const bodyEl = document.getElementById('modal-detail-body');
      if (!dialog || !bodyEl) return;
      if (titleEl) titleEl.textContent = viewBtn.getAttribute('data-view-title') || 'Detail Data';
      let data = {};
      try { data = JSON.parse(viewBtn.getAttribute('data-view-json') || '{}'); } catch {}
      bodyEl.innerHTML = '';
      Object.entries(data).forEach(([k, v]) => {
        const col = document.createElement('div');
        col.className = 'col-12 col-sm-6';

        const card = document.createElement('div');
        card.className = 'p-2 px-3 rounded-3 border bg-light h-100';

        const label = document.createElement('div');
        label.className = 'text-muted';
        label.style.fontSize = '0.72rem';
        label.style.fontWeight = '600';
        label.style.textTransform = 'uppercase';
        label.style.letterSpacing = '0.03em';
        label.textContent = k;

        const val = document.createElement('div');
        val.className = 'fw-semibold text-dark small mt-1 text-break';
        val.textContent = v === null || v === undefined || v === '' ? '-' : String(v);

        card.append(label, val);
        col.appendChild(card);
        bodyEl.appendChild(col);
      });
      dialog.showModal();
      return;
    }

    const editBtn = e.target.closest('.js-edit-row');
    if (editBtn) {
      const modalId = editBtn.getAttribute('data-edit-modal');
      const dialog = document.getElementById(modalId);
      if (!dialog) return;
      const form = dialog.querySelector('form');
      if (form) {
        form.setAttribute('action', editBtn.getAttribute('data-edit-url') || '');
        let data = {};
        try { data = JSON.parse(editBtn.getAttribute('data-edit-json') || '{}'); } catch {}
        Object.entries(data).forEach(([name, val]) => {
          if (Array.isArray(val)) {
            const checkboxes = form.querySelectorAll(`input[type="checkbox"][name="${name}[]"]`);
            checkboxes.forEach((cb) => {
              cb.checked = val.includes(cb.value);
            });
            return;
          }
          const field = form.elements.namedItem(name);
          if (!field) return;
          if (field.type === 'checkbox') {
            field.checked = Boolean(val);
          } else {
            field.value = val ?? '';
          }
        });
      }
      dialog.showModal();
    }
  });

  document.addEventListener('change', (e) => {
    const sel = e.target.closest('select[data-auto-submit="true"]');
    if (sel && sel.form) sel.form.submit();
  });

  let pendingConfirmForm = null;
  const confirmDialog = document.getElementById('modal-confirm-action');
  const confirmMessageEl = document.getElementById('confirm-action-message');
  const confirmProceedBtn = document.getElementById('btn-confirm-proceed');

  confirmProceedBtn?.addEventListener('click', () => {
    if (!pendingConfirmForm) return;
    const formToSubmit = pendingConfirmForm;
    pendingConfirmForm = null;
    confirmDialog?.close();
    formToSubmit.dataset.confirmed = '1';
    formToSubmit.submit();
  });

  confirmDialog?.addEventListener('close', () => {
    pendingConfirmForm = null;
  });

  document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirm]');
    if (!form) return;
    if (form.dataset.confirmed === '1') {
      delete form.dataset.confirmed;
      return;
    }
    e.preventDefault();
    if (confirmDialog && confirmMessageEl) {
      pendingConfirmForm = form;
      confirmMessageEl.textContent = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan?';
      confirmDialog.showModal();
    }
  });

  // 6. Popover toast notifications
  window.showModernToast = function (message, type = 'info') {
    const region = document.getElementById('toast-region');
    const live = document.getElementById('toast-live-fallback');
    if (!region) return;

    const toast = document.createElement('div');
    toast.className = 'toast-item';
    toast.setAttribute('popover', 'manual');
    toast.style.background = type === 'error' ? '#991b1b' : type === 'success' ? '#065f46' : '#1d2940';

    const span = document.createElement('span');
    span.className = 'small fw-medium';
    span.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn btn-sm btn-outline-light py-0 px-2';
    closeBtn.textContent = 'Tutup';
    closeBtn.addEventListener('click', () => {
      if (typeof toast.hidePopover === 'function') {
        try { toast.hidePopover(); } catch {}
      }
      toast.remove();
    });

    toast.append(span, closeBtn);
    region.appendChild(toast);

    if (typeof toast.showPopover === 'function') {
      try { toast.showPopover(); } catch { toast.classList.add(':popover-open'); }
    } else {
      toast.classList.add(':popover-open');
    }

    if (typeof document.ariaNotify === 'function') {
      document.ariaNotify(message);
    } else if (live) {
      live.textContent = message;
    }

    setTimeout(() => {
      if (!toast.matches(':focus-within')) {
        if (typeof toast.hidePopover === 'function') {
          try { toast.hidePopover(); } catch {}
        }
        toast.remove();
      }
    }, 5000);
  };
})();
