<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';
admin_render_header('Iklan', 'ads');
$comingSoon = ['title' => 'Kelola Iklan', 'icon' => 'tv', 'desc' => 'CRUD iklan, atur reward per tonton, daily limit, statistik tayangan. Tabel: ads, ad_watches, ad_settings.'];
include __DIR__ . '/_admin_coming_soon.php';
admin_render_footer();
