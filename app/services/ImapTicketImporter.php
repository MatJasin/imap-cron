<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Ticket.php';

class ImapTicketImporter
{
    private string $mailbox;
    private string $username;
    private string $password;
    private ?string $allowedSender;
    private ?string $allowedRecipient;

    //config IMAP details
    public function __construct()
    {
        $this->mailbox  = env('IMAP_MAILBOX', '{imap.gmail.com:993/imap/ssl}INBOX');
        $this->username = (string) env('IMAP_USER', '');
        $this->password = (string) env('IMAP_PASS', '');
        $allowed = env('MAIL_FROM_EMAIL');
        $this->allowedSender = $allowed !== null ? strtolower(trim($allowed)) : null;
        $this->allowedRecipient = $allowed !== null ? strtolower(trim($allowed)) : null;
    }

    /**
     * Connect to IMAP and process unread emails into tickets.
     */
    public function run(): void
    {
        if ($this->username === '' || $this->password === '') {
            echo "[ERROR] IMAP_USER or IMAP_PASS not configured.\n";
            return;
        }
        if ($this->mailbox === '') {
            echo "[ERROR] IMAP_MAILBOX not configured.\n";
            return;
        }

        $inbox = @imap_open($this->mailbox, $this->username, $this->password);

        if (!$inbox) {
            echo '[ERROR] Cannot connect to IMAP: ' . imap_last_error() . "\n";
            return;
        }

        // Build search: unread messages. If you want to restrict by recipient, uncomment the lines below.
        $search = 'UNSEEN';
        // $searchParts = ['UNSEEN'];
        // if ($this->allowedRecipient !== null) {
        //     $searchParts[] = sprintf('TO "%s"', $this->allowedRecipient);
        // }
        // $search = implode(' ', $searchParts);

        $emails = imap_search($inbox, $search);
        // Example: to target already-seen messages instead, use the following line and comment the one above.
        // $emails = imap_search($inbox, 'SEEN');

        if ($emails === false || count($emails) === 0) {
            echo "No new emails.\n";
            imap_close($inbox);
            return;
        }

        // Process from the oldest to the newest
        sort($emails);

        foreach ($emails as $emailNumber) {
            $overview = imap_fetch_overview($inbox, (string)$emailNumber, 0);
            $header   = imap_headerinfo($inbox, $emailNumber);

            // If you want to process only unseen messages, keep this block; to include seen messages, leave it commented.
            // if (!empty($overview[0]->seen)) {
            //     continue;
            // }

            $fromEmail = null;
            if (!empty($header->from) && isset($header->from[0]->mailbox, $header->from[0]->host)) {
                $fromEmail = $header->from[0]->mailbox . '@' . $header->from[0]->host;
            } elseif (!empty($overview[0]->from)) {
                // Fallback simple parsing
                $fromEmail = $this->extractEmailAddress($overview[0]->from);
            }

            if ($fromEmail === null) {
                // Skip if no sender email
                echo "[WARN] Could not determine sender email for message {$emailNumber}. Skipping.\n";
                // Mark as seen to avoid endless loop
                imap_setflag_full($inbox, (string)$emailNumber, "\\Seen");
                continue;
            }

            // If filtering by sender, skip unmatched messages (leave unread)
            if ($this->allowedSender !== null && strtolower($fromEmail) !== $this->allowedSender) {
                echo "[INFO] Skipping email {$emailNumber}: sender {$fromEmail} does not match {$this->allowedSender}.\n";
                continue;
            }

            $subject = isset($overview[0]->subject) ? $this->decodeMimeStr($overview[0]->subject) : null;
            $body    = $this->getBody($inbox, $emailNumber);

            // Create ticket from email
            $ticketId = Ticket::createFromEmail([
                'email'   => $fromEmail,
                'subject' => $subject,
                'message' => $body ?: '(no content)',
            ]);

            echo "Created ticket #{$ticketId} from email {$emailNumber}.\n";

            // Mark as seen
            imap_setflag_full($inbox, (string)$emailNumber, "\\Seen");
        }

        imap_close($inbox);
    }

    /**
     * Extract plain text body.
     */
    private function getBody($inbox, int $msgNumber): string
    {
        $structure = imap_fetchstructure($inbox, $msgNumber);

        if (!isset($structure->parts)) {
            $body = imap_body($inbox, $msgNumber);
            return $this->decodeBody($body, $structure->encoding ?? 0);
        }

        $body = '';

        // Look for text/plain
        foreach ($structure->parts as $partNumber => $part) {
            $isText = isset($part->type) && $part->type === 0; // 0 = text
            $isPlain = isset($part->subtype) && strtoupper($part->subtype) === 'PLAIN';

            if ($isText && $isPlain) {
                $partBody = imap_fetchbody($inbox, $msgNumber, (string)($partNumber + 1));
                $body = $this->decodeBody($partBody, $part->encoding ?? 0);
                break;
            }
        }

        // Fallback: first part
        if ($body === '') {
            $partBody = imap_fetchbody($inbox, $msgNumber, '1');
            $body = $this->decodeBody($partBody, $structure->encoding ?? 0);
        }

        // Strip HTML if any accidentally present
        $body = strip_tags($body);

        return trim($body);
    }

    /**
     * Decode a body based on encoding.
     */
    private function decodeBody(string $body, int $encoding): string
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

    /**
     * Decode MIME encoded header strings.
     */
    private function decodeMimeStr(string $string): string
    {
        $result = '';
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
     * Extract email address from a string like 'John Doe <john@example.com>'.
     */
    private function extractEmailAddress(string $from): ?string
    {
        if (preg_match('/<([^>]+)>/', $from, $matches)) {
            return $matches[1];
        }

        if (filter_var(trim($from), FILTER_VALIDATE_EMAIL)) {
            return trim($from);
        }

        return null;
    }
}
