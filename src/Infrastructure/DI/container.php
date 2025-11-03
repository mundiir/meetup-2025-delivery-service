<?php

declare(strict_types=1);

use App\Application\Port\AddressValidator;
use App\Application\Port\CarrierGateway;
use App\Application\UseCase\CreateDelivery\CreateDeliveryHandler;
use App\Domain\Repository\DeliveryRepository;
use App\Infrastructure\Http\SimpleCarrierGateway;
use App\Infrastructure\Persistence\InMemoryDeliveryRepository;
use App\Infrastructure\Persistence\PdoDeliveryRepository;
use App\Infrastructure\Service\SimpleAddressValidator;

return new class {
    private array $services = [];

    public function get(string $id): mixed
    {
        return $this->services[$id] ??= $this->make($id);
    }

    private function make(string $id): mixed
    {
        return match ($id) {
            \PDO::class => $this->createPdo(),
            DeliveryRepository::class => $this->createDeliveryRepository(),
            AddressValidator::class => new SimpleAddressValidator(),
            CarrierGateway::class => new SimpleCarrierGateway(),
            CreateDeliveryHandler::class => new CreateDeliveryHandler(
                $this->get(DeliveryRepository::class),
                $this->get(AddressValidator::class),
                $this->get(CarrierGateway::class)
            ),
            default => throw new \RuntimeException("Unknown service: {$id}"),
        };
    }

    private function createDeliveryRepository(): DeliveryRepository
    {
        try {
            return new PdoDeliveryRepository($this->get(\PDO::class));
        } catch (\Throwable $e) {
            return new InMemoryDeliveryRepository();
        }
    }

    private function createPdo(): \PDO
    {
        $dbDir = __DIR__ . '/../../../var';
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0777, true);
        }
        $dsn = 'sqlite:' . $dbDir . '/deliveries.sqlite';
        $pdo = new \PDO($dsn);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 2000');
        return $pdo;
    }
};

