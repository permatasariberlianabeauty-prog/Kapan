/* ========================================
   NOXARA Mobile UI (drawer, FAB sheet, bottom sheet helpers)
   ======================================== */

(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const drawer = document.getElementById('drawer');
    const overlay = document.getElementById('drawerOverlay');
    const btn = document.getElementById('btnDrawer');
    const closeDrawer = () => {
      if (drawer) drawer.classList.remove('show');
      if (overlay) overlay.classList.remove('show');
    };
    const openDrawer = () => {
      if (drawer) drawer.classList.add('show');
      if (overlay) overlay.classList.add('show');
    };
    if (btn) btn.addEventListener('click', openDrawer);
    if (overlay) overlay.addEventListener('click', closeDrawer);
    if (drawer) {
      drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', closeDrawer));
    }

    // FAB sheet
    const fabBtn = document.getElementById('btnFab');
    const fabSheet = document.getElementById('fabSheet');
    if (fabBtn && fabSheet) {
      fabBtn.addEventListener('click', function () {
        fabSheet.classList.toggle('show');
      });
      fabSheet.addEventListener('click', function (e) {
        if (e.target === fabSheet) fabSheet.classList.remove('show');
      });
    }

    // Generic bottom sheet trigger
    document.addEventListener('click', function (e) {
      const trig = e.target.closest('[data-sheet-target]');
      if (trig) {
        e.preventDefault();
        const sel = trig.getAttribute('data-sheet-target');
        const sheet = document.querySelector(sel);
        if (sheet) sheet.classList.add('show');
      }
      const close = e.target.closest('[data-sheet-close]');
      if (close) {
        const sheet = close.closest('.fab-sheet, .bottom-sheet');
        if (sheet) sheet.classList.remove('show');
      }
    });
  });
})();
