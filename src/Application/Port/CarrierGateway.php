<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Exception\TransientCarrierException;

interface CarrierGateway
{
    /**
     * Books a shipment and returns a tracking ID on success.
     * Should throw TransientCarrierException on temporary failures.
     *
     * @param array{addressLine1:string,addressLine2:?string,postalCode:string} $normalizedAddress
     * @return string trackingId
     * @throws TransientCarrierException|\RuntimeException
     */
    public function bookShipment(string $orderId, string $destinationCountry, array $normalizedAddress, int $packageWeightGrams): string;
}

