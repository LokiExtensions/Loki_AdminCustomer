<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Index;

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
        $this->uri = 'backend/loki_customer/index/form';
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['firstname' => 'Lokiform', 'email' => 'loki-form@example.com'], 'customer')]
    public function testFormRendersTheCustomerFormWithItsAddresses(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->dispatch($this->uri.'/id/'.$customer->getId());

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('LokiAdminUiFormComponent', $body);
        foreach (['view', 'account', 'addresses', 'orders', 'cart', 'newsletter', 'wishlist', 'reviews'] as $tab) {
            $this->assertStringContainsString('data-customer-tab="'.$tab.'"', $body);
        }
        $this->assertStringContainsString('data-name="customer__firstname"', $body);
        $this->assertStringContainsString('customer[firstname]', html_entity_decode($body));
        $this->assertStringContainsString('Lokiform', $body);
        $this->assertStringContainsString('Save and Continue Edit', $body);
        $this->assertStringContainsString('Delete Customer', $body);
        $this->assertStringContainsString('name="namespace" value="customer_address_listing"', $body);
        $this->assertStringContainsString('Add New Address', $body);
        $this->assertStringContainsString('loki_customer/address/form/parent_id/'.$customer->getId().'/', $body);
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testSectionFormsKeepTheSessionFormKey(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->dispatch($this->uri.'/id/'.$customer->getId().'/tab/newsletter');

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('data-customer-newsletter-form', $body);
        $this->assertStringNotContainsString('input.value = formKey', $body);
    }

    public function testNewCustomerFormHasNoAddresses(): void
    {
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('data-name="customer__email"', $body);
        $this->assertStringNotContainsString('customer_address_listing', $body);
        $this->assertStringNotContainsString('Delete Customer', $body);
        $this->assertStringNotContainsString('data-customer-tab="orders"', $body);
    }

    public function testMissingCustomerRedirectsWithoutRenderingPanels(): void
    {
        $this->dispatch($this->uri.'/id/999999999');
        $this->assertRedirect($this->stringContains('loki_customer/index/index'));
        $this->assertStringNotContainsString('data-customer-panel', (string)$this->getResponse()->getBody());
    }
}
