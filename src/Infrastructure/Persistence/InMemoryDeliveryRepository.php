<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\Delivery;
use App\Domain\Repository\DeliveryRepository;
use App\Domain\ValueObject\DeliveryId;

final class InMemoryDeliveryRepository implements DeliveryRepository
{
    /** @var array<string, Delivery> */
    private array $items = [];

    public function save(Delivery $delivery): void
    {
        $this->items[(string)$delivery->id()] = $delivery;
    }

    public function get(DeliveryId $id): ?Delivery
    {
        return $this->items[(string)$id] ?? null;
    }
}

