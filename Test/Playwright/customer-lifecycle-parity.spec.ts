import {readFileSync} from 'node:fs';
import {Page} from '@playwright/test';
import {expect, test} from './helpers/fixtures';
import {adminLogin, gotoMenuLink} from './helpers/admin';
import {lokiGrid, lokiRowIds, lokiSearch, lokiSort, lokiUpdate, sqlRows, waitForLokiForm, waitForLokiGrid} from './helpers/grid';
import {getCustomers, seedCustomers} from './helpers/customer';

async function openGrid(page: Page): Promise<void> {
    await gotoMenuLink(page, 'loki_customer/index/index/');
    await waitForLokiGrid(page);
    await page.waitForLoadState('networkidle');
}

async function searchRows(page: Page, marker: string, expected: string[]): Promise<void> {
    if (await lokiGrid(page).locator('#grid-search').inputValue() !== marker) {
        await lokiSearch(page, marker);
    }
    await expect.poll(async () => (await lokiRowIds(page)).sort()).toEqual([...expected].sort());
}

async function runMassAction(page: Page, label: string): Promise<void> {
    await lokiGrid(page).getByRole('button', {name: 'Actions'}).click();
    await lokiGrid(page).locator('[data-role="mass-actions"] > li').filter({hasText: label}).click();
}

async function exportCsv(page: Page): Promise<string> {
    await lokiGrid(page).locator('[data-role="export-toggle"]').click();
    const download = page.waitForEvent('download');
    await lokiGrid(page).locator('[data-export="csv"]').click();
    return readFileSync(await (await download).path(), 'utf8');
}

function form(page: Page) {
    return page.locator('.loki-form');
}

