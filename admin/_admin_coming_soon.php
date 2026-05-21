<?php
if (!defined('NOXARA')) { exit('No direct access'); }
$cs = $comingSoon ?? ['title' => 'Segera Hadir', 'icon' => 'rocket', 'desc' => 'Fitur ini akan dibuat di fase berikutnya.'];
$iconUrl = asset_url('assets/img/icons/icons.svg');
?>
<div class="card text-center" style="padding:40px 20px;">
  <div style="width:80px;height:80px;border-radius:50%;background:var(--bg-elev-2);display:grid;place-items:center;margin:0 auto 16px;color:var(--accent-cyan);">
    <svg class="icon" width="36" height="36"><use href="<?= e($iconUrl) ?>#icon-<?= e($cs['icon']) ?>"/></svg>
  </div>
  <h2 style="font-size:1.2rem;"><?= e($cs['title']) ?></h2>
  <span class="pill pill-warning" style="margin-bottom:14px;display:inline-block;">FASE 2</span>
  <p class="text-secondary"><?= e($cs['desc']) ?></p>
  <p class="text-muted f-12 mt-12">Tabel database sudah disiapkan. Tinggal implementasi UI &amp; logic admin.</p>
</div>
