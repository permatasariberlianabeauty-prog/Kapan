<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';
admin_render_header('Chat Admin', 'chat');
$comingSoon = ['title' => 'Live Chat', 'icon' => 'message', 'desc' => 'Inbox chat dari user, balas pesan, template balasan cepat. Tabel: chat_rooms, chat_messages, chat_templates.'];
include __DIR__ . '/_admin_coming_soon.php';
admin_render_footer();
