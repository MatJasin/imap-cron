<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class Ticket
{
    public int $id;
    public ?string $name;
    public string $email;
    public ?string $phone;
    public ?string $subject;
    public string $message;
    public string $source;
    public string $created_at;

    /**
     * Insert a ticket from webform data.
     *
     * @param array $data
     * @return int Inserted ticket ID
     */
    public static function createFromWebform(array $data): int
    {
        $pdo = db();

        $stmt = $pdo->prepare(
            'INSERT INTO tickets (name, email, phone, subject, message, source, created_at)
             VALUES (:name, :email, :phone, :subject, :message, :source, NOW())'
        );

        $stmt->execute([
            ':name'    => $data['name'] ?? null,
            ':email'   => $data['email'],
            ':phone'   => $data['phone'] ?? null,
            ':subject' => $data['subject'] ?? null,
            ':message' => $data['message'],
            ':source'  => 'webform',
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Insert a ticket created from email.
     *
     * @param array $data
     * @return int Inserted ticket ID
     */
    public static function createFromEmail(array $data): int
    {
        $pdo = db();

        $stmt = $pdo->prepare(
            'INSERT INTO tickets (name, email, phone, subject, message, source, created_at)
             VALUES (:name, :email, :phone, :subject, :message, :source, NOW())'
        );

        $stmt->execute([
            ':name'    => null,
            ':email'   => $data['email'],
            ':phone'   => null,
            ':subject' => $data['subject'] ?? null,
            ':message' => $data['message'],
            ':source'  => 'email',
        ]);

        return (int)$pdo->lastInsertId();
    }
}
