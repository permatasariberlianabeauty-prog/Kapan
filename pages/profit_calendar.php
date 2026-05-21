<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$pageTitle = 'Kalender Profit - ' . APP_NAME;
$activePage = 'profit_calendar';
$comingSoon = ['title' => 'Kalender Profit', 'icon' => 'calendar', 'desc' => 'Lihat profit harian Anda dalam tampilan kalender lengkap dengan grafik bulanan.'];
include INCLUDES_PATH . '/header.php';
include __DIR__ . '/_coming_soon.php';
include INCLUDES_PATH . '/footer.php';
