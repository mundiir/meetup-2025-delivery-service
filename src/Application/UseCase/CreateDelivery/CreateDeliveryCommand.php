<?php

declare(strict_types=1);

namespace App\Application\UseCase\CreateDelivery;

final class CreateDeliveryCommand
{
    /**
     * @param array{addressLine1:string,addressLine2?:?string,postalCode:string} $address
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $destinationCountry,
        public readonly array $address,
        public readonly int $packageWeightGrams
    ) {
        if ($this->orderId === '') {
            throw new \InvalidArgumentException('orderId cannot be empty');
        }
        if ($this->destinationCountry === '') {
            throw new \InvalidArgumentException('destinationCountry cannot be empty');
        }
        if (!isset($this->address['addressLine1']) || !is_string($this->address['addressLine1']) || $this->address['addressLine1'] === '') {
            throw new \InvalidArgumentException('address.addressLine1 must be a non-empty string');
        }
        if (!isset($this->address['postalCode']) || !is_string($this->address['postalCode']) || $this->address['postalCode'] === '') {
            throw new \InvalidArgumentException('address.postalCode must be a non-empty string');
        }
        if (isset($this->address['addressLine2']) && !is_null($this->address['addressLine2']) && !is_string($this->address['addressLine2'])) {
            throw new \InvalidArgumentException('address.addressLine2 must be a string or null');
        }
        if ($this->packageWeightGrams <= 0) {
            throw new \InvalidArgumentException('packageWeightGrams must be > 0');
        }
    }
}

