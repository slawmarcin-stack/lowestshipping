<?php

declare(strict_types=1);

namespace LowestShipping\Factory;

interface CartFactoryInterface
{
    public function createCartForProduct(int $productId): \Cart;
}