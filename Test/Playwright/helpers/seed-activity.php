<?php declare(strict_types=1);

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\Area;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\State;
use Magento\Framework\DataObject;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Review\Model\Review;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Wishlist\Model\Wishlist;

require getcwd().'/app/bootstrap.php';

[, $customerId, $storeId, $marker] = $argv;
$objectManager = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$objectManager->get(State::class)->setAreaCode(Area::AREA_ADMINHTML);

$collection = $objectManager->get(CollectionFactory::class)->create()
    ->addAttributeToFilter('type_id', 'simple')
    ->addAttributeToFilter('status', 1)
    ->addAttributeToFilter('required_options', 0)
    ->setPageSize(1);
$product = $objectManager->get(ProductRepositoryInterface::class)
    ->getById((int)$collection->getFirstItem()->getId(), false, (int)$storeId);

$carts = $objectManager->get(CartRepositoryInterface::class);
$createCart = static function () use ($objectManager, $carts, $product, $customerId, $storeId) {
    $cart = $carts->get($objectManager->get(CartManagementInterface::class)->createEmptyCartForCustomer((int)$customerId));
    $cart->setStoreId((int)$storeId);
    $cart->addProduct($product, new DataObject(['qty' => 1]));
    return $cart;
};

$address = [
    'firstname' => 'Fixture',
    'lastname' => 'Customer',
    'street' => 'Street 1',
    'city' => 'City',
    'country_id' => 'US',
    'region_id' => 33,
    'postcode' => '12345',
    'telephone' => '0123456789',
];
$order = $createCart();
$order->getBillingAddress()->addData($address);
$order->getShippingAddress()->addData($address)
    ->setCollectShippingRates(true)
    ->collectShippingRates()
    ->setShippingMethod('flatrate_flatrate');
$order->getPayment()->setMethod('checkmo');
$order->collectTotals();
$carts->save($order);
$orderId = $objectManager->get(CartManagementInterface::class)->placeOrder($order->getId());
$incrementId = $objectManager->get(OrderRepositoryInterface::class)->get($orderId)->getIncrementId();

$carts->save($createCart());

$wishlist = $objectManager->create(Wishlist::class)->loadByCustomerId((int)$customerId, true);
$wishlist->addNewItem($product, new DataObject(['qty' => 1]), true);
$wishlist->save();

$review = $objectManager->create(Review::class);
$review->setEntityId($review->getEntityIdByCode(Review::ENTITY_PRODUCT_CODE))
    ->setEntityPkValue($product->getId())
    ->setStatusId(Review::STATUS_APPROVED)
    ->setTitle($marker.'Review')
    ->setDetail('Detail')
    ->setNickname('Nick')
    ->setCustomerId((int)$customerId)
    ->setStoreId((int)$storeId)
    ->setStores([(int)$storeId])
    ->save();

echo json_encode([
    'productName' => $product->getName(),
    'reviewId' => (int)$review->getId(),
    'incrementId' => $incrementId,
]);
