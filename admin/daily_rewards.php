<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';
admin_render_header('Hadiah Harian', 'daily_rewards');
$comingSoon = ['title' => 'Hadiah Harian', 'icon' => 'gift', 'desc' => 'Atur reward per hari (1-7), bonus spesial day-7, statistik klaim. Tabel: daily_reward_settings, daily_reward_items, user_daily_claims.'];
include __DIR__ . '/_admin_coming_soon.php';
admin_render_footer();
