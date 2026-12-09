import {magento, sql} from './admin';
import {sqlRows} from './grid';

export function seedCustomers(marker: string, count: number): string[] {
    const ids: string[] = [];
    for (let i = 1; i <= count; i++) {
        sql(`INSERT INTO customer_entity (website_id, email, group_id, store_id, created_in, firstname, lastname, is_active, created_at, updated_at)
             VALUES (1, '${marker}${i}@example.com', 1, 1, 'Luma', '${marker}First${i}', 'Last${i}', 1, NOW(), NOW())`);
        ids.push(sqlRows(`SELECT entity_id FROM customer_entity WHERE email = '${marker}${i}@example.com'`)[0][0]);
    }
    reindexCustomerGrid();
    return ids;
}

export function seedAddress(customerId: string, marker: string): string {
    sql(`INSERT INTO customer_address_entity (parent_id, firstname, lastname, street, city, country_id, region, region_id, postcode, telephone, is_active, created_at, updated_at)
         VALUES (${customerId}, '${marker}First', 'Last', '${marker} Street 1', '${marker}City', 'US', 'Michigan', 33, '12345', '0123456789', 1, NOW(), NOW())`);
    return sqlRows(`SELECT entity_id FROM customer_address_entity WHERE parent_id = ${customerId} ORDER BY entity_id DESC LIMIT 1`)[0][0];
}

export function getCustomers(marker: string): Record<string, {firstname: string, group: string, taxvat: string}> {
    const customers: Record<string, {firstname: string, group: string, taxvat: string}> = {};
    for (const [id, firstname, group, taxvat] of sqlRows(`SELECT entity_id, firstname, group_id, IFNULL(taxvat, '') FROM customer_entity WHERE email LIKE '${marker}%' ORDER BY entity_id`)) {
        customers[id] = {firstname, group, taxvat};
    }
    return customers;
}

export function getAddresses(customerId: string): Record<string, string> {
    const addresses: Record<string, string> = {};
    for (const [id, city] of sqlRows(`SELECT entity_id, city FROM customer_address_entity WHERE parent_id = ${customerId} ORDER BY entity_id`)) {
        addresses[id] = city;
    }
    return addresses;
}

export function cleanupCustomers(marker: string): void {
    sql(`DELETE FROM customer_entity WHERE email LIKE '${marker}%'`);
    reindexCustomerGrid();
}

export function reindexCustomerGrid(): void {
    magento('bin/magento', 'indexer:reindex', 'customer_grid');
}
