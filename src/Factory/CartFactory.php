<?php

declare(strict_types=1);

namespace LowestShipping\Factory;

class CartFactory implements CartFactoryInterface
{
    public function createCartForProduct(int $productId): \Cart
    {
        $context = \Context::getContext();
        $customer = $context->customer;
        $cartContext = $context->cart;

        $cart = new \Cart();
        $cart->id_shop = (int) $context->shop->id;
        $cart->id_shop_group = (int) $context->shop->id_shop_group;
        $cart->id_customer = $customer ? (int) ($customer->id ?? 0) : 0;
        $cart->id_guest = $customer ? (int) ($customer->id_guest ?? 0) : 0;
        $cart->id_address_delivery = $cartContext ? (int) ($cartContext->id_address_delivery ?? 0) : 0;
        $cart->id_address_invoice = $cartContext ? (int) ($cartContext->id_address_invoice ?? 0) : 0;
        $cart->id_currency = (int) $context->currency->id;
        $cart->id_lang = (int) $context->language->id;
        $cart->add();

        $cart->updateQty(1, $productId);

        return $cart;
    }
}