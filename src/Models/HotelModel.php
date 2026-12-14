<?php

class HotelModel
{
    public static function getActiveRooms(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            'SELECT id, number, room_type, price_per_day, description
             FROM rooms
             WHERE is_active = 1
             ORDER BY number ASC'
        );

        return array_map(static function (array $row): array {
            return [
                'id' => $row['id'],
                'number' => $row['number'],
                'roomType' => $row['room_type'],
                'pricePerDay' => (float) $row['price_per_day'],
                'description' => $row['description'],
            ];
        }, $stmt->fetchAll());
    }

    public static function getActiveServices(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            'SELECT id, title, price
             FROM services
             WHERE is_active = 1
             ORDER BY title ASC'
        );

        return array_map(static function (array $row): array {
            return [
                'id' => $row['id'],
                'title' => $row['title'],
                'price' => (float) $row['price'],
            ];
        }, $stmt->fetchAll());
    }

    public static function getPets(?string $ownerId = null): array
    {
        $pdo = Database::getConnection();

        if ($ownerId !== null) {
            $stmt = $pdo->prepare(
                'SELECT id, owner_id, name, species, breed, age
                 FROM pets
                 WHERE owner_id = :owner_id
                 ORDER BY created_at DESC'
            );
            $stmt->execute(['owner_id' => $ownerId]);
        } else {
            $stmt = $pdo->query(
                'SELECT id, owner_id, name, species, breed, age
                 FROM pets
                 ORDER BY created_at DESC'
            );
        }

        return array_map(static function (array $row): array {
            return [
                'id' => $row['id'],
                'ownerId' => $row['owner_id'],
                'name' => $row['name'],
                'species' => $row['species'],
                'breed' => $row['breed'],
                'age' => $row['age'] !== null ? (int) $row['age'] : null,
            ];
        }, $stmt->fetchAll());
    }

    public static function accountExists(string $accountId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT 1 FROM accounts WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $accountId]);

        return (bool) $stmt->fetchColumn();
    }

    public static function createPet(
        string $ownerId,
        string $name,
        string $species,
        ?string $breed,
        ?int $age,
        ?string $specialNotes
    ): array {
        $pdo = Database::getConnection();
        $id = Database::generateUuid();

        $stmt = $pdo->prepare(
            'INSERT INTO pets (id, owner_id, name, species, breed, age, special_notes)
             VALUES (:id, :owner_id, :name, :species, :breed, :age, :special_notes)'
        );

        $stmt->execute([
            'id' => $id,
            'owner_id' => $ownerId,
            'name' => trim($name),
            'species' => trim($species),
            'breed' => $breed !== null && trim($breed) !== '' ? trim($breed) : null,
            'age' => $age,
            'special_notes' => $specialNotes !== null && trim($specialNotes) !== '' ? trim($specialNotes) : null,
        ]);

        return [
            'id' => $id,
            'ownerId' => $ownerId,
            'name' => trim($name),
            'species' => trim($species),
            'breed' => $breed !== null && trim($breed) !== '' ? trim($breed) : null,
            'age' => $age,
            'specialNotes' => $specialNotes !== null && trim($specialNotes) !== '' ? trim($specialNotes) : null,
        ];
    }

    public static function roomNumberExists(string $number): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT 1 FROM rooms WHERE number = :number LIMIT 1');
        $stmt->execute(['number' => trim($number)]);

        return (bool) $stmt->fetchColumn();
    }

    public static function createRoom(string $number, string $roomType, float $pricePerDay, string $description): array
    {
        $pdo = Database::getConnection();
        $id = Database::generateUuid();
        $cleanNumber = trim($number);

        $stmt = $pdo->prepare(
            'INSERT INTO rooms (id, number, room_type, price_per_day, description, is_active)
             VALUES (:id, :number, :room_type, :price_per_day, :description, 1)'
        );

        $stmt->execute([
            'id' => $id,
            'number' => $cleanNumber,
            'room_type' => $roomType,
            'price_per_day' => $pricePerDay,
            'description' => trim($description),
        ]);

        return [
            'id' => $id,
            'number' => $cleanNumber,
            'roomType' => $roomType,
            'pricePerDay' => round($pricePerDay, 2),
            'isActive' => true,
        ];
    }
}
