<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;

class PanelItemOwnership
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function validate(string $tab, int $itemId, int $customerId): void
    {
        $tables = [
            'cart' => ['quote_item', 'quote', 'quote_id', 'entity_id', 'item_id'],
            'wishlist' => ['wishlist_item', 'wishlist', 'wishlist_id', 'wishlist_id', 'wishlist_item_id'],
        ];
        if (!isset($tables[$tab]) || $itemId < 1 || $customerId < 1) {
            throw NoSuchEntityException::singleField('item_id', $itemId);
        }
        [$itemTable, $parentTable, $foreignKey, $parentKey, $itemKey] = $tables[$tab];
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['item' => $this->resource->getTableName($itemTable)], [$itemKey])
            ->join(
                ['parent' => $this->resource->getTableName($parentTable)],
                'item.'.$foreignKey.' = parent.'.$parentKey,
                []
            )
            ->where('item.'.$itemKey.' = ?', $itemId)
            ->where('parent.customer_id = ?', $customerId);
        if (!$connection->fetchOne($select)) {
            throw NoSuchEntityException::singleField('item_id', $itemId);
        }
    }
}
