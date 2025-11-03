<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\DeliveryId;

final class Delivery
{
    public const STATUS_CREATED = 'created';

    private DeliveryId $id;
    private string $orderId;
    private string $destinationCountry;
    private string $addressLine1;
    private ?string $addressLine2;
    private string $postalCode;
    private int $packageWeightGrams;
    private string $status;
    private \DateTimeImmutable $createdAt;

    private function __construct(
        DeliveryId $id,
        string $orderId,
        string $destinationCountry,
        string $addressLine1,
        ?string $addressLine2,
        string $postalCode,
        int $packageWeightGrams,
        string $status,
        \DateTimeImmutable $createdAt
    ) {
        if ($orderId === '') {
            throw new \InvalidArgumentException('orderId cannot be empty');
        }
        if ($packageWeightGrams <= 0) {
            throw new \InvalidArgumentException('packageWeightGrams must be > 0');
        }
        $this->id = $id;
        $this->orderId = $orderId;
        $this->destinationCountry = strtoupper($destinationCountry);
        $this->addressLine1 = $addressLine1;
        $this->addressLine2 = $addressLine2;
        $this->postalCode = strtoupper($postalCode);
        $this->packageWeightGrams = $packageWeightGrams;
        $this->status = $status;
        $this->createdAt = $createdAt;
    }

    public static function create(
        string $orderId,
        string $destinationCountry,
        string $addressLine1,
        ?string $addressLine2,
        string $postalCode,
        int $packageWeightGrams
    ): self {
        return new self(
            DeliveryId::generate(),
            $orderId,
            $destinationCountry,
            $addressLine1,
            $addressLine2,
            $postalCode,
            $packageWeightGrams,
            self::STATUS_CREATED,
            new \DateTimeImmutable()
        );
    }

    public static function reconstitute(
        DeliveryId $id,
        string $orderId,
        string $destinationCountry,
        string $addressLine1,
        ?string $addressLine2,
        string $postalCode,
        int $packageWeightGrams,
        string $status,
        \DateTimeImmutable $createdAt
    ): self {
        return new self(
            $id,
            $orderId,
            $destinationCountry,
            $addressLine1,
            $addressLine2,
            $postalCode,
            $packageWeightGrams,
            $status,
            $createdAt
        );
    }

    public function id(): DeliveryId { return $this->id; }
    public function orderId(): string { return $this->orderId; }
    public function destinationCountry(): string { return $this->destinationCountry; }
    public function addressLine1(): string { return $this->addressLine1; }
    public function addressLine2(): ?string { return $this->addressLine2; }
    public function postalCode(): string { return $this->postalCode; }
    public function packageWeightGrams(): int { return $this->packageWeightGrams; }
    public function status(): string { return $this->status; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
}

