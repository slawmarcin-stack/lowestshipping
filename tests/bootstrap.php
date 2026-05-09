<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    define('_PS_VERSION_', '9.0.0');
}

if (!class_exists('Module')) {
    class Module
    {
    }
}

if (!class_exists('Context')) {
    class Context
    {
        public static $instance;

        public static function getContext()
        {
            return self::$instance;
        }
    }
}

if (!class_exists('Cart')) {
    class Cart
    {
        public int $id = 0;
        public int $id_shop = 0;
        public int $id_shop_group = 0;
        public int $id_customer = 0;
        public int $id_guest = 0;
        public int $id_address_delivery = 0;
        public int $id_address_invoice = 0;
        public int $id_currency = 0;
        public int $id_lang = 0;
        public int $updatedProductId = 0;
        public int $updatedQuantity = 0;
        public bool $deleteCalled = false;

        public function add(): bool
        {
            if ($this->id === 0) {
                $this->id = 1;
            }

            return true;
        }

        public function updateQty(int $quantity, int $productId): bool
        {
            $this->updatedQuantity = $quantity;
            $this->updatedProductId = $productId;

            return true;
        }

        public function delete(): bool
        {
            $this->deleteCalled = true;

            return true;
        }

        public function getPackageShippingCost(int $carrierId, bool $withTax)
        {
            return false;
        }
    }
}

require dirname(__DIR__) . '/lowestshipping.php';
