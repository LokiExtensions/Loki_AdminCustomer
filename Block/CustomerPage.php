<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Block;

use Loki\AdminCustomer\Model\NativePanel;
use Loki\AdminCustomer\Model\TabPolicy;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Psr\Log\LoggerInterface;

class CustomerPage extends Template
{
    public function __construct(
        Context $context,
        private readonly TabPolicy $tabPolicy,
        private readonly NativePanel $nativePanel,
        private readonly LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getTabs(): array
    {
        return $this->tabPolicy->getTabs($this->getCustomerId());
    }

    public function getCustomerId(): int
    {
        return (int)$this->getRequest()->getParam('id');
    }

    public function getSelectedTab(): string
    {
        return (string)$this->getRequest()->getParam('tab', 'account');
    }

    public function getTabUrl(string $tab): string
    {
        return $this->getUrl('loki_customer/index/form', ['id' => $this->getCustomerId(), 'tab' => $tab]);
    }

    public function canLogin(): bool
    {
        return $this->getCustomerId() > 0
            && $this->tabPolicy->canLogin()
            && $this->_scopeConfig->isSetFlag('login_as_customer/general/enabled');
    }

    public function getPanelHtml(): string
    {
        $tab = $this->getSelectedTab();
        if (in_array($tab, ['account', 'addresses'], true)
            || !$this->tabPolicy->isAllowed($tab, $this->getCustomerId())
        ) {
            return '';
        }
        try {
            return $this->nativePanel->render($tab, $this->getCustomerId());
        } catch (\Exception $exception) {
            $this->logger->error('Unable to render customer section.', ['exception' => $exception, 'section' => $tab]);
            return '<div class="message message-error" role="alert">'
                .$this->escapeHtml(__('This customer section could not be loaded. Please try again.')).'</div>';
        }
    }
}
