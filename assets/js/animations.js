/* ========================================
   NOXARA Animations - Intersection Observer for fade-in
   ======================================== */

(function () {
  document.addEventListener('DOMContentLoaded', function () {
    if (!('IntersectionObserver' in window)) return;
    const els = document.querySelectorAll('[data-anim]');
    const io = new IntersectionObserver(function (entries) {
      entries.forEach(en => {
        if (en.isIntersecting) {
          const cls = en.target.getAttribute('data-anim') || 'anim-fade-up';
          en.target.classList.add(cls);
          io.unobserve(en.target);
        }
      });
    }, { threshold: .1 });
    els.forEach(el => io.observe(el));

    // Particle burst on .has-particles
    document.querySelectorAll('.has-particles').forEach(host => {
      for (let i = 0; i < 6; i++) {
        const p = document.createElement('span');
        p.className = 'particle';
        p.style.cssText = `
          position:absolute; width:4px; height:4px; border-radius:50%;
          background: ${i % 2 ? '#00D4FF' : '#7B2FFF'};
          top:50%; left:50%;
          --tx: ${(Math.random() - .5) * 200}px;
          --ty: ${(Math.random() - .5) * 200}px;
          animation: nox-particle ${(2 + Math.random() * 2)}s ease-out infinite;
          animation-delay: ${Math.random() * 2}s;
        `;
        host.appendChild(p);
      }
    });
  });
})();
