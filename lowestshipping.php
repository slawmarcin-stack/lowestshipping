<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

// Optional composer autoload
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
} else {
    spl_autoload_register(static function ($class): void {
        $prefix = 'LowestShipping\\';
        $baseDir = __DIR__ . '/src/';

        if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require $file;
        }
    });
}

use LowestShipping\Factory\CartFactory;
use LowestShipping\Repository\CarrierRepository;
use LowestShipping\Service\ProductShippingProviderInterface;
use LowestShipping\Service\ProductShippingProvider;

class LowestShipping extends Module
{
    private ProductShippingProviderInterface $provider;

    public function __construct()
    {
        $this->name = 'lowestshipping';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Marcin Sławiński';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Lowest Shipping';
        $this->description = 'Displays lowest shipping cost on product page.';
        $this->ps_versions_compliancy = [
            'min' => '9.0.0',
            'max' => _PS_VERSION_,
        ];

        $this->provider = new ProductShippingProvider(
            new CartFactory(),
            new CarrierRepository()
        );
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook('displayProductAdditionalInfo');
    }

    public function hookDisplayProductAdditionalInfo(array $params): string
    {
        if (!isset($params['product']['id_product'])) {
            return '';
        }

        $productId = (int) $params['product']['id_product'];

        $result = $this->provider->getLowestShippingForProduct($productId);

        if ($result === null) {
            return '';
        }

        $this->context->smarty->assign([
            'lowest_shipping_price' => $this->formatPrice($result->price),
        ]);

        return $this->fetch('module:lowestshipping/views/templates/hook/shipping.tpl');
    }

    private function formatPrice(float $price): string
    {
        return $this->context->getCurrentLocale()
            ->formatPrice($price, $this->context->currency->iso_code);
    }
}
