<?php

declare(strict_types=1);

namespace App\Infrastructure\Service;

use App\Application\Exception\DeliveryRejectedException;
use App\Application\Exception\UnsupportedDestinationCountryException;
use App\Application\Port\AddressValidator;

final class SimpleAddressValidator implements AddressValidator
{
    public function validateAndNormalize(string $country, array $address): array
    {
        $country = strtoupper($country);
        $addressLine1 = trim((string)($address['addressLine1'] ?? ''));
        $addressLine2 = $address['addressLine2'] ?? null;
        $postalCode = trim((string)($address['postalCode'] ?? ''));

        if ($addressLine1 === '' || $postalCode === '') {
            throw new DeliveryRejectedException('Address line1 and postalCode are required');
        }
        if (!is_null($addressLine2) && !is_string($addressLine2)) {
            throw new DeliveryRejectedException('addressLine2 must be string or null');
        }

        $postalCode = strtoupper($postalCode);

        switch ($country) {
            case 'US':
                if (!preg_match('/^\d{5}(-\d{4})?$/', $postalCode)) {
                    throw new DeliveryRejectedException('Invalid US postal code');
                }
                break;
            case 'DE':
                if (!preg_match('/^\d{5}$/', $postalCode)) {
                    throw new DeliveryRejectedException('Invalid DE postal code');
                }
                break;
            case 'UA':
                if (!preg_match('/^\d{5}$/', $postalCode)) {
                    throw new DeliveryRejectedException('Invalid UA postal code');
                }
                break;
            default:
                throw new UnsupportedDestinationCountryException("Unsupported destination country: {$country}");
        }

        return [
            'addressLine1' => $addressLine1,
            'addressLine2' => is_string($addressLine2) ? trim($addressLine2) : null,
            'postalCode' => $postalCode,
        ];
    }
}

