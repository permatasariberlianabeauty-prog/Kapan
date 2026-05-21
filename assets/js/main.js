/* ========================================
   NOXARA Main JS
   ======================================== */

(function () {
  window.NOXARA = window.NOXARA || {};

  // Currency format
  function formatRp(num) {
    const n = Math.round(Number(num) || 0);
    return 'Rp ' + n.toLocaleString('id-ID');
  }
  function formatNumber(num) {
    return Number(num || 0).toLocaleString('id-ID');
  }

  // Fetch wrapper with CSRF & JSON
  async function api(path, options) {
    options = options || {};
    const headers = Object.assign({
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
      'X-CSRF-Token': window.NOXARA.csrfToken || '',
    }, options.headers || {});
    if (options.body && !(options.body instanceof FormData) && typeof options.body !== 'string') {
      headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(options.body);
    }
    if (options.body instanceof FormData) {
      // Append CSRF if not already there
      if (!options.body.has('_csrf')) options.body.append('_csrf', window.NOXARA.csrfToken || '');
    }
    const url = path.startsWith('http') ? path : (window.NOXARA.baseUrl + path);
    const res = await fetch(url, Object.assign({ credentials: 'same-origin', method: 'POST' }, options, { headers }));
    let data;
    try { data = await res.json(); } catch (e) { data = { ok: false, message: 'Respons tidak valid' }; }
    if (!res.ok && !data.ok) {
      data.ok = false;
      data.message = data.message || ('HTTP ' + res.status);
    }
    return data;
  }
  window.NOXARA.api = api;
  window.NOXARA.formatRp = formatRp;
  window.NOXARA.formatNumber = formatNumber;

  // Form auto-submit handler
  function attachFormSubmit(form, options) {
    options = options || {};
    form.addEventListener('submit', async function (e) {
      if (form.dataset.noJs === '1') return;
      e.preventDefault();
      const submitBtn = form.querySelector('[type=submit]');
      const origText = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="anim-spin" style="width:16px;height:16px;border-radius:50%;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;display:inline-block;"></span> Memproses...';
      }
      try {
        const fd = new FormData(form);
        const data = await api(form.action, { body: fd });
        if (data.ok) {
          if (options.onSuccess) options.onSuccess(data);
          else if (data.message) NOXARA.success(data.message);
          if (data.redirect) {
            setTimeout(() => { window.location.href = data.redirect; }, 600);
          }
        } else {
          if (options.onError) options.onError(data);
          else NOXARA.error(data.message || 'Terjadi kesalahan');
        }
      } catch (err) {
        NOXARA.error('Koneksi gagal. Coba lagi.');
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origText;
        }
      }
    });
  }
  window.NOXARA.attachFormSubmit = attachFormSubmit;

  // Auto-attach forms with data-ajax="1"
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-ajax="1"]').forEach(f => attachFormSubmit(f));

    // Welcome popup if available
    if (window.NOXARA_WELCOME) {
      const data = window.NOXARA_WELCOME;
      const seenKey = 'nox_welcome_seen_' + (data.mode || 'always');
      let shouldShow = true;
      if (data.mode === 'once_session' && sessionStorage.getItem(seenKey)) shouldShow = false;
      if (data.mode === 'once_day') {
        const last = localStorage.getItem(seenKey);
        if (last && (Date.now() - +last) < 86400000) shouldShow = false;
      }
      if (shouldShow) {
        const buttons = [];
        if (data.button_text && data.button_link) {
          buttons.push({ text: 'Tutup' });
          buttons.push({
            text: data.button_text,
            primary: true,
            onClick: function () {
              window.open(data.button_link, '_blank', 'noopener');
              return true;
            }
          });
        } else {
          buttons.push({ text: 'Tutup', primary: true });
        }
        NOXARA.popup({
          type: data.type || 'info',
          title: data.title,
          message: data.message,
          buttons: buttons,
        });
        if (data.mode === 'once_session') sessionStorage.setItem(seenKey, '1');
        if (data.mode === 'once_day') localStorage.setItem(seenKey, '' + Date.now());
      }
    }

    // Render flash if present
    if (window.NOXARA_FLASH) {
      const f = window.NOXARA_FLASH;
      NOXARA.toast({ type: f.type, message: f.message });
    }
  });

  // Logout confirm helper
  document.addEventListener('click', function (e) {
    const a = e.target.closest('[data-confirm]');
    if (a) {
      e.preventDefault();
      const message = a.getAttribute('data-confirm');
      NOXARA.confirm({ message: message }).then(ok => {
        if (ok) {
          if (a.tagName === 'A') window.location.href = a.href;
          else if (a.tagName === 'BUTTON' && a.form) a.form.submit();
        }
      });
    }
  });

  // PIN input behavior - auto-advance
  document.addEventListener('input', function (e) {
    if (e.target.matches('.input-pin input')) {
      const v = e.target.value.replace(/\D/g, '').slice(0, 1);
      e.target.value = v;
      if (v && e.target.nextElementSibling) e.target.nextElementSibling.focus();
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.target.matches('.input-pin input')) {
      if (e.key === 'Backspace' && !e.target.value && e.target.previousElementSibling) {
        e.target.previousElementSibling.focus();
      }
    }
  });

  // Get full PIN value
  window.NOXARA.getPin = function (root) {
    return Array.from(root.querySelectorAll('input')).map(i => i.value).join('');
  };
})();
