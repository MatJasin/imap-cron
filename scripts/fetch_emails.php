<?php
declare(strict_types=1);

// Entry point for cron: import unread emails into tickets.

require_once __DIR__ . '/../app/services/ImapTicketImporter.php';

$importer = new ImapTicketImporter();
$importer->run();
