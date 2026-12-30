<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Model;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Module\Manager;

class TabPolicy
{
    private const PANEL_TABS = ['view', 'orders', 'cart', 'newsletter', 'wishlist', 'reviews'];

    public function __construct(
        private readonly Manager $modules,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    public function getTabs(int $customerId): array
    {
        if (!$this->authorization->isAllowed('Magento_Customer::manage')) {
            return [];
        }

        if ($customerId < 1) {
            return ['account' => __('Account Information')];
        }

        $tabs = [
            'view' => __('Customer View'),
            'account' => __('Account Information'),
            'addresses' => __('Addresses'),
        ];
        $optional = [
            'orders' => [__('Orders'), ['Magento_Sales'], ['Magento_Sales::actions_view']],
            'cart' => [
                __('Shopping Cart'),
                ['Magento_Sales', 'Magento_Quote', 'Magento_Catalog'],
                ['Magento_Cart::manage', 'Magento_Cart::cart']
            ],
            'newsletter' => [__('Newsletter'), ['Magento_Newsletter'], ['Magento_Newsletter::subscriber']],
            'wishlist' => [
                __('Wish List'),
                ['Magento_Wishlist', 'Magento_Catalog', 'Magento_Sales'],
                []
            ],
            'reviews' => [__('Product Reviews'), ['Magento_Review'], ['Magento_Review::reviews_all']],
        ];
        foreach ($optional as $code => [$label, $modules, $resources]) {
            if ($this->hasModules($modules) && $this->hasPermissions($resources)) {
                $tabs[$code] = $label;
            }
        }
        return $tabs;
    }

    public function isAllowed(string $tab, int $customerId): bool
    {
        return isset($this->getTabs($customerId)[$tab]);
    }

    public function isPanel(string $tab): bool
    {
        return in_array($tab, self::PANEL_TABS, true);
    }

    public function canLogin(): bool
    {
        return $this->hasModules([
            'Magento_LoginAsCustomer',
            'Magento_LoginAsCustomerApi',
            'Magento_LoginAsCustomerAdminUi'
        ]) && $this->hasPermissions(['Magento_Customer::manage', 'Magento_LoginAsCustomer::login']);
    }

    private function hasModules(array $modules): bool
    {
        foreach ($modules as $module) {
            if (!$this->modules->isEnabled($module)) {
                return false;
            }
        }
        return true;
    }

    private function hasPermissions(array $resources): bool
    {
        foreach ($resources as $resource) {
            if (!$this->authorization->isAllowed($resource)) {
                return false;
            }
        }
        return true;
    }
}
