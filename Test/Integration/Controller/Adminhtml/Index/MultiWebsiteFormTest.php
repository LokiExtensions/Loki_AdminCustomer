<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Index;

use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Attribute as AttributeResource;
use Magento\Customer\Setup\CustomerSetupFactory;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Data\Form\FormKey;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Store\Test\Fixture\Group as StoreGroupFixture;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class MultiWebsiteFormTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Customer::manage';
        $this->uri = 'backend/loki_customer/index/form';
    }

    #[DataFixture(WebsiteFixture::class, as: 'website')]
    #[DataFixture(StoreGroupFixture::class, ['website_id' => '$website.id$'], 'group')]
    #[DataFixture(StoreFixture::class, ['store_group_id' => '$group.id$'], 'store')]
    #[DataFixture(
        CustomerFixture::class,
        ['website_id' => '$website.id$', 'store_id' => '$store.id$'],
        'customer'
    )]
    public function testNewsletterSubscriptionIsSavedForTheWebsiteOfTheCustomer(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $customer = $storage->get('customer');
        $websiteId = (int)$storage->get('website')->getId();
        $storeId = (int)$storage->get('store')->getId();
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
            'id' => $customer->getId(),
            'subscription_status' => [$websiteId => '1'],
            'subscription_store' => [$websiteId => $storeId],
        ]);
        $this->dispatch('backend/loki_customer/newsletter/save');

        $subscriber = $this->_objectManager->create(SubscriberFactory::class)->create()
            ->loadByCustomer((int)$customer->getId(), $websiteId);
        self::assertTrue($subscriber->isSubscribed());
        self::assertSame($storeId, (int)$subscriber->getStoreId());
    }

    public function testGridActionFormsKeepTheSessionFormKey(): void
    {
        $this->dispatch('backend/loki_customer/index/index');

        $body = (string)$this->getResponse()->getBody();
        self::assertStringContainsString('massActionForm', $body);
        self::assertStringNotContainsString('input.value = formKey', $body);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testCustomAttributesAreRenderedInTheCustomerForm(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $setup = $this->_objectManager->get(CustomerSetupFactory::class)->create();
        $setup->addAttribute(Customer::ENTITY, 'loki_loyalty_code', [
            'label' => 'Loki Loyalty Code',
            'input' => 'text',
            'type' => 'varchar',
            'required' => false,
            'system' => false,
            'user_defined' => true,
        ]);
        $attribute = $setup->getEavConfig()->getAttribute(Customer::ENTITY, 'loki_loyalty_code');
        $attribute->setData('used_in_forms', ['adminhtml_customer']);
        $this->_objectManager->get(AttributeResource::class)->save($attribute);

        try {
            $this->dispatch('backend/loki_customer/index/form/id/'.$customer->getId());
            self::assertStringContainsString(
                'data-name="customer__loki_loyalty_code"',
                (string)$this->getResponse()->getBody()
            );
        } finally {
            $setup->removeAttribute(Customer::ENTITY, 'loki_loyalty_code');
            $setup->getEavConfig()->clear();
        }
    }
}
