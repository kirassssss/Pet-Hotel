<?php

class HotelController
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

    // 2.1. GET /api/v1/catalog
    public static function getCatalog(): void
    {
        Response::json([
            'rooms' => HotelModel::getActiveRooms(),
            'services' => HotelModel::getActiveServices(),
        ]);
    }

    // 2.4. GET /api/v1/pets
    public static function getPets(): void
    {
        $account = Auth::user();

        // USER видит только своих питомцев, OPERATOR и ADMIN — всех
        $ownerFilter = ($account['role'] === 'USER') ? $account['id'] : null;
        $items = HotelModel::getPets($ownerFilter);

        Response::json(['items' => $items]);
    }

    // 2.3. POST /api/v1/pets
    public static function createPet(): void
    {
        $account = Auth::user();
        $body = self::getJsonBody();

        $name = trim((string) ($body['name'] ?? ''));
        $species = trim((string) ($body['species'] ?? ''));
        $breed = isset($body['breed']) ? (string) $body['breed'] : null;
        $specialNotes = isset($body['specialNotes']) ? (string) $body['specialNotes'] : null;

        $age = null;
        if (array_key_exists('age', $body) && $body['age'] !== null) {
            if (!is_int($body['age']) || $body['age'] < 0) {
                Response::error(400, 'VALIDATION_ERROR', 'Возраст должен быть неотрицательным целым числом');
            }
            $age = $body['age'];
        }

        if ($name === '' || mb_strlen($name) > 100 || $species === '' || mb_strlen($species) > 50) {
            Response::error(400, 'VALIDATION_ERROR', 'Проверьте обязательные поля name (1..100) и species (1..50)');
        }

        if ($breed !== null && mb_strlen($breed) > 100) {
            Response::error(400, 'VALIDATION_ERROR', 'Порода не может быть длиннее 100 символов');
        }

        // Определяем владельца: для USER только он сам; OPERATOR и ADMIN могут указать ownerId
        $ownerId = $account['id'];
        if (isset($body['ownerId']) && trim((string) $body['ownerId']) !== '') {
            if ($account['role'] === 'USER') {
                Response::error(403, 'FORBIDDEN', 'Роль USER не может указывать другого владельца');
            }
            $ownerId = trim((string) $body['ownerId']);
            if (!HotelModel::accountExists($ownerId)) {
                Response::error(404, 'ACCOUNT_NOT_FOUND', 'Указанный владелец не найден');
            }
        }

        $pet = HotelModel::createPet($ownerId, $name, $species, $breed, $age, $specialNotes);
        Response::json($pet, 201);
    }

    // 2.8. POST /api/v1/rooms (Только ADMIN -> демонстрация 403 Forbidden)
    public static function createRoom(): void
    {
        Auth::requireRole(['ADMIN']);
        $body = self::getJsonBody();

        $number = trim((string) ($body['number'] ?? ''));
        $roomType = trim((string) ($body['roomType'] ?? ''));
        $pricePerDay = $body['pricePerDay'] ?? null;
        $description = trim((string) ($body['description'] ?? ''));

        $allowedTypes = ['STANDARD', 'LUX', 'AVIARY'];

        if (
            $number === '' || mb_strlen($number) > 20 ||
            !in_array($roomType, $allowedTypes, true) ||
            !is_numeric($pricePerDay) || (float) $pricePerDay <= 0 ||
            $description === ''
        ) {
            Response::error(
                400,
                'VALIDATION_ERROR',
                'Некорректные данные номера. Проверьте number, roomType (STANDARD/LUX/AVIARY), pricePerDay > 0 и description'
            );
        }

        if (HotelModel::roomNumberExists($number)) {
            Response::error(409, 'CONFLICT', "Номер или вольер '$number' уже существует");
        }

        $room = HotelModel::createRoom($number, $roomType, (float) $pricePerDay, $description);
        Response::json($room, 201);
    }
}
