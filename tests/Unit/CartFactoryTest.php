<?php

declare(strict_types=1);

namespace LowestShipping\Tests\Unit;

use LowestShipping\Factory\CartFactory;
use PHPUnit\Framework\TestCase;

final class CartFactoryTest extends TestCase
{
    protected function setUp(): void
    {
        \Context::$instance = null;
    }

    public function testCreateCartForProductUsesContextValues(): void
    {
        \Context::$instance = (object) [
            'shop' => (object) ['id' => 1, 'id_shop_group' => 2],
            'customer' => (object) ['id' => 10, 'id_guest' => 20],
            'cart' => (object) ['id_address_delivery' => 11, 'id_address_invoice' => 12],
            'currency' => (object) ['id' => 5],
            'language' => (object) ['id' => 6],
        ];

        $factory = new CartFactory();
        $cart = $factory->createCartForProduct(123);

        $this->assertSame(1, $cart->id_shop);
        $this->assertSame(2, $cart->id_shop_group);
        $this->assertSame(10, $cart->id_customer);
        $this->assertSame(20, $cart->id_guest);
        $this->assertSame(11, $cart->id_address_delivery);
        $this->assertSame(12, $cart->id_address_invoice);
        $this->assertSame(5, $cart->id_currency);
        $this->assertSame(6, $cart->id_lang);
        $this->assertSame(123, $cart->updatedProductId);
        $this->assertSame(1, $cart->updatedQuantity);
    }
}
