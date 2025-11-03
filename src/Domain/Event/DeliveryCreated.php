<?php

declare(strict_types=1);

namespace App\Domain\Event;

use App\Domain\ValueObject\DeliveryId;

final class DeliveryCreated
{
    public function __construct(
        public readonly DeliveryId $deliveryId,
        public readonly string $orderId,
        public readonly string $destinationCountry,
        public readonly \DateTimeImmutable $occurredAt,
        public readonly string $addressLine1,
        public readonly ?string $addressLine2,
        public readonly string $postalCode,
        public readonly int $packageWeightGrams,
        public readonly string $trackingId
    ) {}
}

