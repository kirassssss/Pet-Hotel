<?php

class AccountModel
{
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM accounts WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function create(string $email, string $password, string $fullName): array
    {
        $pdo = Database::getConnection();
        $id = Database::generateUuid();
        $normalizedEmail = mb_strtolower(trim($email));
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare(
            'INSERT INTO accounts (id, email, password_hash, full_name, role, email_confirmed, is_logged_in, is_blocked)
             VALUES (:id, :email, :password_hash, :full_name, :role, 0, 0, 0)'
        );

        $stmt->execute([
            'id' => $id,
            'email' => $normalizedEmail,
            'password_hash' => $passwordHash,
            'full_name' => trim($fullName),
            'role' => 'USER',
        ]);

        return [
            'accountId' => $id,
            'email' => $normalizedEmail,
        ];
    }

    public static function confirmEmail(string $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE accounts SET email_confirmed = 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function setLoggedIn(string $id, bool $status): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE accounts SET is_logged_in = :status WHERE id = :id');
        $stmt->execute([
            'status' => $status ? 1 : 0,
            'id' => $id,
        ]);
    }

    public static function updatePasswordAndLogout(string $id, string $newPassword): void
    {
        $pdo = Database::getConnection();
        $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare(
            'UPDATE accounts SET password_hash = :password_hash, is_logged_in = 0 WHERE id = :id'
        );
        $stmt->execute([
            'password_hash' => $passwordHash,
            'id' => $id,
        ]);
    }
}
