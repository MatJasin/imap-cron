<?php
declare(strict_types=1);

// Always load config relative to project root so .env is read.
require_once __DIR__ . '/../app/config/config.php';

$mailbox = env('IMAP_MAILBOX', '{imap.gmail.com:993/imap/ssl}INBOX');
$user    = env('IMAP_USER', '');
$pass    = env('IMAP_PASS', '');

if ($user === '' || $pass === '') {
    fwrite(STDERR, "IMAP config missing: set IMAP_USER and IMAP_PASS in .env\n");
    exit(1);
}

$inbox = @imap_open($mailbox, $user, $pass);

if (!$inbox) {
    echo "IMAP ERROR: " . imap_last_error() . PHP_EOL;
    echo "Mailbox used: {$mailbox}" . PHP_EOL;
} else {
    echo "IMAP CONNECTED OK!";
    imap_close($inbox);
}
