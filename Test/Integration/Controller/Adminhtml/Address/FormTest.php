<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Address;

use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class FormTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Customer::manage';
        $this->uri = 'backend/loki_customer/address/form';
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['addresses' => [['city' => 'Lokicity']]], 'customer')]
    public function testAddressFormRendersTheCoreAddressForm(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $addressId = (int)current($customer->getAddresses())->getId();
        $this->dispatch('backend/loki_customer/address/form/parent_id/'.$customer->getId().'/entity_id/'.$addressId);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = html_entity_decode((string)$this->getResponse()->getBody());
        $this->assertStringContainsString('Lokicity', $body);
        $this->assertStringContainsString('data-name="street__0"', $body);
        $this->assertStringContainsString('LokiAdminDependentSelectComponent', $body);
        $this->assertStringContainsString('"uiAjaxSave":true', $body);
        $this->assertStringContainsString('"parent_id":"'.$customer->getId().'"', $body);
        $this->assertStringContainsString('/customer/address/delete/parent_id/'.$customer->getId().'/id/'.$addressId.'/', $body);
        $this->assertStringContainsString('/loki_customer/index/form/id/'.$customer->getId().'/', str_replace('\\/', '/', $body));
    }

    public function testMissingCustomerRedirectsToTheGrid(): void
    {
        $this->dispatch('backend/loki_customer/address/form/parent_id/999999');

        $this->assertRedirect($this->stringContains('loki_customer/index/index'));
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['addresses' => [['city' => 'Privatecity']]], 'owner')]
    #[DataFixture(CustomerFixture::class, [], 'other')]
    public function testAddressMustBelongToTheRequestedParent(): void
    {
        $owner = DataFixtureStorageManager::getStorage()->get('owner');
        $other = DataFixtureStorageManager::getStorage()->get('other');
        $addressId = (int)current($owner->getAddresses())->getId();
        $this->dispatch('backend/loki_customer/address/form/parent_id/'.$other->getId().'/entity_id/'.$addressId);

        $this->assertRedirect($this->stringContains('loki_customer/index/index'));
        $this->assertStringNotContainsString('Privatecity', (string)$this->getResponse()->getBody());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testMissingAddressRedirectsWithoutRenderingForm(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->dispatch('backend/loki_customer/address/form/parent_id/'.$customer->getId().'/entity_id/999999999');
        $this->assertRedirect($this->stringContains('loki_customer/index/index'));
        $this->assertStringNotContainsString('LokiAdminUiFormComponent', (string)$this->getResponse()->getBody());
    }
}
