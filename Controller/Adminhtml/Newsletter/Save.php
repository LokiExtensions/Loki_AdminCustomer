<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Controller\Adminhtml\Newsletter;

use Loki\AdminCustomer\Model\CustomerContext;
use Loki\AdminCustomer\Model\TabPolicy;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\Config\Share;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Newsletter\Model\SubscriptionManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Newsletter::subscriber';

    public function __construct(
        Context $context,
        private readonly CustomerContext $customerContext,
        private readonly TabPolicy $tabPolicy,
        private readonly SubscriptionManagerInterface $subscriptionManager,
        private readonly StoreManagerInterface $storeManager,
        private readonly Share $share,
        private readonly AccountManagementInterface $accountManagement,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $customerId = (int)$this->getRequest()->getParam('id');
        if (!$this->tabPolicy->isAllowed('newsletter', $customerId)) {
            return $this->resultFactory->create('raw')->setHttpResponseCode(403);
        }
        try {
            $customer = $this->customerContext->initialize($customerId);
            if ($this->accountManagement->isReadonly($customerId)) {
                throw new LocalizedException(__('This customer is read-only.'));
            }
            $statuses = (array)$this->getRequest()->getPost('subscription_status', []);
            $stores = (array)$this->getRequest()->getPost('subscription_store', []);
            $changes = [];
            foreach ($statuses as $websiteId => $status) {
                if (!in_array($status, ['0', '1', 'true', 'false', 0, 1], true)) {
                    throw new LocalizedException(__('Invalid subscription status.'));
                }
                $store = $this->storeManager->getStore($stores[$websiteId] ?? $customer->getStoreId());
                if ((int)$store->getId() < 1 || (int)$store->getWebsiteId() !== (int)$websiteId
                    || (!$this->share->isGlobalScope() && (int)$customer->getWebsiteId() !== (int)$websiteId)
                ) {
                    throw new LocalizedException(__('Invalid subscription store.'));
                }
                $changes[] = [(int)$store->getId(), in_array($status, ['1', 'true', 1], true)];
            }
            foreach ($changes as [$storeId, $subscribed]) {
                if ($subscribed) {
                    $this->subscriptionManager->subscribeCustomer($customerId, $storeId);
                } else {
                    $this->subscriptionManager->unsubscribeCustomer($customerId, $storeId);
                }
            }
            $this->messageManager->addSuccessMessage(__('The newsletter subscription has been saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Unable to save customer subscription.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The newsletter subscription could not be saved.'));
        }
        return $this->resultRedirectFactory->create()->setPath('loki_customer/index/form', [
            'id' => $customerId,
            'tab' => 'newsletter',
        ]);
    }
}
