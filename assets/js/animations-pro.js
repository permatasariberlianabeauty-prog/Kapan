/* NOXARA Animations Pro
   - Confetti burst
   - Particle burst on click
   - Number counter animation
   - Magnetic hover (desktop)
   - Tilt card 3D (desktop)
   - Floating crypto coins
*/
(function(){
  // ============ CONFETTI ============
  function confetti(opts){
    opts = opts || {};
    const count = opts.count || 60;
    const colors = opts.colors || ['#00D4FF', '#7B2FFF', '#FFD700', '#FF3BAA', '#2DD881'];
    let host = document.querySelector('.confetti-host');
    if (!host) {
      host = document.createElement('div');
      host.className = 'confetti-host';
      document.body.appendChild(host);
    }
    for (let i = 0; i < count; i++) {
      const piece = document.createElement('span');
      piece.className = 'confetti-piece';
      const color = colors[Math.floor(Math.random() * colors.length)];
      const dur = 2 + Math.random() * 2.5;
      const delay = Math.random() * .4;
      const left = Math.random() * 100;
      const rot = Math.random() * 360;
      piece.style.cssText = `
        --dur: ${dur}s; --delay: ${delay}s;
        background: ${color};
        left: ${left}%;
        transform: rotate(${rot}deg);
        border-radius: ${Math.random() > .5 ? '0' : '50%'};
      `;
      host.appendChild(piece);
      setTimeout(() => piece.remove(), (dur + delay) * 1000);
    }
  }

  // ============ NUMBER COUNTER ============
  function counter(el, from, to, duration, formatter){
    duration = duration || 1500;
    formatter = formatter || (n => Math.round(n).toLocaleString('id-ID'));
    const startTime = performance.now();
    function step(now){
      const elapsed = now - startTime;
      const progress = Math.min(elapsed / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      const value = from + (to - from) * eased;
      el.textContent = formatter(value);
      if (progress < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  // ============ AUTO COUNTERS ============
  function initCounters(){
    if (!('IntersectionObserver' in window)) return;
    const obs = new IntersectionObserver(entries => {
      entries.forEach(en => {
        if (!en.isIntersecting) return;
        const el = en.target;
        const to = parseFloat(el.dataset.counter || el.textContent);
        const prefix = el.dataset.prefix || '';
        const suffix = el.dataset.suffix || '';
        const from = parseFloat(el.dataset.from || 0);
        counter(el, from, to, 1800, n => prefix + Math.round(n).toLocaleString('id-ID') + suffix);
        obs.unobserve(el);
      });
    }, { threshold: .25 });
    document.querySelectorAll('[data-counter]').forEach(el => obs.observe(el));
  }

  // ============ PARTICLE BURST ON CLICK ============
  function particleBurst(x, y, count){
    count = count || 12;
    const colors = ['#00D4FF', '#7B2FFF', '#FFD700'];
    for (let i = 0; i < count; i++) {
      const p = document.createElement('span');
      const angle = (i / count) * Math.PI * 2;
      const dist = 40 + Math.random() * 40;
      const tx = Math.cos(angle) * dist;
      const ty = Math.sin(angle) * dist;
      const color = colors[Math.floor(Math.random() * colors.length)];
      p.style.cssText = `
        position: fixed;
        left: ${x}px; top: ${y}px;
        width: 6px; height: 6px;
        background: ${color};
        border-radius: 50%;
        pointer-events: none;
        z-index: 2000;
        box-shadow: 0 0 6px ${color};
        --tx: ${tx}px; --ty: ${ty}px;
        animation: nox-particle ${.6 + Math.random() * .4}s ease-out forwards;
      `;
      document.body.appendChild(p);
      setTimeout(() => p.remove(), 1200);
    }
  }

  // ============ TILT 3D CARD (mouse only) ============
  function initTilt(){
    if (window.matchMedia('(pointer: coarse)').matches) return;
    document.querySelectorAll('.tilt-3d, [data-tilt]').forEach(el => {
      el.addEventListener('mousemove', e => {
        const r = el.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width;
        const y = (e.clientY - r.top) / r.height;
        const rx = (y - .5) * -8;
        const ry = (x - .5) * 8;
        el.style.transform = `perspective(1000px) rotateX(${rx}deg) rotateY(${ry}deg) translateZ(8px)`;
      });
      el.addEventListener('mouseleave', () => {
        el.style.transform = '';
      });
    });
  }

  // ============ FLOATING CRYPTO ============
  function initCryptoBg(){
    document.querySelectorAll('[data-crypto-bg]').forEach(host => {
      const symbols = ['₿','Ξ','◈','⟠','♦','✦'];
      const count = parseInt(host.dataset.cryptoBg) || 8;
      for (let i = 0; i < count; i++) {
        const el = document.createElement('div');
        el.className = 'crypto';
        el.textContent = symbols[i % symbols.length];
        el.style.cssText = `
          left: ${Math.random() * 100}%;
          bottom: -50px;
          font-size: ${18 + Math.random() * 24}px;
          animation-delay: ${-Math.random() * 20}s;
          animation-duration: ${15 + Math.random() * 15}s;
        `;
        host.appendChild(el);
      }
    });
  }

  // ============ STAR FIELD ============
  function initStarField(){
    document.querySelectorAll('[data-star-field]').forEach(host => {
      const count = parseInt(host.dataset.starField) || 30;
      for (let i = 0; i < count; i++) {
        const star = document.createElement('span');
        star.className = 'star';
        star.style.cssText = `
          left: ${Math.random() * 100}%;
          top: ${Math.random() * 100}%;
          animation-delay: ${Math.random() * 3}s;
          animation-duration: ${2 + Math.random() * 3}s;
        `;
        host.appendChild(star);
      }
    });
  }

  // ============ HAPTIC ============
  function haptic(pattern){
    if (window.navigator.vibrate) window.navigator.vibrate(pattern || 10);
  }

  // ============ SOUND (light) ============
  let audioCtx = null;
  function ensureAudio(){
    if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
  }
  function playTone(freq, dur, type){
    if (!window.NOXARA || !window.NOXARA.soundEnabled) return;
    ensureAudio();
    if (!audioCtx) return;
    const osc = audioCtx.createOscillator();
    const gain = audioCtx.createGain();
    osc.type = type || 'sine';
    osc.frequency.value = freq;
    gain.gain.setValueAtTime(0, audioCtx.currentTime);
    gain.gain.linearRampToValueAtTime(.06, audioCtx.currentTime + .02);
    gain.gain.exponentialRampToValueAtTime(.001, audioCtx.currentTime + (dur || .25));
    osc.connect(gain).connect(audioCtx.destination);
    osc.start();
    osc.stop(audioCtx.currentTime + (dur || .25));
  }
  function soundCoin(){ playTone(880, .1, 'square'); setTimeout(() => playTone(1320, .15, 'square'), 80); }
  function soundClick(){ playTone(660, .05, 'square'); }
  function soundSuccess(){ playTone(523, .12); setTimeout(() => playTone(659, .12), 100); setTimeout(() => playTone(784, .2), 200); }
  function soundError(){ playTone(220, .2, 'sawtooth'); }

  // ============ ACTIVITY FEED FAUX ROTATION ============
  function initActivityFeed(){
    const feed = document.querySelector('.activity-feed');
    if (!feed) return;
    const items = feed.querySelectorAll('.feed-item');
    if (items.length < 4) return;
    let idx = items.length;
    setInterval(() => {
      // Move first to bottom (rotate)
      const first = feed.firstElementChild;
      if (!first) return;
      first.style.opacity = '0';
      setTimeout(() => {
        feed.appendChild(first);
        first.style.opacity = '1';
      }, 250);
    }, 4500);
  }

  // ============ STATS LIVE INCREMENT ============
  function initLiveStats(){
    document.querySelectorAll('[data-live-counter]').forEach(el => {
      const min = parseInt(el.dataset.liveMin || '1');
      const max = parseInt(el.dataset.liveMax || '5');
      const interval = parseInt(el.dataset.liveInterval || '4000');
      const prefix = el.dataset.prefix || '';
      const suffix = el.dataset.suffix || '';
      let current = parseFloat(el.dataset.liveCounter);
      function tick(){
        current += min + Math.random() * (max - min);
        el.textContent = prefix + Math.round(current).toLocaleString('id-ID') + suffix;
        setTimeout(tick, interval + Math.random() * 1500);
      }
      setTimeout(tick, 2000 + Math.random() * 2000);
    });
  }

  // ============ INIT ============
  document.addEventListener('DOMContentLoaded', () => {
    initCounters();
    initTilt();
    initCryptoBg();
    initStarField();
    initActivityFeed();
    initLiveStats();

    // Click sound on any [data-sound] element
    document.body.addEventListener('click', e => {
      const s = e.target.closest('[data-sound]');
      if (s) {
        const t = s.dataset.sound;
        if (t === 'coin') soundCoin();
        else if (t === 'success') soundSuccess();
        else if (t === 'error') soundError();
        else soundClick();
        haptic(8);
      }
      const burst = e.target.closest('[data-burst]');
      if (burst) particleBurst(e.clientX, e.clientY);
    });
  });

  window.NOXARA = window.NOXARA || {};
  window.NOXARA.confetti = confetti;
  window.NOXARA.counter = counter;
  window.NOXARA.particleBurst = particleBurst;
  window.NOXARA.haptic = haptic;
  window.NOXARA.soundCoin = soundCoin;
  window.NOXARA.soundClick = soundClick;
  window.NOXARA.soundSuccess = soundSuccess;
  window.NOXARA.soundError = soundError;
  window.NOXARA.soundEnabled = true;
})();
