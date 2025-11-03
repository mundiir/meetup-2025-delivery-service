# meetup-2025-delivery-service

A tiny PHP microservice in Clean Architecture style with a single Use Case: Create Delivery.

- Domain: Entities, Value Objects, Repository interface, Domain Events
- Application: UseCase (Command + Handler), Ports (AddressValidator, CarrierGateway)
- Infrastructure: Adapters (PDO or InMemory repository, HTTP carrier stub), DI container
- Interfaces: HTTP controller (REST)
- public: Minimal front controller (POST /deliveries)

## Requirements
- PHP >= 8.1
- ext-pdo (pdo_sqlite recommended). If SQLite isn’t available, an in-memory repository is used.

## Install
- Optional (for Composer autoload):
  - `composer install`

## Run (HTTP server)
- Built-in server, static router optional:
  - `php -S 127.0.0.1:8081 -t public`
  - Or with router: `php -S 127.0.0.1:8081 -t public public/router.php`

## API
- POST /deliveries
  - Request JSON:
    {
      "orderId": "string",
      "destinationCountry": "US|DE|UA",
      "address": { "addressLine1": "string", "postalCode": "string", "addressLine2": "string|null" },
      "packageWeightGrams": 1000
    }
  - Success 201 JSON:
    {
      "deliveryId": "...",
      "orderId": "...",
      "destinationCountry": "US",
      "occurredAt": "...",
      "addressLine1": "...",
      "addressLine2": "...|null",
      "postalCode": "...",
      "packageWeightGrams": 1000,
      "trackingId": "trk_..."
    }
  - Error codes:
    - 400: unsupported destination / invalid input
    - 403: address/business rules rejection
    - 503: transient carrier outage

## Design Notes
- Supported destination countries: US, DE, UA (mirrors the Orders service approach to supported currencies).
- Address validation/normalization via AddressValidator (SimpleAddressValidator with basic postal code rules).
- Carrier booking via CarrierGateway (SimpleCarrierGateway stub that generates a tracking id).
- Transient carrier errors are retried (3 attempts, exponential backoff) in the handler.
- Persistence defaults to SQLite at `var/deliveries.sqlite`; if PDO is unavailable, it falls back to in-memory.

## Tests
- Run: `./vendor/bin/phpunit`
- Coverage: happy path, unsupported destination, transient carrier retry, and address rejection via validator.

