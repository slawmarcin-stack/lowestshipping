<?php

declare(strict_types=1);

namespace LowestShipping\Tests\Unit;

use LowestShipping\Cache\CacheInterface;
use LowestShipping\DTO\ShippingResult;
use LowestShipping\Factory\CartFactoryInterface;
use LowestShipping\Repository\CarrierRepositoryInterface;
use LowestShipping\Service\ProductShippingProvider;
use PHPUnit\Framework\TestCase;

final class ProductShippingProviderTest extends TestCase
{
    protected function setUp(): void
    {
        \Context::$instance = null;
    }

    public function testReturnsLowestShippingResultWhenCacheMiss(): void
    {
        $this->setContext();

        $cart = new TestCart([1 => 15.45, 2 => 10.25, 3 => false]);

        $cartFactory = $this->createMock(CartFactoryInterface::class);
        $cartFactory->expects(self::once())
            ->method('createCartForProduct')
            ->with(123)
            ->willReturn($cart);

        $repository = $this->createMock(CarrierRepositoryInterface::class);
        $repository->expects(self::once())
            ->method('getAvailableCarriers')
            ->with($cart)
            ->willReturn([
                ['id_carrier' => 1],
                ['id_carrier' => 2],
                ['id_carrier' => 3],
            ]);

        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturn(null);
        $cache->expects(self::once())
            ->method('set')
            ->with(self::callback(static fn (string $key): bool => str_starts_with($key, 'lowestshipping_')),
                '10.25',
                3600);

        $provider = new ProductShippingProvider($cartFactory, $repository, $cache);
        $result = $provider->getLowestShippingForProduct(123);

        $this->assertInstanceOf(ShippingResult::class, $result);
        $this->assertSame(10.25, $result->price);
        $this->assertTrue($cart->deleteCalled);
    }

    public function testReturnsNullAndCachesNoShippingWhenAllCarriersFail(): void
    {
        $this->setContext();

        $cart = new TestCart([1 => false]);

        $cartFactory = $this->createMock(CartFactoryInterface::class);
        $cartFactory->expects(self::once())
            ->method('createCartForProduct')
            ->with(321)
            ->willReturn($cart);

        $repository = $this->createMock(CarrierRepositoryInterface::class);
        $repository->expects(self::once())
            ->method('getAvailableCarriers')
            ->with($cart)
            ->willReturn([
                ['id_carrier' => 1],
            ]);

        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturn(null);
        $cache->expects(self::once())
            ->method('set')
            ->with(self::callback(static fn (string $key): bool => str_starts_with($key, 'lowestshipping_')),
                '__NO_SHIPPING__',
                3600);

        $provider = new ProductShippingProvider($cartFactory, $repository, $cache);
        $this->assertNull($provider->getLowestShippingForProduct(321));
        $this->assertTrue($cart->deleteCalled);
    }

    public function testUsesCachedShippingWithoutCreatingCart(): void
    {
        $this->setContext();

        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())
            ->method('get')
            ->willReturn('17.75');
        $cache->expects(self::never())
            ->method('set');

        $cartFactory = $this->createMock(CartFactoryInterface::class);
        $cartFactory->expects(self::never())
            ->method('createCartForProduct');

        $repository = $this->createMock(CarrierRepositoryInterface::class);
        $repository->expects(self::never())
            ->method('getAvailableCarriers');

        $provider = new ProductShippingProvider($cartFactory, $repository, $cache);
        $result = $provider->getLowestShippingForProduct(555);

        $this->assertInstanceOf(ShippingResult::class, $result);
        $this->assertSame(17.75, $result->price);
    }

    private function setContext(): void
    {
        \Context::$instance = (object) [
            'shop' => (object) ['id' => 1, 'id_shop_group' => 2],
            'currency' => (object) ['id' => 5],
            'language' => (object) ['id' => 6],
            'customer' => (object) ['id' => 10, 'id_guest' => 20],
            'cart' => (object) ['id_address_delivery' => 11, 'id_address_invoice' => 12],
        ];
    }
}

class TestCart extends \Cart
{
    public array $packagePrices = [];
    public bool $deleteCalled = false;

    public function __construct(array $packagePrices)
    {
        $this->packagePrices = $packagePrices;
        $this->id = 1;
    }

    public function getPackageShippingCost(int $carrierId, bool $withTax)
    {
        return $this->packagePrices[$carrierId] ?? false;
    }

    public function delete(): bool
    {
        $this->deleteCalled = true;

        return true;
    }
}
