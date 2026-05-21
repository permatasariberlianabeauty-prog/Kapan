<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Admin layout helpers.
 * Use admin_header($title, $active) at top of admin page,
 * then content, then admin_footer().
 */

function admin_render_header(string $title, string $active = '', array $extras = []): void
{
    $iconUrl = asset_url('assets/img/icons/icons.svg');
    $admin = current_admin();
    $unread = (int)(db_fetch("SELECT COUNT(*) AS c FROM withdrawals WHERE status = 'pending'")['c'] ?? 0);
    $pageTitle = e($title) . ' - Admin ' . APP_NAME;

    $isAdminLayout = true;
    $hideMobileNav = true;
    $pageTitle = $title . ' - Admin ' . APP_NAME;
    $bodyClass = 'admin-body';
    $activePage = $active;

    include INCLUDES_PATH . '/header.php';

    $items = [
        ['key' => 'dashboard',   'href' => '/admin/index.php',              'label' => 'Dashboard',         'icon' => 'home'],
        ['key' => 'members',     'href' => '/admin/members.php',            'label' => 'Member',            'icon' => 'users'],
        ['key' => 'withdrawals', 'href' => '/admin/withdrawals.php',        'label' => 'Penarikan',         'icon' => 'wallet', 'badge' => $unread],
        ['key' => 'topups',      'href' => '/admin/topups.php',             'label' => 'Topup QRIS',        'icon' => 'card'],
        ['key' => 'qris',        'href' => '/admin/qris_settings.php',      'label' => 'QRIS Settings',     'icon' => 'settings'],
        ['key' => 'wallet_adj',  'href' => '/admin/wallet_adjustments.php', 'label' => 'Koreksi Saldo',     'icon' => 'edit'],
        ['key' => 'products',    'href' => '/admin/products.php',           'label' => 'Produk',            'icon' => 'package'],
        ['key' => 'vouchers',    'href' => '/admin/vouchers.php',           'label' => 'Voucher',           'icon' => 'ticket'],
        ['key' => 'vip',         'href' => '/admin/vip_settings.php',       'label' => 'VIP',               'icon' => 'crown'],
        ['key' => 'vip_codes',   'href' => '/admin/vip_codes.php',          'label' => 'Kode VIP',          'icon' => 'zap'],
        ['key' => 'commission',  'href' => '/admin/commission_settings.php','label' => 'Komisi Referral',   'icon' => 'chart'],
        ['key' => 'banners',     'href' => '/admin/banners.php',            'label' => 'Banner',            'icon' => 'image'],
        ['key' => 'popup',       'href' => '/admin/popup_settings.php',     'label' => 'Popup',             'icon' => 'info'],
        ['key' => 'notif',       'href' => '/admin/notifications.php',      'label' => 'Notifikasi',        'icon' => 'bell'],
        ['key' => 'legal',       'href' => '/admin/legal_pages.php',        'label' => 'Halaman Legal',     'icon' => 'message'],
        ['key' => 'reports',     'href' => '/admin/reports.php',            'label' => 'Laporan',           'icon' => 'chart'],
        ['key' => 'settings',    'href' => '/admin/settings.php',           'label' => 'Pengaturan',        'icon' => 'settings'],
        ['key' => 'admin_sec',   'href' => '/admin/admin_security.php',     'label' => 'Admin User',        'icon' => 'shield'],
        ['key' => 'cron',        'href' => '/admin/cron_status.php',        'label' => 'Cron Status',       'icon' => 'history'],
        ['key' => 'backup',      'href' => '/admin/backup.php',             'label' => 'Backup',            'icon' => 'database'],
    ];
    ?>
    <div class="admin-shell">
      <button class="icon-btn" id="adminMenuBtn" style="position:fixed;top:8px;left:8px;z-index:90;">
        <svg class="icon" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-menu"/></svg>
      </button>
      <div class="drawer-overlay" id="adminOverlay"></div>
      <aside class="drawer" id="adminDrawer">
        <div class="drawer-profile">
          <div class="drawer-avatar" style="display:grid;place-items:center;color:#fff;background:var(--gradient-primary);font-family:var(--font-mono);font-weight:900;">
            <?= e(strtoupper(substr($admin['username'] ?? 'A', 0, 1))) ?>
          </div>
          <div>
            <div class="drawer-name"><?= e($admin['username'] ?? '-') ?></div>
            <div class="drawer-balance"><?= e(strtoupper($admin['role'] ?? '')) ?></div>
          </div>
        </div>
        <nav class="drawer-nav">
          <?php foreach ($items as $it):
            $isActive = $active === $it['key'];
            $badge = $it['badge'] ?? 0;
          ?>
            <a href="<?= e(url($it['href'])) ?>" class="<?= $isActive ? 'active' : '' ?>" style="<?= $isActive ? 'background:rgba(0,212,255,.08);color:var(--accent-cyan);' : '' ?>">
              <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-<?= e($it['icon']) ?>"/></svg>
              <span style="flex:1;"><?= e($it['label']) ?></span>
              <?php if ($badge > 0): ?>
                <span class="pill pill-danger" style="font-size:10px;"><?= (int)$badge ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
          <a href="<?= e(url('/admin/logout.php')) ?>" class="text-danger" data-confirm="Yakin keluar?">
            <svg class="icon" width="18" height="18"><use href="<?= e($iconUrl) ?>#icon-logout"/></svg>
            <span>Logout</span>
          </a>
        </nav>
      </aside>
      <main class="admin-content" style="padding:50px 14px 24px;">
        <div class="admin-topbar" style="margin:-50px -14px 14px;">
          <span class="brand-text" style="font-family:var(--font-mono);"><?= e($title) ?></span>
        </div>
    <?php
}

function admin_render_footer(): void
{
    ?>
      </main>
    </div>
    <script>
      document.getElementById('adminMenuBtn')?.addEventListener('click', function () {
        document.getElementById('adminDrawer')?.classList.add('show');
        document.getElementById('adminOverlay')?.classList.add('show');
      });
      document.getElementById('adminOverlay')?.addEventListener('click', function () {
        document.getElementById('adminDrawer')?.classList.remove('show');
        this.classList.remove('show');
      });
    </script>
    <?php
    include INCLUDES_PATH . '/footer.php';
}
