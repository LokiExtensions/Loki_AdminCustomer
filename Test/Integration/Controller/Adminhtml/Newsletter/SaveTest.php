<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Newsletter;

use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Acl\Builder;
use Magento\Framework\Data\Form\FormKey;
use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class SaveTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Newsletter::subscriber';
        $this->uri = 'backend/loki_customer/newsletter/save';
        $this->httpMethod = 'POST';
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testAclHasAccess(): void
    {
        $this->postSubscription('1');
        $this->assertRedirect($this->stringContains('loki_customer/index/form'));
        self::assertTrue($this->subscriber()->isSubscribed());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testUnsubscribeUsesTheCustomerWebsite(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->_objectManager->create(SubscriberFactory::class)->create()
            ->setCustomerId($customer->getId())
            ->setStoreId($customer->getStoreId())
            ->setSubscriberEmail($customer->getEmail())
            ->setSubscriberStatus(Subscriber::STATUS_SUBSCRIBED)
            ->save();
        $this->postSubscription('0');
        self::assertFalse($this->subscriber()->isSubscribed());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testInvalidFormKeyDoesNotSubscribe(): void
    {
        $this->postSubscription('1', 'invalid');
        self::assertFalse($this->subscriber()->isSubscribed());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testInvalidStoreDoesNotSubscribe(): void
    {
        $this->postSubscription('1', null, 0);
        self::assertFalse($this->subscriber()->isSubscribed());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testCustomerPermissionIsRequiredInAdditionToNewsletterPermission(): void
    {
        $this->_objectManager->get(Builder::class)->getAcl()
            ->deny($this->_auth->getUser()->getRoles(), 'Magento_Customer::manage');
        $this->postSubscription('1');
        self::assertSame(403, $this->getResponse()->getHttpResponseCode());
        self::assertFalse($this->subscriber()->isSubscribed());
    }

    private function postSubscription(string $status, ?string $formKey = null, ?int $storeId = null): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->getRequest()->setMethod('POST')->setPostValue([
            'id' => $customer->getId(),
            'form_key' => $formKey ?? $this->_objectManager->get(FormKey::class)->getFormKey(),
            'subscription_status' => [$customer->getWebsiteId() => $status],
            'subscription_store' => [$customer->getWebsiteId() => $storeId ?? $customer->getStoreId()],
        ]);
        $this->dispatch($this->uri);
    }

    private function subscriber(): Subscriber
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        return $this->_objectManager->get(SubscriberFactory::class)->create()
            ->loadByCustomer((int)$customer->getId(), (int)$customer->getWebsiteId());
    }
}
