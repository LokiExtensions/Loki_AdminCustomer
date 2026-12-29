<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Model;

use Magento\Framework\View\LayoutFactory;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\App\RequestInterface;

class NativePanel
{
    public function __construct(
        private readonly LayoutFactory $layoutFactory,
        private readonly RequestInterface $request
    ) {
    }

    public function render(string $tab, int $customerId, bool $gridOnly = false): string
    {
        $layout = $this->layoutFactory->create(['cacheable' => false]);
        $suffix = $gridOnly && in_array($tab, ['cart', 'newsletter'], true) ? '_grid' : '';
        $layout->getUpdate()->load(['loki_customer_panel_'.$tab.$suffix]);
        $layout->generateXml();
        $layout->generateElements();
        $layout->addOutputElement('root');
        $this->prepareGrid($layout, $tab, $customerId);
        return $layout->getOutput();
    }

    private function prepareGrid(LayoutInterface $layout, string $tab, int $customerId): void
    {
        if ($tab === 'cart') {
            $cart = $layout->getBlock('loki_customer.cart');
            if ($cart) {
                $cart->setData('website_id', (int)$this->request->getParam('website_id'));
            }
        }
        if ($tab === 'reviews') {
            $layout->getBlock('loki_customer.reviews')?->setCustomerId($customerId)->setUseAjax(true);
        }
    }
}
