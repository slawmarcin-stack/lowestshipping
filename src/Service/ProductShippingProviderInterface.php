<?php

declare(strict_types=1);

namespace LowestShipping\Service;

use LowestShipping\DTO\ShippingResult;

interface ProductShippingProviderInterface
{
    public function getLowestShippingForProduct(int $productId): ?ShippingResult;
}