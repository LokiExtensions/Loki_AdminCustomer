<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Controller\RegistryConstants;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\Page;

class Form extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Customer::manage';

    public function __construct(
        Context $context,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly Registry $registry,
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $title = (string)__('New Customer');
        $customerId = (int)$this->getRequest()->getParam('id');
        if ($customerId > 0) {
            try {
                $customer = $this->customerRepository->getById($customerId);
                $title = trim($customer->getFirstname().' '.$customer->getLastname(), " \n\r\t\v\x00");
            } catch (NoSuchEntityException) {
                $this->messageManager->addErrorMessage(__('Something went wrong while editing the customer.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/index');
            }

            $this->registry->register(RegistryConstants::CURRENT_CUSTOMER_ID, $customerId);
        }

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create('page');
        if ($customerId < 1) {
            $resultPage->getLayout()->unsetElement('loki_customer.address.grid');
        }

        $resultPage->setActiveMenu('Loki_AdminCustomer::customers');
        $resultPage->getConfig()->getTitle()->prepend((string)__('Customers'));
        $resultPage->getConfig()->getTitle()->prepend($title);

        return $resultPage;
    }
}
