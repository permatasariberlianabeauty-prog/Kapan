<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$type = clean_input($_GET['type'] ?? 'all');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$where = "user_id = ?";
$types = 'i';
$params = [(int)$user['id']];
if ($type !== 'all') {
    $where .= " AND type = ?";
    $types .= 's';
    $params[] = $type;
}

$rows = db_fetch_all(
    "SELECT * FROM transactions WHERE {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, [$perPage, $offset])
);

$pageTitle = 'Riwayat - ' . APP_NAME;
$activePage = 'history';
$iconUrl = asset_url('assets/img/icons/icons.svg');
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Riwayat Transaksi</h1>

  <div class="tabs">
    <a href="?type=all" class="tab <?= $type === 'all' ? 'active' : '' ?>">Semua</a>
    <a href="?type=purchase" class="tab <?= $type === 'purchase' ? 'active' : '' ?>">Beli</a>
    <a href="?type=profit" class="tab <?= $type === 'profit' ? 'active' : '' ?>">Profit</a>
    <a href="?type=referral" class="tab <?= $type === 'referral' ? 'active' : '' ?>">Komisi</a>
    <a href="?type=withdraw" class="tab <?= $type === 'withdraw' ? 'active' : '' ?>">WD</a>
  </div>

  <div class="card">
    <?php if (empty($rows)): ?>
      <div class="text-center text-secondary" style="padding:30px 0;">Belum ada transaksi</div>
    <?php endif; ?>
    <?php foreach ($rows as $r):
      $isOut = in_array($r['type'], [TX_PURCHASE, TX_WITHDRAW, TX_ADMIN_DEDUCT], true);
      $color = $isOut ? 'text-danger' : 'text-success';
      $sign = $isOut ? '- ' : '+ ';
    ?>
    <div class="list-item">
      <div class="li-thumb">
        <svg class="icon <?= $color ?>" width="22" height="22"><use href="<?= e($iconUrl) ?>#icon-<?= $r['type'] === 'profit' ? 'coin' : ($r['type'] === 'withdraw' ? 'wallet' : ($r['type'] === 'referral' ? 'users' : 'package')) ?>"/></svg>
      </div>
      <div class="li-body">
        <div class="li-title"><?= e(tx_label($r['type'])) ?></div>
        <div class="li-sub"><?= e(date_id($r['created_at'], true)) ?> &middot; <?= e($r['description'] ?? '') ?></div>
      </div>
      <div class="li-right <?= $color ?>"><?= $sign ?><?= format_rp((float)$r['amount']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if (count($rows) === $perPage): ?>
    <div class="text-center mt-12">
      <a href="?type=<?= e($type) ?>&page=<?= $page + 1 ?>" class="btn btn-outline">Halaman Berikutnya</a>
    </div>
  <?php endif; ?>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
