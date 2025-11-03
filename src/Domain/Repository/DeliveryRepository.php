<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Delivery;
use App\Domain\ValueObject\DeliveryId;

interface DeliveryRepository
{
    public function save(Delivery $delivery): void;

    public function get(DeliveryId $id): ?Delivery;
}

