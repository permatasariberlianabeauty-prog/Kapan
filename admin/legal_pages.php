<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';

$admin = current_admin();
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $slug = preg_replace('/[^a-z0-9_-]/', '', strtolower($_POST['slug'] ?? ''));
        $title = clean_input($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $status = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        if ($id > 0) {
            db_execute("UPDATE legal_pages SET slug=?, title=?, content=?, status=? WHERE id=?",
                'ssssi', [$slug, $title, $content, $status, $id]);
        } else {
            db_execute("INSERT INTO legal_pages (slug, title, content, status) VALUES (?, ?, ?, ?)",
                'ssss', [$slug, $title, $content, $status]);
        }
        admin_log((int)$admin['id'], 'save_legal_page', 'legal_page', $id, $slug);
        $msg = 'Halaman tersimpan';
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        db_execute("DELETE FROM legal_pages WHERE id=?", 'i', [$id]);
        $msg = 'Halaman dihapus';
    }
}

$pages = db_fetch_all("SELECT * FROM legal_pages ORDER BY id ASC");
$editId = (int)($_GET['edit'] ?? 0);
$editP = $editId ? db_fetch("SELECT * FROM legal_pages WHERE id = ?", 'i', [$editId]) : null;

admin_render_header('Halaman Legal', 'legal');
?>
<?php if ($msg): ?><div class="card" style="background:rgba(45,216,129,.08);"><div class="text-success"><?= e($msg) ?></div></div><?php endif; ?>

<div class="card">
  <h3 class="card-title"><?= $editP ? 'Edit Halaman' : 'Tambah Halaman' ?></h3>
  <form method="post" action="">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editP['id'] ?? 0) ?>">
    <div class="admin-grid">
      <div class="form-group">
        <label class="form-label">Slug (huruf kecil, no spasi)</label>
        <input type="text" name="slug" class="form-control" required pattern="[a-z0-9_-]+" value="<?= e($editP['slug'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Judul</label>
        <input type="text" name="title" class="form-control" required value="<?= e($editP['title'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Konten (HTML diizinkan)</label>
      <textarea name="content" class="form-control" rows="12" style="font-family:monospace;font-size:12px;"><?= e($editP['content'] ?? '') ?></textarea>
    </div>
    <div class="form-group">
      <label class="form-label">Status</label>
      <select name="status" class="form-control">
        <option value="active">Aktif</option>
        <option value="inactive" <?= ($editP['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>
    <button class="btn btn-primary btn-block"><?= $editP ? 'Simpan' : 'Tambah' ?></button>
    <?php if ($editP): ?><a href="?" class="btn btn-outline btn-block mt-8">Batal</a><?php endif; ?>
  </form>
</div>

<h3 class="mt-16">Daftar Halaman</h3>
<div class="card">
  <?php foreach ($pages as $p): ?>
    <div class="list-item">
      <div class="li-body">
        <div class="li-title"><?= e($p['title']) ?> <span class="pill pill-info"><?= e($p['slug']) ?></span></div>
        <div class="li-sub">Status: <?= e($p['status']) ?></div>
      </div>
      <div style="display:flex;gap:6px;">
        <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm" style="width:auto;padding:0 12px;">Edit</a>
        <form method="post" action="" style="display:inline;">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-danger btn-sm" data-confirm="Hapus halaman?" style="width:auto;padding:0 12px;">×</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php admin_render_footer(); ?>
