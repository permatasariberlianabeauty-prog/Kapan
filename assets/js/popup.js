/* ========================================
   NOXARA Popup & Toast
   - NOXARA.popup({type, title, message, buttons})
   - NOXARA.toast({type, message, duration})
   - NOXARA.confirm({title, message, confirmText, cancelText}) -> Promise<boolean>
   - NOXARA.prompt(...) -> Promise<string|null>
   ======================================== */

(function () {
  window.NOXARA = window.NOXARA || {};
  const ICON_URL = (window.NOXARA.baseUrl || '') + '/assets/img/icons/icons.svg';

  const ICONS = {
    success: 'icon-check',
    error: 'icon-x',
    warning: 'icon-alert',
    info: 'icon-info',
  };

  function svg(id, size = 32) {
    return `<svg width="${size}" height="${size}"><use href="${ICON_URL}#${id}"/></svg>`;
  }

  function escapeHTML(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function ensurePopupRoot() {
    let root = document.getElementById('popupRoot');
    if (!root) {
      root = document.createElement('div');
      root.id = 'popupRoot';
      root.className = 'popup-root';
      document.body.appendChild(root);
    }
    return root;
  }

  function ensureToastRoot() {
    let root = document.getElementById('toastRoot');
    if (!root) {
      root = document.createElement('div');
      root.id = 'toastRoot';
      root.className = 'toast-root';
      document.body.appendChild(root);
    }
    return root;
  }

  function popup(opts) {
    return new Promise((resolve) => {
      const o = Object.assign({
        type: 'info',
        title: '',
        message: '',
        buttons: null,
        bodyHtml: null,
        dismissible: true,
        autoCloseMs: 0,
      }, opts);

      const root = ensurePopupRoot();
      const buttons = o.buttons && o.buttons.length ? o.buttons : [{ text: 'OK', primary: true }];

      const card = document.createElement('div');
      card.className = 'popup-card';

      const iconId = ICONS[o.type] || ICONS.info;
      const iconHtml = `<div class="popup-icon ${o.type}"><span class="icon">${svg(iconId)}</span></div>`;
      const titleHtml = o.title ? `<div class="popup-title">${escapeHTML(o.title)}</div>` : '';
      const msgHtml = o.message ? `<div class="popup-msg">${o.message}</div>` : '';
      const bodyHtml = o.bodyHtml ? `<div class="popup-body">${o.bodyHtml}</div>` : '';
      const btnsHtml = '<div class="popup-actions">' +
        buttons.map((b, i) => {
          const cls = b.primary ? 'btn btn-primary' : (b.danger ? 'btn btn-danger' : 'btn btn-outline');
          return `<button type="button" class="${cls}" data-idx="${i}">${escapeHTML(b.text)}</button>`;
        }).join('') +
        '</div>';

      card.innerHTML = iconHtml + titleHtml + msgHtml + bodyHtml + btnsHtml;
      root.innerHTML = '';
      root.appendChild(card);
      root.classList.add('show');

      const close = (val) => {
        root.classList.remove('show');
        root.innerHTML = '';
        document.removeEventListener('keydown', onKey);
        resolve(val);
      };

      card.querySelectorAll('button[data-idx]').forEach(btn => {
        btn.addEventListener('click', () => {
          const idx = +btn.getAttribute('data-idx');
          const action = buttons[idx];
          if (action && typeof action.onClick === 'function') {
            const res = action.onClick();
            if (res === false) return;
          }
          close({ index: idx, action: action });
        });
      });

      const onKey = (e) => {
        if (e.key === 'Escape' && o.dismissible) close({ index: -1 });
      };
      document.addEventListener('keydown', onKey);

      if (o.dismissible) {
        root.addEventListener('click', function bgClick(e) {
          if (e.target === root) close({ index: -1 });
        });
      }

      if (o.autoCloseMs > 0) {
        setTimeout(() => close({ index: -1, autoClose: true }), o.autoCloseMs);
      }
    });
  }

  function toast(opts) {
    const o = (typeof opts === 'string') ? { message: opts } : Object.assign({
      type: 'info',
      message: '',
      duration: 3000,
    }, opts);

    const root = ensureToastRoot();
    const t = document.createElement('div');
    t.className = 'toast ' + (o.type || 'info');
    const iconId = ICONS[o.type] || ICONS.info;
    t.innerHTML = `<span class="icon ${o.type}">${svg(iconId, 18)}</span><span>${escapeHTML(o.message)}</span>`;
    root.appendChild(t);
    setTimeout(() => {
      t.style.transition = 'opacity .25s, transform .25s';
      t.style.opacity = '0';
      t.style.transform = 'translateY(8px)';
      setTimeout(() => t.remove(), 260);
    }, o.duration || 3000);
    return t;
  }

  function confirm(opts) {
    const o = Object.assign({
      type: 'warning',
      title: 'Konfirmasi',
      message: 'Apakah Anda yakin?',
      confirmText: 'Ya, lanjut',
      cancelText: 'Batal',
    }, opts);
    return popup({
      type: o.type,
      title: o.title,
      message: o.message,
      dismissible: true,
      buttons: [
        { text: o.cancelText },
        { text: o.confirmText, primary: true },
      ],
    }).then(r => r && r.index === 1);
  }

  // Quick alert replacement (no native alert allowed!)
  function alertx(message, type = 'info', title = '') {
    return popup({ type, title: title || (type === 'error' ? 'Gagal' : 'Pemberitahuan'), message });
  }

  function success(message, title = 'Berhasil') {
    return popup({ type: 'success', title, message });
  }
  function error(message, title = 'Gagal') {
    return popup({ type: 'error', title, message });
  }
  function info(message, title = 'Info') {
    return popup({ type: 'info', title, message });
  }
  function warning(message, title = 'Peringatan') {
    return popup({ type: 'warning', title, message });
  }

  window.NOXARA.popup = popup;
  window.NOXARA.toast = toast;
  window.NOXARA.confirm = confirm;
  window.NOXARA.alert = alertx;
  window.NOXARA.success = success;
  window.NOXARA.error = error;
  window.NOXARA.info = info;
  window.NOXARA.warning = warning;
})();
