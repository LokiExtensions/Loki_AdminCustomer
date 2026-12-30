import {test as base, expect} from '@playwright/test';
import {randomBytes} from 'node:crypto';
import {AdminCredentials, entityId, magento, sql, sqlValue} from './admin';
import {cleanupCustomers, CustomerScope, resolveStoreScopes} from './customer';
import {createMarker, resetBookmarks, sqlRows} from './grid';

export type IsolatedAdmin = AdminCredentials & {id: string, roleId: string};
export type CustomerFixture = {
    marker: string;
    admin: IsolatedAdmin;
    scope: CustomerScope;
    targetGroupId: string;
    targetGroupName: string;
    createAdmin: (resources?: string[], denied?: string[]) => IsolatedAdmin;
};

export const test = base.extend<{fixture: CustomerFixture}>({
    fixture: async ({}, use) => {
        const disposableRoot = (process.env.MAGENTO_ROOT || '/tmp/magento') === '/tmp/magento';
        if (!disposableRoot && process.env.LOKI_ADMIN_CUSTOMER_ALLOW_FIXTURES !== '1' && process.env.GITHUB_ACTIONS !== 'true') {
            throw new Error('These tests create and remove admin users and customers: run them in /tmp/magento (Hersir, CI), or set LOKI_ADMIN_CUSTOMER_ALLOW_FIXTURES=1 for an isolated development shop');
        }
        const marker = createMarker();
        const admins: IsolatedAdmin[] = [];
        const groupIds: string[] = [];
        try {
            const store = resolveStoreScopes()[0];
            expect(store, 'An active frontend store is required').toBeTruthy();
            const taxClass = sqlRows("SELECT class_id FROM tax_class WHERE class_type = 'CUSTOMER' ORDER BY class_id LIMIT 1")[0];
            expect(taxClass, 'A customer tax class is required').toBeTruthy();
            for (const suffix of ['Base', 'Target']) {
                const name = `${marker}${suffix}`;
                sql(`INSERT INTO customer_group (customer_group_code, tax_class_id) VALUES (${sqlValue(name)}, ${entityId(taxClass[0])})`);
                groupIds.push(sqlRows(`SELECT customer_group_id FROM customer_group WHERE customer_group_code = ${sqlValue(name)}`)[0][0]);
            }
            magento('bin/magento', 'cache:flush');
            const createAdmin = (resources = ['Magento_Backend::all'], denied: string[] = []): IsolatedAdmin => {
                const username = `${marker}${String.fromCharCode(97 + admins.length)}`;
                const password = `Qa!${randomBytes(18).toString('hex')}7`;
                magento('bin/magento', 'admin:user:create', `--admin-user=${username}`,
                    `--admin-password=${password}`, `--admin-email=${username}@example.com`,
                    '--admin-firstname=Browser', '--admin-lastname=Fixture');
                const id = sqlRows(`SELECT user_id FROM admin_user WHERE username = ${sqlValue(username)}`)[0][0];
                const admin = {id, username, password, roleId: ''};
                admins.push(admin);
                if (resources.includes('Magento_Backend::all')) {
                    return admin;
                }
                sql(`INSERT INTO authorization_role (parent_id, tree_level, sort_order, role_type, user_id, user_type, role_name)
                    VALUES (0, 1, 0, 'G', 0, '2', ${sqlValue(username)})`);
                admin.roleId = sqlRows(`SELECT role_id FROM authorization_role WHERE role_type = 'G' AND role_name = ${sqlValue(username)}`)[0][0];
                sql(`UPDATE authorization_role SET parent_id = ${entityId(admin.roleId)} WHERE role_type = 'U' AND user_id = ${entityId(id)}`);
                for (const resource of resources) {
                    sql(`INSERT INTO authorization_rule (role_id, resource_id, privileges, permission)
                        VALUES (${entityId(admin.roleId)}, ${sqlValue(resource)}, '', 'allow')`);
                }
                for (const resource of denied) {
                    sql(`INSERT INTO authorization_rule (role_id, resource_id, privileges, permission)
                        VALUES (${entityId(admin.roleId)}, ${sqlValue(resource)}, '', 'deny')`);
                }
                magento('bin/magento', 'cache:clean', 'config');
                return admin;
            };
            const admin = createAdmin();
            await use({
                marker, admin, scope: {...store, groupId: groupIds[0]},
                targetGroupId: groupIds[1], targetGroupName: `${marker}Target`, createAdmin,
            });
        } finally {
            try {
                cleanupCustomers(marker);
            } finally {
                for (const admin of admins.reverse()) {
                    resetBookmarks('customer_listing', admin.id);
                    resetBookmarks('customer_address_listing', admin.id);
                    sql(`DELETE FROM authorization_role WHERE role_type = 'U' AND user_id = ${entityId(admin.id)}`);
                    if (admin.roleId) {
                        sql(`DELETE FROM authorization_rule WHERE role_id = ${entityId(admin.roleId)}`);
                        sql(`DELETE FROM authorization_role WHERE role_id = ${entityId(admin.roleId)}`);
                    }
                    sql(`DELETE FROM admin_user WHERE user_id = ${entityId(admin.id)} AND username = ${sqlValue(admin.username)}`);
                }
                for (const groupId of groupIds) {
                    sql(`DELETE FROM customer_group WHERE customer_group_id = ${entityId(groupId)}`);
                }
            }
        }
    },
});

export {expect};
