<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/config.php';

session_start();

// Simple flash message handling
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

$title = 'Create Ticket';

ob_start();
require __DIR__ . '/../app/views/webform.php';
$content = ob_get_clean();

require __DIR__ . '/../app/views/layout.php';
