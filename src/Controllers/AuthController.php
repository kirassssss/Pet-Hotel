<?php

class AuthController
{
    private static function getJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            Response::error(400, 'VALIDATION_ERROR', 'Некорректный формат JSON');
        }

        return $data;
    }

    private static function validatePassword(string $password): bool
    {
        $len = mb_strlen($password);
        if ($len < 8 || $len > 128) {
            return false;
        }
        return (bool) preg_match('/[A-Za-zА-Яа-яЁё]/u', $password) && (bool) preg_match('/\d/', $password);
    }

    // 1.1. POST /api/v1/auth/register
    public static function register(): void
    {
        Auth::guestOnly();
        $body = self::getJsonBody();

        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $fullName = trim((string) ($body['fullName'] ?? ''));

        $details = [];
        if ($email === '' || mb_strlen($email) > 320 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $details[] = 'Некорректный email';
        }
        if (!self::validatePassword($password)) {
            $details[] = 'Пароль должен быть от 8 до 128 символов и содержать минимум 1 букву и 1 цифру';
        }
        if ($fullName === '' || mb_strlen($fullName) > 200) {
            $details[] = 'ФИО должно содержать от 1 до 200 символов';
        }

        if (!empty($details)) {
            Response::error(400, 'VALIDATION_ERROR', 'Ошибка валидации данных', $details);
        }

        if (AccountModel::findByEmail($email) !== null) {
            Response::error(409, 'EMAIL_ALREADY_EXISTS', 'Такой email уже зарегистрирован');
        }

        $created = AccountModel::create($email, $password, $fullName);
        Response::json($created, 201);
    }

    // 1.2. POST /api/v1/auth/confirm-email
    public static function confirmEmail(): void
    {
        Auth::guestOnly();
        $body = self::getJsonBody();
        $email = trim((string) ($body['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error(400, 'VALIDATION_ERROR', 'Email пустой или неверного формата');
        }

        $account = AccountModel::findByEmail($email);
        if ($account === null) {
            Response::error(404, 'ACCOUNT_NOT_FOUND', 'Учётной записи с таким email нет');
        }

        if ((bool) $account['email_confirmed']) {
            Response::error(409, 'EMAIL_ALREADY_CONFIRMED', 'Email уже был подтверждён');
        }

        AccountModel::confirmEmail($account['id']);
        Response::json(['emailConfirmed' => true]);
    }

    // 1.3. POST /api/v1/auth/login
    public static function login(): void
    {
        Auth::guestOnly();
        $body = self::getJsonBody();

        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($email === '' || $password === '') {
            Response::error(400, 'VALIDATION_ERROR', 'Необходимо указать email и пароль');
        }

        $account = AccountModel::findByEmail($email);
        if ($account === null || !password_verify($password, $account['password_hash'])) {
            Response::error(401, 'INVALID_CREDENTIALS', 'Неверный email или пароль');
        }

        if (!(bool) $account['email_confirmed']) {
            Response::error(403, 'EMAIL_NOT_CONFIRMED', 'Email ещё не подтверждён');
        }

        if ((bool) $account['is_blocked']) {
            Response::error(403, 'ACCOUNT_BLOCKED', 'Учётная запись заблокирована');
        }

        AccountModel::setLoggedIn($account['id'], true);

        Response::json([
            'id' => $account['id'],
            'email' => $account['email'],
            'fullName' => $account['full_name'],
            'role' => $account['role'],
        ]);
    }

    // 1.4. POST /api/v1/auth/password-reset
    public static function passwordReset(): void
    {
        Auth::guestOnly();
        $body = self::getJsonBody();

        $email = trim((string) ($body['email'] ?? ''));
        $newPassword = (string) ($body['newPassword'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !self::validatePassword($newPassword)) {
            Response::error(400, 'VALIDATION_ERROR', 'Некорректный email или слабый новый пароль');
        }

        $account = AccountModel::findByEmail($email);
        if ($account === null) {
            Response::error(404, 'ACCOUNT_NOT_FOUND', 'Учётной записи с таким email нет');
        }

        if (!(bool) $account['email_confirmed']) {
            Response::error(403, 'EMAIL_NOT_CONFIRMED', 'Email учётной записи не подтверждён');
        }

        AccountModel::updatePasswordAndLogout($account['id'], $newPassword);
        Response::json(['passwordChanged' => true]);
    }

    // 1.5. POST /api/v1/auth/logout
    public static function logout(): void
    {
        $account = Auth::user();
        AccountModel::setLoggedIn($account['id'], false);
        Response::json(['loggedOut' => true]);
    }

    // 1.6. GET /api/v1/account
    public static function getAccount(): void
    {
        $account = Auth::user();
        Response::json([
            'id' => $account['id'],
            'email' => $account['email'],
            'fullName' => $account['full_name'],
            'role' => $account['role'],
            'emailConfirmed' => (bool) $account['email_confirmed'],
        ]);
    }
}
