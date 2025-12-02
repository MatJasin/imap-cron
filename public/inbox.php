<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/config.php';

$flash = null;
$title = 'Inbox (Unread Emails)';
$emails = [];
$error = null;
$info  = null;

if (!extension_loaded('imap')) {
    $error = 'PHP IMAP extension is not enabled.';
} else {
    $mailbox = env('IMAP_MAILBOX', '{imap.gmail.com:993/imap/ssl}INBOX');
    $user    = env('IMAP_USER', '');
    $pass    = env('IMAP_PASS', '');

    if ($mailbox === '' || $user === '' || $pass === '') {
        $error = 'IMAP_MAILBOX, IMAP_USER, and IMAP_PASS must be set in .env.';
    } else {
        $inbox = @imap_open($mailbox, $user, $pass);

        if (!$inbox) {
            $error = 'IMAP ERROR: ' . imap_last_error();
        } else {
            $ids = imap_search($inbox, 'UNSEEN') ?: [];

            if (count($ids) === 0) {
                $info = 'No unread emails.';
            } else {
                sort($ids);

                foreach ($ids as $id) {
                    $overviewList = imap_fetch_overview($inbox, (string)$id, 0) ?: [];
                    $overview     = $overviewList[0] ?? null;
                    $header       = imap_headerinfo($inbox, (int)$id);

                    $from = null;
                    if (!empty($header->from) && isset($header->from[0]->mailbox, $header->from[0]->host)) {
                        $from = $header->from[0]->mailbox . '@' . $header->from[0]->host;
                    } elseif ($overview !== null && isset($overview->from)) {
                        $from = extractEmailAddress((string)$overview->from);
                    }

                    $subject = $overview !== null && isset($overview->subject)
                        ? decodeMimeStr((string)$overview->subject)
                        : '(no subject)';

                    $dateStr = $overview !== null && isset($overview->date) ? (string)$overview->date : '';
                    $date    = $dateStr !== '' ? date('Y-m-d H:i', strtotime($dateStr)) : '';

                    $body    = getPlainBody($inbox, (int)$id);
                    $snippet = $body === '' ? '(no content)' : trim(mb_strimwidth($body, 0, 180, '...'));

                    $emails[] = [
                        'from'    => $from ?? '(unknown)',
                        'subject' => $subject,
                        'date'    => $date,
                        'snippet' => $snippet,
                    ];
                }
            }

            imap_close($inbox);
        }
    }
}

ob_start();
require __DIR__ . '/../app/views/inbox.php';
$content = ob_get_clean();

require __DIR__ . '/../app/views/layout.php';

/**
 * Extract email address from a string like 'John Doe <john@example.com>'.
 */
function extractEmailAddress(string $from): ?string
{
    if (preg_match('/<([^>]+)>/', $from, $matches)) {
        return $matches[1];
    }

    if (filter_var(trim($from), FILTER_VALIDATE_EMAIL)) {
        return trim($from);
    }

    return null;
}

/**
 * Decode MIME encoded header strings.
 */
function decodeMimeStr(string $string): string
{
    $result   = '';
    $elements = imap_mime_header_decode($string);
    foreach ($elements as $element) {
        $charset = $element->charset;
        $text    = $element->text;
        if ($charset !== 'default') {
            $text = iconv($charset, 'UTF-8//TRANSLIT', $text);
        }
        $result .= $text;
    }
    return $result;
}

/**
 * Extract plain text body without marking the message as seen.
 */
function getPlainBody($inbox, int $msgNumber): string
{
    $structure = imap_fetchstructure($inbox, $msgNumber);

    if (!isset($structure->parts)) {
        $body = imap_body($inbox, $msgNumber, FT_PEEK);
        return decodeBody($body, $structure->encoding ?? 0);
    }

    $body = '';

    foreach ($structure->parts as $partNumber => $part) {
        $isText  = isset($part->type) && $part->type === 0; // 0 = text
        $isPlain = isset($part->subtype) && strtoupper($part->subtype) === 'PLAIN';

        if ($isText && $isPlain) {
            $partBody = imap_fetchbody($inbox, $msgNumber, (string)($partNumber + 1), FT_PEEK);
            $body     = decodeBody($partBody, $part->encoding ?? 0);
            break;
        }
    }

    if ($body === '') {
        $partBody = imap_fetchbody($inbox, $msgNumber, '1', FT_PEEK);
        $body     = decodeBody($partBody, $structure->encoding ?? 0);
    }

    $body = strip_tags($body);

    return trim($body);
}

/**
 * Decode a body based on encoding.
 */
function decodeBody(string $body, int $encoding): string
{
    switch ($encoding) {
        case ENCBASE64:
            return base64_decode($body) ?: '';
        case ENCQUOTEDPRINTABLE:
            return quoted_printable_decode($body);
        default:
            return $body;
    }
}
