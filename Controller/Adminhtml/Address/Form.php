<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Controller\Adminhtml\Address;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Loki\AdminCustomer\Model\AddressOwnership;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\Page;

class Form extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Customer::manage';

    public function __construct(
        Context $context,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly AddressOwnership $addressOwnership,
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        try {
            $customer = $this->customerRepository->getById((int)$this->getRequest()->getParam('parent_id'));
            $this->addressOwnership->validate(
                (int)$customer->getId(),
                (int)$this->getRequest()->getParam('entity_id')
            );
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage(__('The customer or address no longer exists.'));
            return $this->resultRedirectFactory->create()->setPath('loki_customer/index/index');
        }

        $isNew = (int)$this->getRequest()->getParam('entity_id') < 1;

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create('page');
        $resultPage->setActiveMenu('Loki_AdminCustomer::customers');
        $customerName = trim($customer->getFirstname().' '.$customer->getLastname(), " \n\r\t\v\x00");
        $resultPage->getConfig()->getTitle()->prepend($customerName);
        $resultPage->getConfig()->getTitle()->prepend((string)($isNew ? __('Add New Address') : __('Edit Address')));

        return $resultPage;
    }
}
