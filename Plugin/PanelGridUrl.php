<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Plugin;

use Magento\Backend\Block\Widget\Grid;

class PanelGridUrl
{
    public function afterGetGridUrl(Grid $subject, string $result): string
    {
        $request = $subject->getRequest();
        if ($request->getRouteName() !== 'loki_customer' && !$request->getParam('loki_customer_panel')) {
            return $result;
        }
        $tab = (string)$request->getParam('tab');
        if (!in_array($tab, ['orders', 'cart', 'newsletter', 'wishlist', 'reviews'], true)) {
            return $result;
        }
        return $subject->getUrl('loki_customer/panel/load', [
            'id' => (int)$request->getParam('id'),
            'tab' => $tab,
            'website_id' => $subject->getData('website_id'),
        ]);
    }
}
