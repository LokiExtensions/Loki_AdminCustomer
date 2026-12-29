import {entityId, magento, sql, sqlValue} from './admin';
import {sqlRows} from './grid';

export type CustomerScope = {websiteId: string, storeId: string, groupId: string};

export function resolveStoreScopes(): Array<{websiteId: string, storeId: string}> {
    return sqlRows(`SELECT s.store_id, s.website_id FROM store s
        INNER JOIN store_website w ON w.website_id = s.website_id
        WHERE s.store_id > 0 AND s.is_active = 1 AND w.website_id > 0
        ORDER BY w.is_default DESC, s.store_id`).map(([storeId, websiteId]) => ({websiteId, storeId}));
}

export function seedCustomers(marker: string, count: number, scope: CustomerScope): string[] {
    const ids: string[] = [];
    for (let i = 1; i <= count; i++) {
        sql(`INSERT INTO customer_entity (website_id, email, group_id, store_id, created_in, firstname, lastname, is_active, created_at, updated_at)
             VALUES (${entityId(scope.websiteId)}, ${sqlValue(`${marker}${i}@example.com`)},
             ${entityId(scope.groupId)}, ${entityId(scope.storeId)}, 'Playwright',
             ${sqlValue(`${marker}First${i}`)}, 'Last${i}', 1, NOW(), NOW())`);
        ids.push(sqlRows(`SELECT entity_id FROM customer_entity WHERE email = ${sqlValue(`${marker}${i}@example.com`)}
            AND website_id = ${entityId(scope.websiteId)}`)[0][0]);
    }
    reindexCustomerGrid();
    return ids;
}

export function seedAddress(customerId: string, marker: string): string {
    const region = sqlRows("SELECT region_id FROM directory_country_region WHERE country_id = 'US' AND code = 'MI'")[0];
    if (!region) {
        throw new Error('The US Michigan directory fixture is missing');
    }
    sql(`INSERT INTO customer_address_entity (parent_id, firstname, lastname, street, city, country_id, region, region_id, postcode, telephone, is_active, created_at, updated_at)
         VALUES (${entityId(customerId)}, ${sqlValue(`${marker}First`)}, 'Last', ${sqlValue(`${marker} Street 1`)},
         ${sqlValue(`${marker}City`)}, 'US', 'Michigan', ${entityId(region[0])}, '12345', '0123456789', 1, NOW(), NOW())`);
    return sqlRows(`SELECT entity_id FROM customer_address_entity WHERE parent_id = ${entityId(customerId)} ORDER BY entity_id DESC LIMIT 1`)[0][0];
}

export function getCustomers(marker: string): Record<string, {firstname: string, group: string, taxvat: string}> {
    const customers: Record<string, {firstname: string, group: string, taxvat: string}> = {};
    for (const [id, firstname, group, taxvat] of sqlRows(`SELECT entity_id, firstname, group_id, IFNULL(taxvat, '') FROM customer_entity WHERE ${markerCondition(marker)} ORDER BY entity_id`)) {
        customers[id] = {firstname, group, taxvat};
    }
    return customers;
}

export function getAddresses(customerId: string): Record<string, string> {
    const addresses: Record<string, string> = {};
    for (const [id, city] of sqlRows(`SELECT entity_id, city FROM customer_address_entity WHERE parent_id = ${entityId(customerId)} ORDER BY entity_id`)) {
        addresses[id] = city;
    }
    return addresses;
}

export function cleanupCustomers(marker: string): void {
    sql(`DELETE FROM customer_entity WHERE ${markerCondition(marker)}`);
    reindexCustomerGrid();
}

function markerCondition(marker: string): string {
    if (!/^lokiqa[a-z]+$/.test(marker)) {
        throw new Error('Refusing to clean up an invalid customer fixture marker');
    }
    return `LEFT(email, ${marker.length}) = ${sqlValue(marker)}`;
}

export function reindexCustomerGrid(): void {
    magento('bin/magento', 'indexer:reindex', 'customer_grid');
}
