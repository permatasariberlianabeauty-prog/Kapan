/* NOXARA Slider Captcha
   Server gives token + target_x + tolerance.
   User drags thumb -> we send (token, drag_x, drag_ms) back for verify.
*/
(function(){
  function buildCaptcha(host, opts){
    opts = opts || {};
    const token = host.dataset.token || '';
    const target = parseFloat(host.dataset.target || '180');
    const tolerance = parseFloat(host.dataset.tolerance || '8');
    const trackEl = host.querySelector('.slider-track');
    const fillEl = host.querySelector('.slider-fill');
    const thumbEl = host.querySelector('.slider-thumb');
    const textEl = host.querySelector('.slider-text');
    const inputEl = host.querySelector('input[name=captcha_token]');
    const verifyEl = host.querySelector('input[name=captcha_verified]');
    const dragXEl = host.querySelector('input[name=captcha_drag_x]');
    const dragMsEl = host.querySelector('input[name=captcha_drag_ms]');

    if (inputEl) inputEl.value = token;

    let dragging = false;
    let startX = 0;
    let startTime = 0;
    let currentX = 0;
    let trackWidth = 0;
    let thumbWidth = 36;

    function updateWidth(){
      trackWidth = trackEl.clientWidth;
    }

    function getX(e){
      if (e.touches && e.touches.length) return e.touches[0].clientX;
      return e.clientX;
    }

    function onStart(e){
      if (host.classList.contains('verified')) return;
      dragging = true;
      startX = getX(e);
      startTime = Date.now();
      updateWidth();
      thumbEl.style.transition = 'none';
      fillEl.style.transition = 'none';
      e.preventDefault();
    }
    function onMove(e){
      if (!dragging) return;
      let x = getX(e) - startX;
      if (x < 0) x = 0;
      const max = trackWidth - thumbWidth - 8;
      if (x > max) x = max;
      currentX = x;
      thumbEl.style.left = (4 + x) + 'px';
      fillEl.style.width = (x + thumbWidth + 4) + 'px';
    }
    function onEnd(e){
      if (!dragging) return;
      dragging = false;
      const dragMs = Date.now() - startTime;
      const finalX = currentX;
      thumbEl.style.transition = 'left .25s ease';
      fillEl.style.transition = 'width .25s ease';

      if (Math.abs(finalX - target) <= tolerance && dragMs >= 300) {
        host.classList.add('verified');
        textEl.textContent = '✓ Terverifikasi';
        thumbEl.innerHTML = '✓';
        if (verifyEl) verifyEl.value = '1';
        if (dragXEl) dragXEl.value = String(Math.round(finalX));
        if (dragMsEl) dragMsEl.value = String(dragMs);
        host.dispatchEvent(new CustomEvent('captcha-verified', { detail: { token, dragX: finalX, dragMs } }));
      } else {
        host.classList.add('failed');
        setTimeout(() => host.classList.remove('failed'), 500);
        thumbEl.style.left = '4px';
        fillEl.style.width = '0';
        if (verifyEl) verifyEl.value = '';
        textEl.textContent = 'Geser ke posisi yang benar →';
        // refresh token via reload of captcha
        if (typeof opts.onFail === 'function') opts.onFail();
        else refreshCaptcha(host);
      }
    }

    thumbEl.addEventListener('mousedown', onStart);
    thumbEl.addEventListener('touchstart', onStart, { passive: false });
    document.addEventListener('mousemove', onMove);
    document.addEventListener('touchmove', onMove, { passive: false });
    document.addEventListener('mouseup', onEnd);
    document.addEventListener('touchend', onEnd);
    window.addEventListener('resize', updateWidth);

    setTimeout(updateWidth, 100);
  }

  async function refreshCaptcha(host){
    try {
      const res = await fetch((window.NOXARA && window.NOXARA.baseUrl || '') + '/api/captcha.php?action=create', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'X-Requested-With':'XMLHttpRequest'}
      });
      const data = await res.json();
      if (data.ok) {
        host.dataset.token = data.token;
        host.dataset.target = data.target_x;
        host.dataset.tolerance = data.tolerance;
        host.querySelector('input[name=captcha_token]').value = data.token;
      }
    } catch (e) {}
  }

  function initAll(){
    document.querySelectorAll('.slider-captcha').forEach(host => buildCaptcha(host));
  }
  document.addEventListener('DOMContentLoaded', initAll);
  window.NOXARA = window.NOXARA || {};
  window.NOXARA.captcha = { init: initAll, refresh: refreshCaptcha };
})();
