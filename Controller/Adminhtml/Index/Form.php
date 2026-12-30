<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\Page;
use Loki\AdminCustomer\Model\CustomerContext;
use Loki\AdminCustomer\Model\TabPolicy;

class Form extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Customer::manage';

    public function __construct(
        Context $context,
        private readonly CustomerContext $customerContext,
        private readonly TabPolicy $tabPolicy,
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $title = (string)__('New Customer');
        $customerId = (int)$this->getRequest()->getParam('id');
        if ($customerId > 0) {
            try {
                $customer = $this->customerContext->initialize($customerId);
                $title = trim($customer->getFirstname().' '.$customer->getLastname(), " \n\r\t\v\x00");
            } catch (NoSuchEntityException) {
                $this->messageManager->addErrorMessage(__('Something went wrong while editing the customer.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/index');
            }
        }

        $tab = (string)$this->getRequest()->getParam('tab', 'account');
        if (!$this->tabPolicy->isAllowed($tab, $customerId)) {
            return $this->resultFactory->create('raw')
                ->setHttpResponseCode(403)
                ->setContents((string)__('You are not authorized to access this customer section.'));
        }

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create('page');
        if ($customerId > 0 && $this->tabPolicy->canLogin()) {
            $resultPage->addHandle('loginascustomer_confirmation_popup');
        }
        $layout = $resultPage->getLayout();
        if ($customerId < 1 || $this->tabPolicy->isPanel($tab)) {
            $layout->unsetElement('loki_customer.address.grid');
        }
        if ($tab !== 'account') {
            $layout->unsetElement('loki_customer.form');
        }
        if (!$this->tabPolicy->isPanel($tab)) {
            $layout->unsetElement('loki_customer.panel');
        }

        $resultPage->setActiveMenu('Loki_AdminCustomer::customers');
        $resultPage->getConfig()->getTitle()->prepend((string)__('Customers'));
        $resultPage->getConfig()->getTitle()->prepend($title);
        if ($customerId > 0 && $tab !== 'account') {
            $resultPage->getConfig()->getTitle()->prepend((string)$this->tabPolicy->getTabs($customerId)[$tab]);
        }

        return $resultPage;
    }
}
