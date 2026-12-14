<?php

class Auth
{
    public static function getHeaderUserId(): ?string
    {
        $userId = $_SERVER['HTTP_X_USER_ID'] ?? null;
        if ($userId === null || trim($userId) === '') {
            return null;
        }
        return trim($userId);
    }

    public static function user(): array
    {
        $userId = self::getHeaderUserId();
        if ($userId === null) {
            Response::error(401, 'UNAUTHORIZED', 'Отсутствует заголовок X-User-Id');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM accounts WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $account = $stmt->fetch();

        if (!$account || !(bool) $account['is_logged_in']) {
            Response::error(401, 'UNAUTHORIZED', 'Учётная запись не найдена или вход не выполнен');
        }

        if ((bool) $account['is_blocked']) {
            Response::error(403, 'ACCOUNT_BLOCKED', 'Учётная запись заблокирована');
        }

        return $account;
    }

    public static function requireRole(array $allowedRoles): array
    {
        $account = self::user();

        if (!in_array($account['role'], $allowedRoles, true)) {
            Response::error(
                403,
                'FORBIDDEN',
                'Недостаточно прав. Требуется роль: ' . implode(' или ', $allowedRoles)
            );
        }

        return $account;
    }

    public static function guestOnly(): void
    {
        $userId = self::getHeaderUserId();
        if ($userId === null) {
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT is_logged_in FROM accounts WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $account = $stmt->fetch();

        if ($account && (bool) $account['is_logged_in']) {
            Response::error(403, 'ALREADY_AUTHENTICATED', 'Запрос недоступен для уже вошедшей учётной записи');
        }
    }
}
