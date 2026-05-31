<?php
declare(strict_types=1);

// Admin bootstrap — must be loaded at the top of every admin page
require_once __DIR__ . '/../bootstrap.php';
requireAdmin();

define('ADMIN_BASE', '/admin');
