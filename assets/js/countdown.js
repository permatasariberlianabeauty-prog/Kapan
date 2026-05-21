/* ========================================
   NOXARA Countdown
   <span data-countdown="2026-05-20T08:00:00"></span>
   ======================================== */

(function () {
  function pad(n) { return n < 10 ? '0' + n : '' + n; }

  function formatDuration(diff) {
    if (diff <= 0) return '00:00:00';
    const h = Math.floor(diff / 3600);
    const m = Math.floor((diff % 3600) / 60);
    const s = diff % 60;
    return pad(h) + ':' + pad(m) + ':' + pad(s);
  }

  function tick() {
    const els = document.querySelectorAll('[data-countdown]');
    let stillActive = false;
    els.forEach(el => {
      const target = el.getAttribute('data-countdown');
      const t = new Date(target.replace(' ', 'T')).getTime();
      const now = Date.now();
      const diff = Math.floor((t - now) / 1000);
      if (diff <= 0) {
        el.textContent = el.getAttribute('data-finished-text') || 'Siap diklaim';
        el.classList.add('countdown-done');
        const onDone = el.getAttribute('data-on-done');
        if (onDone === 'reload' && !el.dataset.reloaded) {
          el.dataset.reloaded = '1';
          setTimeout(() => location.reload(), 1500);
        }
      } else {
        el.textContent = formatDuration(diff);
        stillActive = true;
      }
    });
    if (stillActive) setTimeout(tick, 1000);
  }

  document.addEventListener('DOMContentLoaded', tick);
  window.NOXARA = window.NOXARA || {};
  window.NOXARA.startCountdowns = tick;
})();
