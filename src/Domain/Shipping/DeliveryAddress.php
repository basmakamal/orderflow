<?php

declare(strict_types=1);

namespace Orderflow\Domain\Shipping;

final class DeliveryAddress
{
    public function __construct(
        public readonly string $line1,
        public readonly string $city,
        public readonly string $country,
    ) {
        foreach (['line1' => $line1, 'city' => $city] as $field => $value) {
            if (trim($value) === '') {
                throw new \DomainException('Address ' . $field . ' cannot be empty');
            }
        }

        if (preg_match('/^[A-Z]{2}$/', $country) !== 1) {
            throw new \DomainException('Country must be a 2-letter ISO code, got "' . $country . '"');
        }
    }
}
