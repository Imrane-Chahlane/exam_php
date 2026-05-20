<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Database.php';

final class UserModel
{
    public function findByEmail(string $email): ?array
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findOrCreateParticipant(string $name, string $email): int
    {
        $pdo = Database::getInstance();
        $user = $this->findByEmail($email);
        if ($user) {
            return (int)$user['id'];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password, role, created_at)
             VALUES (:name, :email, NULL, "participant", NOW())'
        );
        $stmt->execute([':name' => $name, ':email' => $email]);

        return (int)$pdo->lastInsertId();
    }

    public function findOrCreateOrganizer(string $email): int
    {
        $pdo = Database::getInstance();
        $user = $this->findByEmail($email);
        if ($user) {
            return (int)$user['id'];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password, role, created_at)
             VALUES (:name, :email, NULL, "organizer", NOW())'
        );
        $stmt->execute([
            ':name' => 'Organisateur ' . $email,
            ':email' => $email,
        ]);

        return (int)$pdo->lastInsertId();
    }
}
