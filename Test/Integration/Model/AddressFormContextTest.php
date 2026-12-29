<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Model;

use Loki\AdminComponents\UiComponent\FormDefinitionProvider;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 */
class AddressFormContextTest extends TestCase
{
    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['addresses' => [['city' => 'Privatecity']]], 'owner')]
    #[DataFixture(CustomerFixture::class, [], 'other')]
    public function testDirectMetadataLoadingRejectsAnAddressFromAnotherCustomer(): void
    {
        $owner = DataFixtureStorageManager::getStorage()->get('owner');
        $other = DataFixtureStorageManager::getStorage()->get('other');
        Bootstrap::getObjectManager()->get(RequestInterface::class)
            ->setParam('parent_id', $other->getId())
            ->setParam('entity_id', current($owner->getAddresses())->getId());
        $this->expectException(NoSuchEntityException::class);
        Bootstrap::getObjectManager()->get(FormDefinitionProvider::class)->get('customer_address_form', 'customer/address');
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['addresses' => [['city' => 'Privatecity']]], 'owner')]
    #[DataFixture(CustomerFixture::class, [], 'other')]
    public function testDataLoadingRejectsAnAddressFromAnotherCustomer(): void
    {
        $owner = DataFixtureStorageManager::getStorage()->get('owner');
        $other = DataFixtureStorageManager::getStorage()->get('other');
        Bootstrap::getObjectManager()->get(RequestInterface::class)->setParam('parent_id', $other->getId());
        $this->expectException(NoSuchEntityException::class);
        Bootstrap::getObjectManager()->get(FormDefinitionProvider::class)->getData(
            'customer_address_form',
            (int)current($owner->getAddresses())->getId(),
            'customer/address'
        );
    }
}
