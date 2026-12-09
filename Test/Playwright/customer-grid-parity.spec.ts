import {expect, test} from '@playwright/test';
import {readFileSync} from 'node:fs';
import {adminLogin, gotoMenuLink} from './helpers/admin';
import {
    coreRowIds,
    coreRowTexts,
    createMarker,
    lokiGrid,
    lokiRowIds,
    lokiRowTexts,
    lokiSearch,
    lokiUpdate,
    resetBookmarks,
    waitForLokiGrid,
} from './helpers/grid';
import {cleanupCustomers, getCustomers, seedCustomers} from './helpers/customer';

const NAMESPACE = 'customer_listing';

test.describe.configure({mode: 'serial'});

test.describe('Loki customers grid has parity with the core customer_listing', () => {
    let marker = '';
    let ids: string[] = [];

    test.beforeEach(async ({page}) => {
        marker = createMarker();
        resetBookmarks(NAMESPACE);
        ids = seedCustomers(marker, 3);
        await adminLogin(page);
        await gotoMenuLink(page, 'loki_customer/index/index/');
        await waitForLokiGrid(page);
    });

    test.afterEach(() => {
        cleanupCustomers(marker);
        resetBookmarks(NAMESPACE);
    });

    test('a search shows the same rows and cells as the core grid', async ({page}) => {
        await lokiSearch(page, marker);
        const lokiIds = await lokiRowIds(page);
        expect([...lokiIds].sort()).toEqual([...ids].sort());
        const lokiTexts = await lokiRowTexts(page, lokiIds[0]);

        await gotoMenuLink(page, 'customer/index/');
        expect(await coreRowIds(page, NAMESPACE)).toEqual(lokiIds);
        expect(await coreRowTexts(page, NAMESPACE, 0)).toEqual(lokiTexts);
    });

    test('the mass action "Assign a Customer Group" posts its sub-action to the core controller', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiGrid(page).locator(`input[data-row-id="${ids[0]}"]`).click();
        await lokiGrid(page).locator(`input[data-row-id="${ids[1]}"]`).click();
        await lokiGrid(page).getByRole('button', {name: 'Actions'}).click();
        await lokiGrid(page).locator('[data-role="mass-actions"] > li').filter({hasText: 'Assign a Customer Group'}).click();
        let confirmMessage = '';
        page.once('dialog', dialog => {
            confirmMessage = dialog.message();
            dialog.accept();
        });
        await lokiGrid(page).locator('.action-submenu li').filter({hasText: 'Retailer'}).click();

        await expect(page.getByText('A total of 2 record(s) were updated.')).toBeVisible();
        expect(confirmMessage).toBe('Are you sure to assign selected customers to new group?');
        await expect(page).toHaveURL(/loki_customer\/index\/index/);
        const customers = getCustomers(marker);
        expect([customers[ids[0]].group, customers[ids[1]].group, customers[ids[2]].group]).toEqual(['3', '3', '1']);
    });

    test('inline editing a tax/VAT number is saved by the core controller', async ({page}) => {
        await lokiSearch(page, marker);
        const cell = lokiGrid(page).locator(`tr[data-item-id="${ids[0]}"] [data-column="taxvat"]`);
        await cell.dblclick();
        await cell.locator('input').fill('NL123456789B01');
        await lokiUpdate(page, () => cell.getByRole('button', {name: 'Save'}).click());

        await expect.poll(() => getCustomers(marker)[ids[0]].taxvat).toBe('NL123456789B01');
        expect(getCustomers(marker)[ids[0]].firstname).toBe(`${marker}First1`);
    });

    test('the export contains the customers of the search', async ({page}) => {
        await lokiSearch(page, marker);
        await lokiGrid(page).locator('[data-role="export-toggle"]').click();
        const downloadPromise = page.waitForEvent('download');
        await lokiGrid(page).locator('[data-export="csv"]').click();
        const content = readFileSync(await (await downloadPromise).path(), 'utf8');
        for (let i = 1; i <= 3; i++) {
            expect(content).toContain(`${marker}${i}@example.com`);
        }
    });
});
