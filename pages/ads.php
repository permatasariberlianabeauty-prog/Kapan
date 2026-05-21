<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$pageTitle = 'Iklan - ' . APP_NAME;
$activePage = 'ads';
$comingSoon = ['title' => 'Tonton Iklan', 'icon' => 'tv', 'desc' => 'Tonton iklan setiap hari untuk dapat saldo bonus tambahan. Fitur sedang disiapkan.'];
include INCLUDES_PATH . '/header.php';
include __DIR__ . '/_coming_soon.php';
include INCLUDES_PATH . '/footer.php';
