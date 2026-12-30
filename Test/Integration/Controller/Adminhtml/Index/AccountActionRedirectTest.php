<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Index;

use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @magentoAppArea adminhtml
 */
class AccountActionRedirectTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Customer::reset_password';
        $this->uri = 'backend/customer/index/resetPassword';
    }

    public static function actions(): array
    {
        return [
            ['backend/customer/index/resetPassword'],
            ['backend/customer/customer/invalidateToken'],
            ['backend/customer/locks/unlock'],
        ];
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    #[DataProvider('actions')]
    public function testActionsFromTheLokiPageReturnToIt(string $action): void
    {
        $customerId = (int)DataFixtureStorageManager::getStorage()->get('customer')->getId();
        $this->dispatchFrom('loki_customer/index/form/id/'.$customerId.'/', $action, $customerId);

        $this->assertRedirect($this->stringContains('loki_customer/index/form/id/'.$customerId));
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testActionsFromTheCorePageStayOnIt(): void
    {
        $customerId = (int)DataFixtureStorageManager::getStorage()->get('customer')->getId();
        $this->dispatchFrom('customer/index/edit/id/'.$customerId.'/', $this->uri, $customerId);

        $this->assertRedirect($this->stringContains('customer/index/edit'));
        $this->assertRedirect($this->logicalNot($this->stringContains('loki_customer')));
    }

    private function dispatchFrom(string $referer, string $action, int $customerId): void
    {
        $this->getRequest()->getServer()->set('HTTP_REFERER', 'http://localhost/index.php/backend/'.$referer);
        $this->getRequest()->setParam('customer_id', $customerId);
        $this->dispatch($action);
    }
}
