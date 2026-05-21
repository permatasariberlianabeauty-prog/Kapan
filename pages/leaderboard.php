<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$pageTitle = 'Leaderboard - ' . APP_NAME;
$activePage = 'leaderboard';
$comingSoon = ['title' => 'Leaderboard', 'icon' => 'trophy', 'desc' => 'Lihat top investor dengan profit terbesar minggu ini, bulan ini, dan sepanjang masa.'];
include INCLUDES_PATH . '/header.php';
include __DIR__ . '/_coming_soon.php';
include INCLUDES_PATH . '/footer.php';
