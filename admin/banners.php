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
        $title = clean_input($_POST['title'] ?? '');
        $link = clean_input($_POST['link'] ?? '');
        $position = clean_input($_POST['position'] ?? 'home_slider');
        $sort = (int)($_POST['sort_order'] ?? 0);
        $status = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        $imagePath = $_POST['image_existing'] ?? '';
        if (!empty($_FILES['image']['name'])) {
            $up = upload_save($_FILES['image'], 'banners');
            if ($up['ok']) $imagePath = $up['path']; else $err = $up['message'];
        }

        if (!$err) {
            if ($id > 0) {
                db_execute(
                    "UPDATE banners SET title=?, image=?, link=?, position=?, sort_order=?, status=? WHERE id=?",
                    'ssssisi',
                    [$title, $imagePath, $link, $position, $sort, $status, $id]
                );
            } else {
                db_execute(
                    "INSERT INTO banners (title, image, link, position, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)",
                    'ssssis',
                    [$title, $imagePath, $link, $position, $sort, $status]
                );
            }
            admin_log((int)$admin['id'], 'save_banner', 'banner', $id, $title);
            $msg = 'Banner disimpan';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        db_execute("DELETE FROM banners WHERE id=?", 'i', [$id]);
        $msg = 'Banner dihapus';
    }
}

$banners = db_fetch_all("SELECT * FROM banners ORDER BY position, sort_order ASC, id DESC");
$editId = (int)($_GET['edit'] ?? 0);
$editB = $editId ? db_fetch("SELECT * FROM banners WHERE id = ?", 'i', [$editId]) : null;

admin_render_header('Banner', 'banners');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>
<?php if ($err): ?><div class="card" style="background:rgba(255,77,109,.08);"><div class="text-danger"><?= e($err) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title"><?= $editB ? 'Edit Banner' : 'Tambah Banner' ?></h3>
  <form method="post" action="" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editB['id'] ?? 0) ?>">
    <input type="hidden" name="image_existing" value="<?= e($editB['image'] ?? '') ?>">
    <div class="form-group"><label class="form-label">Judul</label><input type="text" name="title" class="form-control" required value="<?= e($editB['title'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Link (opsional)</label><input type="url" name="link" class="form-control" value="<?= e($editB['link'] ?? '') ?>"></div>
    <div class="form-group">
      <label class="form-label">Posisi</label>
      <select name="position" class="form-control">
        <option value="home_slider" <?= ($editB['position'] ?? '') === 'home_slider' ? 'selected' : '' ?>>Home Slider</option>
      </select>
    </div>
    <div class="form-group"><label class="form-label">Urutan</label><input type="number" name="sort_order" class="form-control" value="<?= (int)($editB['sort_order'] ?? 0) ?>"></div>
    <div class="form-group">
      <label class="form-label">Gambar (jpg/png/webp, max 5MB)</label>
      <input type="file" name="image" class="form-control" accept="image/*">
      <?php if (!empty($editB['image'])): ?><div class="form-hint">File saat ini: <?= e($editB['image']) ?></div><?php endif; ?>
    </div>
    <div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><option value="active">Aktif</option><option value="inactive" <?= ($editB['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
    <button class="btn btn-primary btn-block"><?= $editB ? 'Simpan' : 'Tambah' ?></button>
    <?php if ($editB): ?><a href="?" class="btn btn-outline btn-block mt-8">Batal</a><?php endif; ?>
  </form>
</div>

<h3 class="mt-16">Daftar Banner</h3>
<div class="admin-grid">
  <?php foreach ($banners as $b): ?>
  <div class="card">
    <?php if ($b['image']): ?><img src="<?= e(url($b['image'])) ?>" style="width:100%;height:130px;object-fit:cover;border-radius:8px;margin-bottom:8px;"><?php endif; ?>
    <div class="fw-700"><?= e($b['title']) ?></div>
    <div class="text-muted f-12"><?= e($b['position']) ?> &middot; sort <?= (int)$b['sort_order'] ?> &middot; <span class="pill pill-<?= $b['status']==='active'?'success':'muted' ?>"><?= e($b['status']) ?></span></div>
    <div style="display:flex;gap:6px;margin-top:8px;">
      <a href="?edit=<?= (int)$b['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;">Edit</a>
      <form method="post" action="" style="flex:1;">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
        <button class="btn btn-danger btn-sm" data-confirm="Hapus banner?" style="width:100%;">Hapus</button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php admin_render_footer(); ?>
