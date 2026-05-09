<?php

declare(strict_types=1);

namespace LowestShipping\Repository;

interface CarrierRepositoryInterface
{
    public function getAvailableCarriers(\Cart $cart): array;
}
