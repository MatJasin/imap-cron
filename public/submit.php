<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/models/Ticket.php';
require_once __DIR__ . '/../app/helpers/mail.php';

session_start();

// Basic validation
$errors = [];
$old    = [
    'name'    => $_POST['name']    ?? '',
    'email'   => $_POST['email']   ?? '',
    'phone'   => $_POST['phone']   ?? '',
    'subject' => $_POST['subject'] ?? '',
    'message' => $_POST['message'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$email   = trim((string)($_POST['email']   ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid email is required.';
}

if ($message === '') {
    $errors[] = 'Message is required.';
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old']    = $old;
    header('Location: index.php');
    exit;
}

// Send notification email to TICKET_NOTIFY_EMAIL
$notifyTo = env('TICKET_NOTIFY_EMAIL', '');
if ($notifyTo !== '') {
    $subject = 'New Ticket #' . $ticketId;
    $bodyLines = [
        'A new ticket has been created via webform.',
        '',
        'Ticket ID: ' . $ticketId,
        'Name: ' . ($old['name'] ?: '(not provided)'),
        'Email: ' . $email,
        'Phone: ' . ($old['phone'] ?: '(not provided)'),
        'Subject: ' . ($old['subject'] ?: '(not provided)'),
        '',
        'Message:',
        $message,
    ];
    $body = implode("\n", $bodyLines);

    send_ticket_email($notifyTo, $subject, $body);
}

// Flash success and redirect
$_SESSION['flash'] = [
    'type'    => 'success',
    'message' => 'Ticket created successfully.',
];

header('Location: index.php');
exit;
