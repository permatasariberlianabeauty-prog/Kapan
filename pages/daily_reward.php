<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$pageTitle = 'Hadiah Harian - ' . APP_NAME;
$activePage = 'daily_reward';
$comingSoon = ['title' => 'Hadiah Harian', 'icon' => 'gift', 'desc' => 'Login setiap hari untuk klaim hadiah saldo bonus harian. Streak 7 hari dapat bonus spesial.'];
include INCLUDES_PATH . '/header.php';
include __DIR__ . '/_coming_soon.php';
include INCLUDES_PATH . '/footer.php';
