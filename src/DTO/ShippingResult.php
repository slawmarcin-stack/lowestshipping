<?php

declare(strict_types=1);

namespace LowestShipping\DTO;

final class ShippingResult
{
    public function __construct(
        public readonly float $price
    ) {
    }
}
