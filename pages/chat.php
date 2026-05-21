<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$pageTitle = 'Chat - ' . APP_NAME;
$activePage = 'chat';
$comingSoon = [
  'title' => 'Live Chat Admin',
  'icon' => 'message',
  'desc' => 'Chat langsung dengan admin via fitur in-app. Sementara, hubungi kami via WhatsApp.',
  'cta' => ['text' => 'Hubungi via WhatsApp', 'link' => '/pages/contact.php']
];
include INCLUDES_PATH . '/header.php';
include __DIR__ . '/_coming_soon.php';
include INCLUDES_PATH . '/footer.php';
