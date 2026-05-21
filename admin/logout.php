<?php
require_once __DIR__ . '/../config/bootstrap.php';
logout_admin();
redirect('/admin/login.php');
