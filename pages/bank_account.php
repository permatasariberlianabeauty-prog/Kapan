<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'add') {
        $bankCode = clean_input($_POST['bank_code'] ?? '');
        $accountNumber = only_digits($_POST['account_number'] ?? '');
        $accountName = clean_input($_POST['account_name'] ?? '');
        $banks = bank_list();
        if (!isset($banks[$bankCode])) {
            $err = 'Bank tidak valid';
        } elseif (strlen($accountNumber) < 5) {
            $err = 'Nomor rekening tidak valid';
        } elseif (strlen($accountName) < 3) {
            $err = 'Atas nama tidak valid';
        } else {
            $cnt = db_fetch("SELECT COUNT(*) AS c FROM bank_accounts WHERE user_id = ?", 'i', [(int)$user['id']]);
            $isDefault = ((int)($cnt['c'] ?? 0) === 0) ? 1 : 0;
            db_execute(
                "INSERT INTO bank_accounts (user_id, bank_code, bank_name, account_number, account_name, is_default)
                 VALUES (?, ?, ?, ?, ?, ?)",
                'issssi',
                [(int)$user['id'], $bankCode, $banks[$bankCode], $accountNumber, $accountName, $isDefault]
            );
            $msg = 'Rekening berhasil ditambahkan';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db_execute("DELETE FROM bank_accounts WHERE id = ? AND user_id = ?", 'ii', [$id, (int)$user['id']]);
        $msg = 'Rekening dihapus';
    } elseif ($action === 'set_default') {
        $id = (int)($_POST['id'] ?? 0);
        db_execute("UPDATE bank_accounts SET is_default = 0 WHERE user_id = ?", 'i', [(int)$user['id']]);
        db_execute("UPDATE bank_accounts SET is_default = 1 WHERE id = ? AND user_id = ?", 'ii', [$id, (int)$user['id']]);
        $msg = 'Bank default diubah';
    }
}

$banks = db_fetch_all("SELECT * FROM bank_accounts WHERE user_id = ? ORDER BY is_default DESC, id DESC", 'i', [(int)$user['id']]);
$bankList = bank_list();

$pageTitle = 'Rekening Bank - ' . APP_NAME;
$activePage = 'bank';
include INCLUDES_PATH . '/header.php';
?>
<div class="container">
  <h1 style="font-size:1.3rem;">Rekening Bank</h1>

  <?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);border-color:rgba(45,216,129,.3);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
  <?php if ($err): ?><div class="card" style="background:rgba(255,77,109,.08);border-color:rgba(255,77,109,.3);"><div class="text-danger"><?= e($err) ?></div></div><?php endif; ?>

  <div class="card">
    <h3 class="card-title">Tambah Rekening</h3>
    <form method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Pilih Bank / E-Wallet</label>
        <select name="bank_code" class="form-control" required>
          <option value="">- Pilih -</option>
          <?php foreach ($bankList as $code => $name): ?>
            <option value="<?= e($code) ?>"><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Nomor Rekening / E-Wallet</label>
        <input type="text" name="account_number" class="form-control" required pattern="[0-9]{5,20}" maxlength="20" inputmode="numeric">
      </div>
      <div class="form-group">
        <label class="form-label">Atas Nama</label>
        <input type="text" name="account_name" class="form-control" required maxlength="100">
        <div class="form-hint">Wajib sama dengan nama pemilik rekening</div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Tambah</button>
    </form>
  </div>

  <h3 class="mt-16">Rekening Tersimpan</h3>
  <?php if (empty($banks)): ?>
    <div class="card text-center text-secondary">Belum ada rekening tersimpan.</div>
  <?php endif; ?>
  <?php foreach ($banks as $b): ?>
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:start;">
        <div>
          <div class="fw-700"><?= e($b['bank_name']) ?> <?php if ($b['is_default']): ?><span class="pill pill-info">Default</span><?php endif; ?></div>
          <div class="text-mono mt-4"><?= e($b['account_number']) ?></div>
          <div class="text-secondary f-13">a.n. <?= e($b['account_name']) ?></div>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;">
          <?php if (!$b['is_default']): ?>
          <form method="post" action="" style="margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_default">
            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <button type="submit" class="btn btn-outline btn-sm" style="width:auto;padding:0 12px;">Jadikan Default</button>
          </form>
          <?php endif; ?>
          <form method="post" action="" style="margin:0;" onsubmit="event.preventDefault();NOXARA.confirm({message:'Hapus rekening ini?'}).then(ok=>ok&&this.submit());">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" style="width:auto;padding:0 12px;">Hapus</button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php include INCLUDES_PATH . '/footer.php'; ?>
