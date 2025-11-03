<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Exception\DeliveryRejectedException;
use App\Application\Exception\UnsupportedDestinationCountryException;

interface AddressValidator
{
    /**
     * Validates and normalizes address fields for a destination country.
     * Returns normalized address array [addressLine1, addressLine2|null, postalCode].
     *
     * @param array{addressLine1:string,addressLine2?:?string,postalCode:string} $address
     * @return array{addressLine1:string,addressLine2:?string,postalCode:string}
     * @throws UnsupportedDestinationCountryException|DeliveryRejectedException
     */
    public function validateAndNormalize(string $country, array $address): array;
}

