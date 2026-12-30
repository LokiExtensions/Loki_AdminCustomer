<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Integration\Controller\Adminhtml\Panel;

use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;
use Magento\Framework\Acl\Builder;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\DataObject;
use Magento\Framework\Data\Form\FormKey;
use Magento\Review\Model\ResourceModel\Review as ReviewResource;
use Magento\Review\Model\Review;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Wishlist\Model\Item;
use Magento\Wishlist\Model\ResourceModel\Wishlist as WishlistResource;
use Magento\Wishlist\Model\Wishlist;

/**
 * @magentoAppArea adminhtml
 */
class LoadTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Customer::manage';
        $this->uri = 'backend/loki_customer/panel/load';
    }

    #[DataProvider('panels')]
    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, ['addresses' => [['city' => 'Panelcity', 'default_billing' => true]]], 'customer')]
    public function testDirectPanelRequestInitializesItsOwnCustomerContext(string $tab, string $expected): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->dispatch($this->uri.'/id/'.$customer->getId().'/tab/'.$tab);
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString($expected, (string)$this->getResponse()->getBody());
    }

    public static function panels(): array
    {
        return [
            ['view', 'Panelcity'],
            ['orders', 'customer_orders_grid'],
            ['cart', 'customer_cart_grid'],
            ['newsletter', 'newsletter'],
            ['wishlist', 'wishlistGrid'],
            ['reviews', 'reviewGrid'],
        ];
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testAclHasAccess(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->dispatch($this->uri.'/id/'.$customer->getId().'/tab/view');
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
    }

    #[DataProvider('restrictedPanels')]
    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testSectionPermissionIsEnforcedOnDirectRequests(string $tab, string $resource): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->_objectManager->get(Builder::class)->getAcl()
            ->deny($this->_auth->getUser()->getRoles(), $resource);
        $this->dispatch($this->uri.'/id/'.$customer->getId().'/tab/'.$tab);
        self::assertSame(403, $this->getResponse()->getHttpResponseCode());
    }

    public static function restrictedPanels(): array
    {
        return [
            ['orders', 'Magento_Sales::actions_view'],
            ['cart', 'Magento_Cart::cart'],
            ['newsletter', 'Magento_Newsletter::subscriber'],
            ['reviews', 'Magento_Review::reviews_all'],
        ];
    }

    public function testMissingCustomerDoesNotRenderASection(): void
    {
        $this->dispatch($this->uri.'/id/999999999/tab/view');
        self::assertSame(404, $this->getResponse()->getHttpResponseCode());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testUnknownSectionIsRejected(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->dispatch($this->uri.'/id/'.$customer->getId().'/tab/arbitrary');
        self::assertSame(403, $this->getResponse()->getHttpResponseCode());
    }

    #[DbIsolation(true)]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testGetCannotDeleteAWishlistItem(): void
    {
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->dispatch($this->uri.'/id/'.$customer->getId().'/tab/wishlist/delete/123');
        self::assertSame(400, $this->getResponse()->getHttpResponseCode());
    }

    #[DbIsolation(true)]
    #[DataFixture(ProductFixture::class, [], 'product')]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    #[DataFixture(CustomerFixture::class, [], 'other')]
    public function testReviewsOfOtherCustomersAreNotListed(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $productId = (int)$storage->get('product')->getId();
        $this->createReview($productId, (int)$storage->get('customer')->getId(), 'Ownreviewtitle');
        $this->createReview($productId, (int)$storage->get('other')->getId(), 'Foreignreviewtitle');
        $this->dispatch($this->uri.'/id/'.$storage->get('customer')->getId().'/tab/reviews');
        $body = (string)$this->getResponse()->getBody();
        self::assertStringContainsString('Ownreviewtitle', $body);
        self::assertStringNotContainsString('Foreignreviewtitle', $body);
    }

    #[DbIsolation(true)]
    #[DataFixture(ProductFixture::class, [], 'product')]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    public function testPostRemovesAnOwnedWishlistItem(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $customerId = (int)$storage->get('customer')->getId();
        $itemId = $this->createWishlistItem($customerId, (int)$storage->get('product')->getId());
        $this->postDelete($customerId, $itemId);
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertNull($this->_objectManager->create(Item::class)->load($itemId)->getId());
    }

    #[DbIsolation(true)]
    #[DataFixture(ProductFixture::class, [], 'product')]
    #[DataFixture(CustomerFixture::class, [], 'customer')]
    #[DataFixture(CustomerFixture::class, [], 'other')]
    public function testPostCannotRemoveTheWishlistItemOfAnotherCustomer(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $itemId = $this->createWishlistItem(
            (int)$storage->get('other')->getId(),
            (int)$storage->get('product')->getId()
        );
        $this->postDelete((int)$storage->get('customer')->getId(), $itemId);
        self::assertSame(404, $this->getResponse()->getHttpResponseCode());
        self::assertNotNull($this->_objectManager->create(Item::class)->load($itemId)->getId());
    }

    private function postDelete(int $customerId, int $itemId): void
    {
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setQueryValue('delete', (string)$itemId);
        $this->getRequest()->setPostValue('form_key', $this->_objectManager->get(FormKey::class)->getFormKey());
        $this->dispatch($this->uri.'/id/'.$customerId.'/tab/wishlist');
    }

    private function createWishlistItem(int $customerId, int $productId): int
    {
        $product = $this->_objectManager->get(ProductRepositoryInterface::class)->getById($productId);
        $wishlist = $this->_objectManager->create(Wishlist::class)->loadByCustomerId($customerId, true);
        $item = $wishlist->addNewItem($product, new DataObject(['qty' => 1]), true);
        $this->_objectManager->get(WishlistResource::class)->save($wishlist);

        return (int)$item->getId();
    }

    private function createReview(int $productId, int $customerId, string $title): void
    {
        $review = $this->_objectManager->create(Review::class);
        $storeId = (int)$this->_objectManager->get(StoreManagerInterface::class)->getDefaultStoreView()->getId();
        $review->setEntityId($review->getEntityIdByCode(Review::ENTITY_PRODUCT_CODE))
            ->setEntityPkValue($productId)
            ->setStatusId(Review::STATUS_APPROVED)
            ->setTitle($title)
            ->setDetail('Detail')
            ->setNickname('Nick')
            ->setCustomerId($customerId)
            ->setStoreId($storeId)
            ->setStores([$storeId])
            ;
        $this->_objectManager->get(ReviewResource::class)->save($review);
    }
}
