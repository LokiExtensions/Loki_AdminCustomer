<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Component;

use Laminas\Http\Header\GenericHeader;
use Laminas\Http\Headers;
use Loki\Components\Util\Security\AjaxSignature;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Acl\Builder;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
class AjaxTest extends AbstractBackendController
{
    protected $uri = 'backend/loki_components/index/html';
    protected $resource = 'Loki_Components::index';
    protected $httpMethod = 'POST';

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['email' => 'loki-ajax@example.com'], 'customer')]
    public function testPermittedRoleReceivesCustomerRows(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->_objectManager->get(IndexerRegistry::class)->get('customer_grid')->reindexList([$customer->getId()]);
        $this->prepareRequest('loki_customer.grid', 'loki_customer_index_index', 'index', []);
        $this->dispatch($this->uri);

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('loki-ajax@example.com', html_entity_decode((string)$this->getResponse()->getBody()));
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['email' => 'loki-ajax@example.com'], 'customer')]
    public function testRoleWithoutCustomerPermissionIsDenied(): void
    {
        $this->_objectManager->get(Builder::class)->getAcl()
            ->deny($this->_auth->getUser()->getRoles(), 'Magento_Customer::manage');
        $this->prepareRequest('loki_customer.grid', 'loki_customer_index_index', 'index', []);
        $this->dispatch($this->uri);

        self::assertSame(403, $this->getResponse()->getHttpResponseCode());
        self::assertStringNotContainsString('loki-ajax@example.com', (string)$this->getResponse()->getBody());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['email' => 'loki-ajax@example.com'], 'customer')]
    public function testMissingSessionReceivesNoCustomerData(): void
    {
        $this->prepareRequest('loki_customer.grid', 'loki_customer_index_index', 'index', []);
        $this->_auth->logout();
        $this->dispatch($this->uri);

        self::assertStringNotContainsString('loki-ajax@example.com', (string)$this->getResponse()->getBody());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['addresses' => [['city' => 'Privatecity']]], 'owner')]
    #[DataFixture(CustomerFixture::class, [], 'other')]
    public function testAddressOfAnotherCustomerIsNotRendered(): void
    {
        $owner = DataFixtureStorageManager::getStorage()->get('owner');
        $other = DataFixtureStorageManager::getStorage()->get('other');
        $this->prepareRequest('loki_customer.address.form', 'loki_customer_address_form', 'address', [
            'parent_id' => (string)$other->getId(),
            'entity_id' => (string)current($owner->getAddresses())->getId(),
        ]);

        try {
            $this->dispatch($this->uri);
        } catch (\Magento\Framework\Exception\NoSuchEntityException) {
            $this->addToAssertionCount(1);
        }

        self::assertStringNotContainsString('Privatecity', (string)$this->getResponse()->getBody());
    }

    private function prepareRequest(string $blockName, string $handle, string $controller, array $params): void
    {
        $payload = [
            'targets' => [$blockName],
            'handles' => [$handle],
            'pageHandles' => [],
            'updates' => [['blockName' => $blockName, 'update' => null]],
            'request' => [
                'route_name' => 'loki_customer',
                'module_name' => 'loki_customer',
                'controller_module' => 'Loki_AdminCustomer',
                'controller_name' => $controller,
                'action_name' => $controller === 'index' && $handle === 'loki_customer_index_index' ? 'index' : 'form',
                'params' => $params,
            ],
        ];
        $payload['signature'] = $this->_objectManager->get(AjaxSignature::class)->sign([
            'handles' => $payload['handles'],
            'pageHandles' => $payload['pageHandles'],
            'request' => $payload['request'],
        ]);

        $headers = new Headers();
        $headers->addHeader(GenericHeader::fromString('X-Alpine-Request: 1'));

        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setHeaders($headers);
        $request->setMethod($this->httpMethod);
        $request->setContent((string)json_encode($payload));
    }
}
