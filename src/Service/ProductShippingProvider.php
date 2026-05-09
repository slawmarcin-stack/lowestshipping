<?php

declare(strict_types=1);

namespace LowestShipping\Service;

use LowestShipping\Cache\CacheInterface;
use LowestShipping\Cache\FileCache;
use LowestShipping\DTO\ShippingResult;
use LowestShipping\Factory\CartFactoryInterface;
use LowestShipping\Repository\CarrierRepositoryInterface;

final class ProductShippingProvider implements ProductShippingProviderInterface
{
    private const NO_SHIPPING_CACHE = '__NO_SHIPPING__';

    private readonly CacheInterface $cache;

    public function __construct(
        private readonly CartFactoryInterface $cartFactory,
        private readonly CarrierRepositoryInterface $carrierRepository,
        ?CacheInterface $cache = null,
    ) {
        $this->cache = $cache ?? new FileCache();
    }

    public function getLowestShippingForProduct(int $productId): ?ShippingResult
    {
        $cacheKey = $this->getCacheKey($productId);
        $cachedPrice = $this->cache->get($cacheKey);

        if ($cachedPrice !== null) {
            if ($cachedPrice === self::NO_SHIPPING_CACHE) {
                return null;
            }

            return new ShippingResult((float) $cachedPrice);
        }

        $cart = $this->cartFactory->createCartForProduct($productId);
        $lowestPrice = null;

        try {
            $carriers = $this->carrierRepository->getAvailableCarriers($cart);

            foreach ($carriers as $carrierData) {
                $carrierId = (int) $carrierData['id_carrier'];

                $price = $cart->getPackageShippingCost(
                    $carrierId,
                    true
                );

                if ($price === false) {
                    continue;
                }

                if ($lowestPrice === null || $price < $lowestPrice) {
                    $lowestPrice = (float) $price;
                }
            }
        } finally {
            if ($cart->id) {
                $cart->delete();
            }
        }

        if ($lowestPrice === null) {
            $this->cache->set($cacheKey, self::NO_SHIPPING_CACHE, 3600);
            return null;
        }

        $this->cache->set($cacheKey, (string) $lowestPrice, 3600);

        return new ShippingResult($lowestPrice);
    }

    private function getCacheKey(int $productId): string
    {
        $context = \Context::getContext();
        $customer = $context->customer;
        $cart = $context->cart;

        $data = [
            'product' => $productId,
            'shop' => (int) $context->shop->id,
            'currency' => (int) $context->currency->id,
            'language' => (int) $context->language->id,
            'shop' => (int) $context->shop->id,
            'shop_group' => (int) $context->shop->id_shop_group,
            'customer' => $customer ? (int) ($customer->id ?? 0) : 0,
            'guest' => $customer ? (int) ($customer->id_guest ?? 0) : 0,
            'delivery_address' => $cart ? (int) ($cart->id_address_delivery ?? 0) : 0,
            'invoice_address' => $cart ? (int) ($cart->id_address_invoice ?? 0) : 0,
        ];

        return 'lowestshipping_' . hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }
}
