<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$pageTitle = 'Misi - ' . APP_NAME;
$activePage = 'missions';
$comingSoon = ['title' => 'Misi', 'icon' => 'target', 'desc' => 'Selesaikan misi harian dan mingguan untuk dapat reward saldo bonus.'];
include INCLUDES_PATH . '/header.php';
include __DIR__ . '/_coming_soon.php';
include INCLUDES_PATH . '/footer.php';
