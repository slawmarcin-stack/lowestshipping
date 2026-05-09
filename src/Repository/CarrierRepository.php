<?php

declare(strict_types=1);

namespace LowestShipping\Repository;

final class CarrierRepository implements CarrierRepositoryInterface
{
    public function getAvailableCarriers(\Cart $cart): array
    {
        return \Carrier::getCarriers(
            (int) $cart->id_lang,
            true,
            false,
            false,
            null,
            \Carrier::ALL_CARRIERS
        );
    }
}
