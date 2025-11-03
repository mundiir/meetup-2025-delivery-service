<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\Delivery;
use App\Domain\Repository\DeliveryRepository;
use App\Domain\ValueObject\DeliveryId;
use PDO;

final class PdoDeliveryRepository implements DeliveryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
        $this->initSchema();
    }

    private function initSchema(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS deliveries (
                id TEXT PRIMARY KEY,
                order_id TEXT NOT NULL,
                destination_country TEXT NOT NULL,
                address_line1 TEXT NOT NULL,
                address_line2 TEXT NULL,
                postal_code TEXT NOT NULL,
                package_weight_grams INTEGER NOT NULL,
                status TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
    }

    public function save(Delivery $delivery): void
    {
        $stmt = $this->pdo->prepare('INSERT OR REPLACE INTO deliveries (id, order_id, destination_country, address_line1, address_line2, postal_code, package_weight_grams, status, created_at) VALUES (:id, :orderId, :country, :a1, :a2, :pc, :w, :status, :createdAt)');
        $stmt->execute([
            ':id' => (string)$delivery->id(),
            ':orderId' => $delivery->orderId(),
            ':country' => $delivery->destinationCountry(),
            ':a1' => $delivery->addressLine1(),
            ':a2' => $delivery->addressLine2(),
            ':pc' => $delivery->postalCode(),
            ':w' => $delivery->packageWeightGrams(),
            ':status' => $delivery->status(),
            ':createdAt' => $delivery->createdAt()->format(DATE_ATOM),
        ]);
    }

    public function get(DeliveryId $id): ?Delivery
    {
        $stmt = $this->pdo->prepare('SELECT id, order_id, destination_country, address_line1, address_line2, postal_code, package_weight_grams, status, created_at FROM deliveries WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (string)$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        return Delivery::reconstitute(
            DeliveryId::fromString($row['id']),
            (string)$row['order_id'],
            (string)$row['destination_country'],
            (string)$row['address_line1'],
            $row['address_line2'] !== null ? (string)$row['address_line2'] : null,
            (string)$row['postal_code'],
            (int)$row['package_weight_grams'],
            (string)$row['status'],
            new \DateTimeImmutable((string)$row['created_at'])
        );
    }
}

