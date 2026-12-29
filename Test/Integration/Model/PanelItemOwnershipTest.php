<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Model;

use Loki\AdminCustomer\Model\PanelItemOwnership;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\CustomerCart;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\Wishlist\Test\Fixture\AddProductToWishlist;
use PHPUnit\Framework\TestCase;

class PanelItemOwnershipTest extends TestCase
{
    #[DbIsolation(true)]
    #[DataFixture(Customer::class, [], 'owner')]
    #[DataFixture(Customer::class, [], 'other')]
    #[DataFixture(Product::class, [], 'product')]
    #[DataFixture(CustomerCart::class, ['customer_id' => '$owner.id$'], 'cart')]
    #[DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'], 'item')]
    public function testCartItemIsRestrictedToItsCustomer(): void
    {
        $fixtures = DataFixtureStorageManager::getStorage();
        $guard = Bootstrap::getObjectManager()->get(PanelItemOwnership::class);
        $itemId = (int)$fixtures->get('item')->getId();
        $guard->validate('cart', $itemId, (int)$fixtures->get('owner')->getId());
        $this->expectException(NoSuchEntityException::class);
        $guard->validate('cart', $itemId, (int)$fixtures->get('other')->getId());
    }

    #[DbIsolation(true)]
    #[DataFixture(Customer::class, [], 'owner')]
    #[DataFixture(Customer::class, [], 'other')]
    #[DataFixture(Product::class, [], 'product')]
    #[DataFixture(
        AddProductToWishlist::class,
        ['customer_id' => '$owner.id$', 'product_ids' => ['$product.id$']],
        'wishlist'
    )]
    public function testWishlistItemIsRestrictedToItsCustomer(): void
    {
        $fixtures = DataFixtureStorageManager::getStorage();
        $guard = Bootstrap::getObjectManager()->get(PanelItemOwnership::class);
        $itemId = (int)$fixtures->get('wishlist')->getItemCollection()->getFirstItem()->getId();
        $guard->validate('wishlist', $itemId, (int)$fixtures->get('owner')->getId());
        $this->expectException(NoSuchEntityException::class);
        $guard->validate('wishlist', $itemId, (int)$fixtures->get('other')->getId());
    }

    public function testUnsupportedSectionCannotAuthorizeAnItem(): void
    {
        $this->expectException(NoSuchEntityException::class);
        Bootstrap::getObjectManager()->get(PanelItemOwnership::class)->validate('orders', 1, 1);
    }
}
