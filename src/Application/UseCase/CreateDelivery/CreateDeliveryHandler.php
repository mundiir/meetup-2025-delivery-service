<?php

declare(strict_types=1);

namespace App\Application\UseCase\CreateDelivery;

use App\Application\Exception\TransientCarrierException;
use App\Application\Exception\UnsupportedDestinationCountryException;
use App\Application\Port\AddressValidator;
use App\Application\Port\CarrierGateway;
use App\Domain\Entity\Delivery;
use App\Domain\Event\DeliveryCreated;
use App\Domain\Repository\DeliveryRepository;

final class CreateDeliveryHandler
{
    private const SUPPORTED_COUNTRIES = ['US', 'DE', 'UA'];

    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly AddressValidator $validator,
        private readonly CarrierGateway $carrier
    ) {}

    public function __invoke(CreateDeliveryCommand $cmd): DeliveryCreated
    {
        $country = strtoupper($cmd->destinationCountry);
        if (!in_array($country, self::SUPPORTED_COUNTRIES, true)) {
            throw new UnsupportedDestinationCountryException("Unsupported destination country: {$country}");
        }

        $normalized = $this->validator->validateAndNormalize($country, $cmd->address);

        $delivery = Delivery::create(
            $cmd->orderId,
            $country,
            $normalized['addressLine1'],
            $normalized['addressLine2'],
            $normalized['postalCode'],
            $cmd->packageWeightGrams
        );

        // Book shipment with retries on transient carrier issues
        $maxAttempts = 3;
        $attempt = 0;
        while (true) {
            $attempt++;
            try {
                $trackingId = $this->carrier->bookShipment(
                    $delivery->orderId(),
                    $delivery->destinationCountry(),
                    [
                        'addressLine1' => $delivery->addressLine1(),
                        'addressLine2' => $delivery->addressLine2(),
                        'postalCode' => $delivery->postalCode(),
                    ],
                    $delivery->packageWeightGrams()
                );
                break;
            } catch (TransientCarrierException $e) {
                if ($attempt >= $maxAttempts) {
                    throw $e;
                }
                usleep((int) (50000 * (2 ** ($attempt - 1))));
            }
        }

        $this->deliveries->save($delivery);

        return new DeliveryCreated(
            $delivery->id(),
            $delivery->orderId(),
            $delivery->destinationCountry(),
            new \DateTimeImmutable(),
            $delivery->addressLine1(),
            $delivery->addressLine2(),
            $delivery->postalCode(),
            $delivery->packageWeightGrams(),
            $trackingId
        );
    }
}