test.describe('Loki customer lifecycle and grid state', () => {
    let marker = '';
    let ids: string[] = [];

    test.beforeEach(async ({page, fixture}) => {
        marker = fixture.marker;
        ids = seedCustomers(marker, 3, fixture.scope);
        page.on('dialog', dialog => dialog.accept());
        await adminLogin(page, fixture.admin);
        await openGrid(page);
    });

    test('a customer is created with the chosen group', async ({page, fixture}) => {
        await lokiGrid(page).getByRole('button', {name: 'Add New Customer'}).click();
        await waitForLokiForm(page);
        await form(page).locator('select[data-name="customer__group_id"]').selectOption(fixture.targetGroupId);
        for (const [name, value] of [['firstname', 'Created'], ['lastname', 'Customer'], ['email', `${marker}new@example.com`]]) {
            await form(page).locator(`input[data-name="customer__${name}"]`).fill(value);
            await form(page).locator(`input[data-name="customer__${name}"]`).blur();
        }
        await form(page).getByRole('button', {name: 'Save Customer'}).click();

        await expect(page.getByText('You saved the customer.')).toBeVisible();
        await expect.poll(() => Object.values(getCustomers(marker)).filter(c => c.firstname === 'Created'))
            .toMatchObject([{group: fixture.targetGroupId}]);
    });

    test('a rejected save shows the error and keeps the entered values', async ({page}) => {
        await searchRows(page, marker, ids);
        await lokiGrid(page).locator(`tr[data-item-id="${ids[0]}"] [data-action="edit"] a`).click();
        await waitForLokiForm(page);
        await page.waitForLoadState('networkidle');
        const email = form(page).locator('input[data-name="customer__email"]');
        await email.fill(`${marker}2@example.com`);
        await email.blur();
        await form(page).getByRole('button', {name: 'Save and Continue Edit'}).click();

        await expect(page.getByText(/customer with the same email address/i)).toBeVisible();
        await expect(page.getByText('You saved the customer.')).toHaveCount(0);
        await expect(email).toHaveValue(`${marker}2@example.com`);
        expect(sqlRows(`SELECT entity_id, email FROM customer_entity WHERE entity_id = ${ids[0]}`)[0][1])
            .toBe(`${marker}1@example.com`);
    });

    test('sorting is applied and remembered in the bookmark of the administrator', async ({page}) => {
        await searchRows(page, marker, ids);
        await lokiSort(page, 'email', 'DESC');
        await expect.poll(() => lokiRowIds(page)).toEqual([...ids].reverse());
        await openGrid(page);
        await expect.poll(() => lokiRowIds(page)).toEqual([...ids].reverse());
    });

    test('a column filter narrows the rows and paging walks through them', async ({page}) => {
        await searchRows(page, marker, ids);
        await lokiGrid(page).getByRole('button', {name: 'Filters'}).click();
        const email = lokiGrid(page).locator('#gridfilters-email');
        await email.fill(`${marker}2@`);
        await email.blur();
        await lokiGrid(page).locator('[data-action="grid-filter-apply"]').click();
        await expect.poll(() => lokiRowIds(page)).toEqual([ids[1]]);

        await lokiGrid(page).locator('[data-role="filter-list"] .action-remove').click();
        await expect.poll(async () => (await lokiRowIds(page)).sort()).toEqual([...ids].sort());

        await lokiSort(page, 'email', 'ASC');
        const limit = lokiGrid(page).locator('input[aria-labelledby="per-page-text"]');
        await limit.fill('2');
        await limit.press('Tab');
        await expect.poll(() => lokiRowIds(page)).toEqual(ids.slice(0, 2));
        await lokiGrid(page).locator('.action-next').click();
        await expect.poll(() => lokiRowIds(page)).toEqual(ids.slice(2));
    });

    test('the bookmark of one administrator does not change the grid of another', async ({page, browser, fixture}) => {
        await searchRows(page, marker, ids);
        await lokiSort(page, 'email', 'DESC');
        await expect.poll(() => lokiRowIds(page)).toEqual([...ids].reverse());

        const context = await browser.newContext({ignoreHTTPSErrors: true, baseURL: new URL(page.url()).origin});
        try {
            const otherPage = await context.newPage();
            await adminLogin(otherPage, fixture.createAdmin());
            await openGrid(otherPage);
            await expect(lokiGrid(otherPage).locator('#grid-search')).toHaveValue('');
            await searchRows(otherPage, marker, ids);
            await expect.poll(() => lokiRowIds(otherPage)).toEqual(ids);
        } finally {
            await context.close();
        }

        await openGrid(page);
        await expect.poll(() => lokiRowIds(page)).toEqual([...ids].reverse());
    });

    test('subscribe and unsubscribe mass actions change only the selection', async ({page}) => {
        const subscribed = () => sqlRows(`SELECT customer_id, subscriber_status FROM newsletter_subscriber
            WHERE customer_id IN (${ids.join(',')}) ORDER BY customer_id`);
        await searchRows(page, marker, ids);
        await lokiGrid(page).locator(`input[data-row-id="${ids[0]}"]`).click();
        await runMassAction(page, 'Subscribe to Newsletter');
        await expect.poll(subscribed).toEqual([[ids[0], '1']]);

        await openGrid(page);
        await searchRows(page, marker, ids);
        await lokiGrid(page).locator(`input[data-row-id="${ids[0]}"]`).click();
        await runMassAction(page, 'Unsubscribe from Newsletter');
        await expect.poll(subscribed).toEqual([[ids[0], '3']]);
    });

    test('the delete mass action removes only the selected customers', async ({page}) => {
        await searchRows(page, marker, ids);
        await lokiGrid(page).locator(`input[data-row-id="${ids[0]}"]`).click();
        await lokiGrid(page).locator(`input[data-row-id="${ids[2]}"]`).click();
        await runMassAction(page, 'Delete');
        await expect.poll(() => Object.keys(getCustomers(marker))).toEqual([ids[1]]);
    });

    test('an export of all filtered customers leaves out the deselected one', async ({page}) => {
        await searchRows(page, marker, ids);
        await lokiGrid(page).getByRole('button', {name: 'Options'}).click();
        await lokiGrid(page).getByRole('listitem').filter({hasText: /^\s*Select All\s*$/}).click();
        await lokiGrid(page).locator(`input[data-row-id="${ids[1]}"]`).click();
        const content = await exportCsv(page);

        expect(content).toContain(`${marker}1@example.com`);
        expect(content).toContain(`${marker}3@example.com`);
        expect(content).not.toContain(`${marker}2@example.com`);
    });
});
