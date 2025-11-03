<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Exception\TransientCarrierException;
use App\Application\Port\CarrierGateway;

/**
 * Stub implementation that simulates a remote carrier API.
 */
final class SimpleCarrierGateway implements CarrierGateway
{
    public function __construct(private readonly float $latencyMs = 20.0)
    {
    }

    public function bookShipment(string $orderId, string $destinationCountry, array $normalizedAddress, int $packageWeightGrams): string
    {
        if ($packageWeightGrams <= 0) {
            throw new \InvalidArgumentException('packageWeightGrams must be > 0');
        }
        // Simulate small latency
        usleep((int)($this->latencyMs * 1000));
        // Always succeed in this demo and return a pseudo tracking id
        return 'trk_' . bin2hex(random_bytes(6));
    }
}

