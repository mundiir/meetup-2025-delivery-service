<?php

declare(strict_types=1);

namespace App\Interfaces\Http;

use App\Application\Exception\DeliveryRejectedException;
use App\Application\Exception\TransientCarrierException;
use App\Application\Exception\UnsupportedDestinationCountryException;
use App\Application\UseCase\CreateDelivery\CreateDeliveryCommand;
use App\Application\UseCase\CreateDelivery\CreateDeliveryHandler;

final class DeliveryController
{
    public function __construct(private readonly CreateDeliveryHandler $handler)
    {
    }

    public function create(): array
    {
        $body = (string)file_get_contents('php://input');
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return [400, ['error' => 'Invalid JSON body']];
        }

        $orderId = $data['orderId'] ?? null;
        $country = $data['destinationCountry'] ?? null;
        $address = $data['address'] ?? null;
        $weight = $data['packageWeightGrams'] ?? null;

        if (!is_string($orderId) || $orderId === '') {
            return [422, ['error' => 'orderId must be a non-empty string']];
        }
        if (!is_string($country) || $country === '') {
            return [422, ['error' => 'destinationCountry must be a non-empty string']];
        }
        if (!is_array($address)) {
            return [422, ['error' => 'address must be an object']];
        }
        if (!array_key_exists('addressLine1', $address) || !is_string($address['addressLine1'])) {
            return [422, ['error' => 'address.addressLine1 must be a string']];
        }
        if (!array_key_exists('postalCode', $address) || !is_string($address['postalCode'])) {
            return [422, ['error' => 'address.postalCode must be a string']];
        }
        if (array_key_exists('addressLine2', $address) && !is_null($address['addressLine2']) && !is_string($address['addressLine2'])) {
            return [422, ['error' => 'address.addressLine2 must be a string or null']];
        }
        if (!is_int($weight)) {
            return [422, ['error' => 'packageWeightGrams must be an integer']];
        }

        try {
            $event = ($this->handler)(new CreateDeliveryCommand($orderId, $country, $address, $weight));
        } catch (UnsupportedDestinationCountryException $e) {
            return [400, ['error' => $e->getMessage()]];
        } catch (DeliveryRejectedException $e) {
            return [403, ['error' => $e->getMessage()]];
        } catch (TransientCarrierException $e) {
            return [503, ['error' => 'Carrier temporarily unavailable']];
        } catch (\Throwable $e) {
            return [400, ['error' => $e->getMessage()]];
        }

        return [201, [
            'deliveryId' => (string)$event->deliveryId,
            'orderId' => $event->orderId,
            'destinationCountry' => $event->destinationCountry,
            'occurredAt' => $event->occurredAt->format(DATE_ATOM),
            'addressLine1' => $event->addressLine1,
            'addressLine2' => $event->addressLine2,
            'postalCode' => $event->postalCode,
            'packageWeightGrams' => $event->packageWeightGrams,
            'trackingId' => $event->trackingId,
        ]];
    }
}

