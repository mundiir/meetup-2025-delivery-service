<?php

declare(strict_types=1);

namespace App\Tests\Application\UseCase\CreateDelivery;

use App\Application\Exception\DeliveryRejectedException;
use App\Application\Exception\TransientCarrierException;
use App\Application\Exception\UnsupportedDestinationCountryException;
use App\Application\Port\AddressValidator;
use App\Application\Port\CarrierGateway;
use App\Application\UseCase\CreateDelivery\CreateDeliveryCommand;
use App\Application\UseCase\CreateDelivery\CreateDeliveryHandler;
use App\Infrastructure\Persistence\InMemoryDeliveryRepository;
use PHPUnit\Framework\TestCase;

final class CreateDeliveryHandlerTest extends TestCase
{
    private InMemoryDeliveryRepository $deliveries;

    protected function setUp(): void
    {
        $this->deliveries = new InMemoryDeliveryRepository();
    }

    public function test_happy_path(): void
    {
        $validator = new class implements AddressValidator {
            public function validateAndNormalize(string $country, array $address): array
            {
                TestCase::assertSame('US', $country);
                return [
                    'addressLine1' => $address['addressLine1'],
                    'addressLine2' => $address['addressLine2'] ?? null,
                    'postalCode' => strtoupper($address['postalCode']),
                ];
            }
        };
        $carrier = new class implements CarrierGateway {
            public function bookShipment(string $orderId, string $destinationCountry, array $normalizedAddress, int $packageWeightGrams): string
            {
                TestCase::assertSame('order-1', $orderId);
                TestCase::assertSame('US', $destinationCountry);
                TestCase::assertSame(1500, $packageWeightGrams);
                TestCase::assertSame('10001', $normalizedAddress['postalCode']);
                return 'trk_fixed';
            }
        };

        $handler = new CreateDeliveryHandler($this->deliveries, $validator, $carrier);
        $event = $handler(new CreateDeliveryCommand(
            'order-1',
            'us',
            [
                'addressLine1' => '5th Ave',
                'postalCode' => '10001',
            ],
            1500
        ));

        self::assertSame('order-1', $event->orderId);
        self::assertSame('US', $event->destinationCountry);
        self::assertSame('5th Ave', $event->addressLine1);
        self::assertSame('10001', $event->postalCode);
        self::assertSame(1500, $event->packageWeightGrams);
        self::assertSame('trk_fixed', $event->trackingId);
    }

    public function test_unsupported_country(): void
    {
        $this->expectException(UnsupportedDestinationCountryException::class);
        $validator = new class implements AddressValidator {
            public function validateAndNormalize(string $country, array $address): array { return $address; }
        };
        $carrier = new class implements CarrierGateway {
            public function bookShipment(string $orderId, string $destinationCountry, array $normalizedAddress, int $packageWeightGrams): string { return 'trk'; }
        };
        $handler = new CreateDeliveryHandler($this->deliveries, $validator, $carrier);
        $handler(new CreateDeliveryCommand('order-1', 'FR', ['addressLine1' => 'Rue', 'postalCode' => '75001'], 500));
    }

    public function test_retry_on_transient_carrier_then_success(): void
    {
        $attempts = 0;
        $validator = new class implements AddressValidator {
            public function validateAndNormalize(string $country, array $address): array { return ['addressLine1' => 'A', 'addressLine2' => null, 'postalCode' => '12345']; }
        };
        $carrier = new class($attempts) implements CarrierGateway {
            private int $attempts;
            public function __construct(& $attempts) { $this->attempts = & $attempts; }
            public function bookShipment(string $orderId, string $destinationCountry, array $normalizedAddress, int $packageWeightGrams): string
            {
                $this->attempts++;
                if ($this->attempts < 3) {
                    throw new TransientCarrierException('Temporary');
                }
                return 'trk_after_retry';
            }
        };
        $handler = new CreateDeliveryHandler($this->deliveries, $validator, $carrier);
        $event = $handler(new CreateDeliveryCommand('order-2', 'UA', ['addressLine1' => 'Khreshchatyk', 'postalCode' => '01001'], 1000));
        self::assertSame('trk_after_retry', $event->trackingId);
    }

    public function test_invalid_address_rejected(): void
    {
        $this->expectException(DeliveryRejectedException::class);
        $validator = new class implements AddressValidator {
            public function validateAndNormalize(string $country, array $address): array
            {
                throw new DeliveryRejectedException('Bad address');
            }
        };
        $carrier = new class implements CarrierGateway {
            public function bookShipment(string $orderId, string $destinationCountry, array $normalizedAddress, int $packageWeightGrams): string { return 'trk'; }
        };
        $handler = new CreateDeliveryHandler($this->deliveries, $validator, $carrier);
        $handler(new CreateDeliveryCommand('order-3', 'DE', ['addressLine1' => 'Strasse', 'postalCode' => '10115'], 1000));
    }
}

