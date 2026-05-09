<?php

declare(strict_types=1);

namespace LowestShipping\Tests\Unit;

use LowestShipping\DTO\ShippingResult;
use PHPUnit\Framework\TestCase;

final class ShippingResultTest extends TestCase
{
    public function testShippingResultContainsPrice(): void
    {
        $result = new ShippingResult(12.99);

        $this->assertSame(12.99, $result->price);
    }
}
