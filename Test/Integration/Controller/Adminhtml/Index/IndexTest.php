<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Index;

use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class IndexTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Customer::manage';
        $this->uri = 'backend/loki_customer/index/index';
    }

    public function testGridRendersTheCoreCustomerListing(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('name="namespace" value="customer_listing"', $body);
        $this->assertStringContainsString('Assign a Customer Group', $body);
        $this->assertStringContainsString('customer/index/massAssignGroup/group/', $body);
        $this->assertStringContainsString('customer/index/inlineEdit', $body);
        $this->assertStringContainsString('Add New Customer', $body);
        $this->assertStringContainsString('mui/export/gridToCsv', $body);
    }
}
