import path from 'node:path';
import {entityId, magento, sql, sqlValue} from './admin';
import {CustomerScope} from './customer';
import {sqlRows} from './grid';

export type Activity = {productName: string, reviewId: number, incrementId: string};

export function seedActivity(customerId: string, marker: string, scope: CustomerScope): Activity {
    const output = magento('php', path.join(__dirname, 'seed-activity.php'), customerId, scope.storeId, marker);
    return JSON.parse(output.slice(output.lastIndexOf('{')));
}

export function cleanupActivity(activity: Activity | undefined): void {
    if (!activity) {
        return;
    }
    const incrementId = sqlValue(activity.incrementId);
    sql(`DELETE FROM sales_order_grid WHERE increment_id = ${incrementId}`);
    sql(`DELETE FROM sales_order WHERE increment_id = ${incrementId}`);
    sql(`DELETE FROM review WHERE review_id = ${Number(activity.reviewId)}`);
    const sku = sqlValue(activity.productName);
    sql(`DELETE FROM inventory_source_item WHERE sku = ${sku}`);
    sql(`DELETE FROM catalog_product_entity WHERE sku = ${sku}`);
}

export function countRows(table: 'quote_item' | 'wishlist_item', customerId: string): number {
    const join = table === 'quote_item'
        ? 'quote_item i INNER JOIN quote p ON p.entity_id = i.quote_id'
        : 'wishlist_item i INNER JOIN wishlist p ON p.wishlist_id = i.wishlist_id';
    const active = table === 'quote_item' ? ' AND p.is_active = 1' : '';
    return Number(sqlRows(`SELECT COUNT(*) FROM ${join} WHERE p.customer_id = ${entityId(customerId)}${active}`)[0][0]);
}

export function subscriberStatus(customerId: string): string {
    const row = sqlRows(`SELECT subscriber_id, subscriber_status FROM newsletter_subscriber WHERE customer_id = ${entityId(customerId)}`)[0];
    return row ? row[1] : '';
}

export function allowAssistance(customerId: string): void {
    sql(`INSERT IGNORE INTO login_as_customer_assistance_allowed (customer_id) VALUES (${entityId(customerId)})`);
}
