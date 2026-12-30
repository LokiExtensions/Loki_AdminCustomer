<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Plugin;

use Loki\AdminCustomer\Model\TabPolicy;
use Magento\Backend\Block\Widget\Grid;

class PanelGridUrl
{
    public function __construct(
        private readonly TabPolicy $tabPolicy
    ) {
    }

    public function afterGetGridUrl(Grid $subject, string $result): string
    {
        $request = $subject->getRequest();
        if ($request->getRouteName() !== 'loki_customer' && !$request->getParam('loki_customer_panel')) {
            return $result;
        }
        $tab = (string)$request->getParam('tab');
        if ($tab === 'view' || !$this->tabPolicy->isPanel($tab)) {
            return $result;
        }
        return $subject->getUrl('loki_customer/panel/load', [
            'id' => (int)$request->getParam('id'),
            'tab' => $tab,
            'website_id' => $subject->getData('website_id'),
        ]);
    }
}
