<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $catId = (int)($_POST['category_id'] ?? 0);
        $name = clean_input($_POST['name'] ?? '');
        $code = strtoupper(clean_input($_POST['code'] ?? ''));
        $price = (float)$_POST['price'];
        $daily = (float)$_POST['daily_profit'];
        $duration = max(1, (int)$_POST['duration_days']);
        $minVip = max(0, min(3, (int)($_POST['min_vip'] ?? 0)));
        $description = clean_input($_POST['description'] ?? '');
        $status = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        $totalProfit = $daily * $duration;
        $roi = $price > 0 ? round(($totalProfit / $price) * 100, 2) : 0;

        if ($id > 0) {
            db_execute(
                "UPDATE products SET category_id=?, name=?, code=?, price=?, daily_profit=?, duration_days=?, total_profit=?, roi_percent=?, description=?, min_vip=?, status=? WHERE id=?",
                'issddiddsisi',
                [$catId, $name, $code, $price, $daily, $duration, $totalProfit, $roi, $description, $minVip, $status, $id]
            );
            admin_log((int)$admin['id'], 'edit_product', 'product', $id, 'Edit produk ' . $name);
            $msg = 'Produk diupdate';
        } else {
            $r = db_execute(
                "INSERT INTO products (category_id, name, code, price, daily_profit, duration_days, total_profit, roi_percent, description, min_vip, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                'issddiddsis',
                [$catId, $name, $code, $price, $daily, $duration, $totalProfit, $roi, $description, $minVip, $status]
            );
            admin_log((int)$admin['id'], 'create_product', 'product', $r['insert_id'], 'Create produk ' . $name);
            $msg = 'Produk dibuat';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        db_execute("UPDATE products SET status='inactive' WHERE id=?", 'i', [$id]);
        admin_log((int)$admin['id'], 'inactivate_product', 'product', $id, '');
        $msg = 'Produk dinonaktifkan';
    }
}

$products = db_fetch_all("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN product_categories c ON c.id = p.category_id ORDER BY p.sort_order ASC, p.id ASC");
$cats = db_fetch_all("SELECT * FROM product_categories WHERE status = 'active' ORDER BY sort_order");
$editId = (int)($_GET['edit'] ?? 0);
$editProd = $editId ? db_fetch("SELECT * FROM products WHERE id = ?", 'i', [$editId]) : null;

admin_render_header('Produk', 'products');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title"><?= $editProd ? 'Edit Produk' : 'Tambah Produk Baru' ?></h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editProd['id'] ?? 0) ?>">
    <div class="admin-grid">
      <div class="form-group">
        <label class="form-label">Kategori</label>
        <select name="category_id" class="form-control" required>
          <?php foreach ($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= ($editProd['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Nama Produk</label>
        <input type="text" name="name" class="form-control" required value="<?= e($editProd['name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Kode (unik)</label>
        <input type="text" name="code" class="form-control" required style="text-transform:uppercase;" value="<?= e($editProd['code'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Min VIP (0-3)</label>
        <select name="min_vip" class="form-control">
          <option value="0" <?= ($editProd['min_vip'] ?? 0) == 0 ? 'selected' : '' ?>>VIP 0 (semua)</option>
          <option value="1" <?= ($editProd['min_vip'] ?? 0) == 1 ? 'selected' : '' ?>>VIP 1+</option>
          <option value="2" <?= ($editProd['min_vip'] ?? 0) == 2 ? 'selected' : '' ?>>VIP 2+</option>
          <option value="3" <?= ($editProd['min_vip'] ?? 0) == 3 ? 'selected' : '' ?>>VIP 3</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Harga (Rp)</label>
        <input type="number" name="price" class="form-control text-mono" required min="1" step="1" value="<?= (float)($editProd['price'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Profit Harian (Rp)</label>
        <input type="number" name="daily_profit" class="form-control text-mono" required min="0" step="1" value="<?= (float)($editProd['daily_profit'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Durasi (hari)</label>
        <input type="number" name="duration_days" class="form-control text-mono" required min="1" value="<?= (int)($editProd['duration_days'] ?? 30) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
          <option value="active" <?= ($editProd['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
          <option value="inactive" <?= ($editProd['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Deskripsi</label>
      <textarea name="description" class="form-control" rows="3"><?= e($editProd['description'] ?? '') ?></textarea>
    </div>
    <div class="text-secondary f-12 mb-12">ROI dan total profit dihitung otomatis (profit_harian × durasi).</div>
    <button class="btn btn-primary btn-block" type="submit"><?= $editProd ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
    <?php if ($editProd): ?><a href="?" class="btn btn-outline btn-block mt-8">Batal Edit</a><?php endif; ?>
  </form>
</div>

<h3 class="mt-16">Daftar Produk</h3>
<div class="admin-table-wrap card" style="padding:0;">
  <table class="admin-table">
    <thead><tr><th>Kategori</th><th>Nama</th><th>Harga</th><th>Profit/hari</th><th>Durasi</th><th>ROI</th><th>VIP Min</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td><?= e($p['cat_name']) ?></td>
        <td><div class="fw-700"><?= e($p['name']) ?></div><div class="text-muted f-12"><?= e($p['code']) ?></div></td>
        <td class="text-mono"><?= format_rp((float)$p['price']) ?></td>
        <td class="text-mono text-cyan"><?= format_rp((float)$p['daily_profit']) ?></td>
        <td><?= (int)$p['duration_days'] ?>h</td>
        <td><?= number_format((float)$p['roi_percent'], 0) ?>%</td>
        <td>VIP <?= (int)$p['min_vip'] ?>+</td>
        <td><span class="pill pill-<?= $p['status']==='active'?'success':'muted' ?>"><?= e($p['status']) ?></span></td>
        <td class="col-actions">
          <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm" style="width:auto;padding:0 12px;">Edit</a>
          <form method="post" action="" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="btn btn-danger btn-sm" data-confirm="Nonaktifkan produk?" style="width:auto;padding:0 12px;">Nonaktifkan</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_render_footer(); ?>
