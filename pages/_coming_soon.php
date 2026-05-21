<?php
if (!defined('NOXARA')) { exit('No direct access'); }
$cs = $comingSoon ?? [];
$icon = $cs['icon'] ?? 'rocket';
$title = $cs['title'] ?? 'Segera Hadir';
$desc = $cs['desc'] ?? 'Fitur ini sedang disiapkan.';
$cta = $cs['cta'] ?? null;
$iconUrl = asset_url('assets/img/icons/icons.svg');
?>
<div class="container">
  <div class="card text-center has-particles" data-anim="anim-pop" style="padding:40px 20px;position:relative;overflow:hidden;">
    <div style="width:96px;height:96px;border-radius:50%;background:var(--gradient-primary);display:grid;place-items:center;margin:0 auto 16px;color:#fff;box-shadow:var(--shadow-glow);" class="anim-float">
      <svg class="icon" width="44" height="44"><use href="<?= e($iconUrl) ?>#icon-<?= e($icon) ?>"/></svg>
    </div>
    <h2 class="text-display" style="background:var(--gradient-primary);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;font-size:1.6rem;margin-bottom:6px;"><?= e($title) ?></h2>
    <span class="pill pill-info" style="margin-bottom:14px;display:inline-block;">SEGERA HADIR</span>
    <p class="text-secondary" style="max-width:320px;margin:0 auto 14px;line-height:1.6;"><?= e($desc) ?></p>
    <?php if ($cta): ?>
      <a href="<?= e(url($cta['link'])) ?>" class="btn btn-primary" style="max-width:240px;margin:0 auto;"><?= e($cta['text']) ?></a>
    <?php endif; ?>
  </div>
</div>
