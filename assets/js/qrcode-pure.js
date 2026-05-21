/* Minimal QR rendering: we use larabert-qrgen.hf.space/v1/create-qr-code as the rendering service.
   Frontend simply creates an <img> element. Provides helper to render branded NOXARA QR.
*/
(function(){
  function renderNoxaraQR(opts) {
    // opts: { container, qrString, size, style, color, brandText }
    const c = typeof opts.container === 'string' ? document.querySelector(opts.container) : opts.container;
    if (!c) return;
    const size = opts.size || '500x500';
    const style = opts.style || 2;
    const color = (opts.color || '00D4FF').replace('#','');
    const data = encodeURIComponent(opts.qrString || '');
    const url = `https://larabert-qrgen.hf.space/v1/create-qr-code?size=${size}&style=${style}&color=${color}&data=${data}`;

    c.innerHTML = '';
    const wrap = document.createElement('div');
    wrap.style.cssText = 'position:relative;background:#fff;padding:16px 12px;border-radius:18px;box-shadow:0 6px 24px rgba(0,212,255,.35);';

    const header = document.createElement('div');
    header.style.cssText = 'text-align:center;margin-bottom:10px;';
    header.innerHTML = `
      <div style="font-family:'Orbitron',monospace;font-weight:900;font-size:24px;background:linear-gradient(135deg,#00D4FF,#7B2FFF);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;letter-spacing:.08em;">NOXARA</div>
      <div style="font-size:9px;color:#0F1629;letter-spacing:.15em;font-weight:600;">INVEST SMARTER, GROW FASTER</div>
    `;
    wrap.appendChild(header);

    const img = document.createElement('img');
    img.src = url;
    img.style.cssText = 'width:100%;display:block;border-radius:10px;';
    img.alt = 'QRIS';
    img.onerror = () => {
      // Fallback: render simple QR via Google chart-like alt service... actually pure inline.
      img.replaceWith(buildFallback(opts.qrString));
    };
    wrap.appendChild(img);

    const footer = document.createElement('div');
    footer.style.cssText = 'text-align:center;margin-top:8px;color:#0F1629;font-size:11px;font-weight:700;';
    footer.textContent = opts.brandText || 'Scan untuk bayar';
    wrap.appendChild(footer);

    c.appendChild(wrap);
    return wrap;
  }

  function buildFallback(qrString) {
    // very simple fallback box
    const box = document.createElement('div');
    box.style.cssText = 'width:100%;aspect-ratio:1;display:grid;place-items:center;background:#f0f0f0;color:#333;font-family:monospace;font-size:10px;text-align:center;padding:10px;border-radius:10px;word-break:break-all;';
    box.textContent = qrString || 'QR unavailable';
    return box;
  }

  window.NOXARA = window.NOXARA || {};
  window.NOXARA.qr = { render: renderNoxaraQR };
})();
