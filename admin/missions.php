<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once __DIR__ . '/_admin_layout.php';
admin_render_header('Misi', 'missions');
$comingSoon = ['title' => 'Misi', 'icon' => 'target', 'desc' => 'Buat misi harian/mingguan dengan target & reward. Tabel: missions, user_missions.'];
include __DIR__ . '/_admin_coming_soon.php';
admin_render_footer();
