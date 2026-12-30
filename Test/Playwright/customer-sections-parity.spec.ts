import {Page} from '@playwright/test';
import {expect, test} from './helpers/fixtures';
import {adminLogin, gotoMenuLink, magento} from './helpers/admin';
import {lokiGrid, lokiSearch, waitForLokiForm, waitForLokiGrid} from './helpers/grid';
import {seedCustomers} from './helpers/customer';
import {Activity, cleanupActivity, countRows, seedActivity, subscriberStatus, allowAssistance} from './helpers/activity';

const ALLOWED = [
    'Magento_Backend::admin',
    'Magento_Customer::customer',
    'Magento_Customer::manage',
    'Loki_Components::index',
];

const DENIED = [
    'Magento_Customer::delete',
    'Magento_Sales::actions_view',
    'Magento_Sales::create',
    'Magento_Cart::cart',
    'Magento_Cart::manage',
    'Magento_Newsletter::subscriber',
    'Magento_Review::reviews_all',
    'Magento_LoginAsCustomer::login',
];

async function openCustomer(page: Page, marker: string, id: string): Promise<void> {
    await gotoMenuLink(page, 'loki_customer/index/index/');
    await waitForLokiGrid(page);
    if (await lokiGrid(page).locator(`tr[data-item-id="${id}"]`).count() === 0) {
        await lokiSearch(page, marker);
    }
    await lokiGrid(page).locator(`tr[data-item-id="${id}"] [data-action="edit"] a`).click();
    await waitForLokiForm(page);
    await page.waitForLoadState('networkidle');
}

async function openTab(page: Page, tab: string): Promise<void> {
    await page.locator(`[data-customer-tab="${tab}"]`).click();
    await expect(page.locator(`[data-customer-panel="${tab}"]`)).toBeVisible();
    await page.waitForLoadState('networkidle');
}

function panel(page: Page, tab: string) {
    return page.locator(`[data-customer-panel="${tab}"]`);
}

// Magento's js/theme can run before the Bootstrap collapse plugin is registered, depending on script load order.
function isCoreThemeRace(error: Error): boolean {
    return error.message === '$(...).filter(...).collapse is not a function'
        && /\/js\/theme(\.min)?\.js/.test(error.stack ?? '');
}

function collectPageErrors(page: Page): string[] {
    const errors: string[] = [];
    page.on('pageerror', error => {
        if (!isCoreThemeRace(error)) {
            errors.push(error.message);
        }
    });
    return errors;
}

test.describe('Loki customer page sections', () => {
    let marker = '';
    let ids: string[] = [];
    let activity: Activity;

    test.beforeEach(async ({fixture}) => {
        marker = fixture.marker;
        ids = seedCustomers(marker, 1, fixture.scope);
        activity = seedActivity(ids[0], marker, fixture.scope);
    });

    test.afterEach(async () => {
        cleanupActivity(activity);
    });

    test('every section shows the data of the customer without script errors', async ({page, fixture}) => {
        const errors = collectPageErrors(page);
        await adminLogin(page, fixture.admin);
        await openCustomer(page, marker, ids[0]);

        await openTab(page, 'view');
        await expect(panel(page, 'view')).toContainText(`${marker}Base`);
        await openTab(page, 'orders');
        await expect(panel(page, 'orders')).toContainText(activity.incrementId);
        await openTab(page, 'cart');
        await expect(panel(page, 'cart')).toContainText(activity.productName);
        await openTab(page, 'newsletter');
        await expect(panel(page, 'newsletter').locator('input[type="checkbox"]').first()).toBeVisible();
        await openTab(page, 'wishlist');
        await expect(panel(page, 'wishlist')).toContainText(activity.productName);
        await openTab(page, 'reviews');
        await expect(panel(page, 'reviews')).toContainText(`${marker}Review`);
        expect(errors).toEqual([]);
    });

    test('filtering the reviews grid stays within the customer section', async ({page, fixture}) => {
        await adminLogin(page, fixture.admin);
        await openCustomer(page, marker, ids[0]);
        await openTab(page, 'reviews');
        const grid = panel(page, 'reviews');
        await grid.locator('input[name="title"]').fill('nothing-matches-this');
        await grid.locator('input[name="title"]').press('Enter');
        await expect(grid).not.toContainText(`${marker}Review`);
        await grid.locator('input[name="title"]').fill(`${marker}Review`);
        await grid.locator('input[name="title"]').press('Enter');
        await expect(grid.locator('tbody tr')).toHaveCount(1);
        await expect(grid).toContainText(`${marker}Review`);
        await expect(page.locator('[data-customer-tab="reviews"]')).toBeVisible();
    });

    test('a shopping cart item is removed from the cart section', async ({page, fixture}) => {
        await adminLogin(page, fixture.admin);
        await openCustomer(page, marker, ids[0]);
        await openTab(page, 'cart');
        expect(countRows('quote_item', ids[0])).toBe(1);
        await panel(page, 'cart').getByRole('link', {name: 'Delete'}).click();
        await page.locator('.modal-popup.confirm._show .action-accept').click();
        await expect.poll(() => countRows('quote_item', ids[0])).toBe(0);
        await expect(panel(page, 'cart')).not.toContainText(activity.productName);
    });

    test('a wish list item is removed from the wish list section', async ({page, fixture}) => {
        await adminLogin(page, fixture.admin);
        await openCustomer(page, marker, ids[0]);
        await openTab(page, 'wishlist');
        expect(countRows('wishlist_item', ids[0])).toBe(1);
        await panel(page, 'wishlist').getByRole('link', {name: 'Delete'}).click();
        await page.locator('.modal-popup.confirm._show .action-accept').click();
        await expect.poll(() => countRows('wishlist_item', ids[0])).toBe(0);
        await expect(panel(page, 'wishlist')).not.toContainText(activity.productName);
    });

    test('the newsletter subscription is saved and removed', async ({page, fixture}) => {
        await adminLogin(page, fixture.admin);
        await openCustomer(page, marker, ids[0]);
        await openTab(page, 'newsletter');
        const checkbox = panel(page, 'newsletter').locator('input[type="checkbox"]').first();
        await checkbox.check();
        await panel(page, 'newsletter').getByRole('button', {name: 'Save Subscription'}).click();
        await expect(page.getByText('The newsletter subscription has been saved.')).toBeVisible();
        expect(subscriberStatus(ids[0])).toBe('1');
        await expect(checkbox).toBeChecked();
        await checkbox.uncheck();
        await page.waitForLoadState('networkidle');
        await panel(page, 'newsletter').getByRole('button', {name: 'Save Subscription'}).click();
        await expect.poll(() => subscriberStatus(ids[0])).toBe('3');
    });

    test('Login as Customer asks for confirmation and signs in on the storefront', async ({page, context, fixture}) => {
        const path = 'login_as_customer/general/enabled';
        const previous = magento('bin/magento', 'config:show', path);
        magento('bin/magento', 'config:set', path, '1');
        magento('bin/magento', 'cache:clean', 'config', 'full_page');
        try {
            allowAssistance(ids[0]);
            const errors = collectPageErrors(page);
            await adminLogin(page, fixture.admin);
            await openCustomer(page, marker, ids[0]);
            await page.locator('[data-customer-action="login"]').click();
            const popup = context.waitForEvent('page');
            await page.locator('.modal-popup.confirm._show .action-accept').click();
            const storefront = await popup;
            await storefront.waitForLoadState('load');
            await expect(storefront.locator('body')).toContainText(`${marker}First1`, {timeout: 60_000});
            expect(errors).toEqual([]);
        } finally {
            magento('bin/magento', 'config:set', path, previous || '0');
            magento('bin/magento', 'cache:clean', 'config', 'full_page');
        }
    });

    test('a restricted administrator does not get sections or actions without permission', async ({page, fixture}) => {
        const admin = fixture.createAdmin(ALLOWED, DENIED);
        await adminLogin(page, admin);
        await openCustomer(page, marker, ids[0]);
        for (const tab of ['view', 'account', 'addresses', 'wishlist']) {
            await expect(page.locator(`[data-customer-tab="${tab}"]`)).toBeVisible();
        }
        for (const tab of ['orders', 'cart', 'newsletter', 'reviews']) {
            await expect(page.locator(`[data-customer-tab="${tab}"]`)).toHaveCount(0);
        }
        await expect(page.getByRole('button', {name: 'Delete Customer'})).toHaveCount(0);
        await expect(page.getByRole('button', {name: 'Create Order'})).toHaveCount(0);
        await expect(page.locator('[data-customer-action="login"]')).toHaveCount(0);

        await openTab(page, 'wishlist');
        const response = await page.goto(page.url().replace('/tab/wishlist/', '/tab/orders/'));
        expect(response?.status()).toBe(403);
        await expect(page.locator('body')).not.toContainText(activity.incrementId);
    });

    test('Reset Password, Force Sign-In and Create Order run the core actions', async ({page, fixture}) => {
        await adminLogin(page, fixture.admin);
        await openCustomer(page, marker, ids[0]);
        const form = page.locator('.loki-form');

        await form.getByRole('button', {name: 'Reset Password'}).click();
        await expect(page.getByText('The customer will receive an email with a link to reset password.')).toBeVisible();
        await expect(page).toHaveURL(new RegExp(`/loki_customer/index/form/id/${ids[0]}/`));

        await openCustomer(page, marker, ids[0]);
        let confirmMessage = '';
        page.once('dialog', dialog => {
            confirmMessage = dialog.message();
            dialog.accept();
        });
        await form.getByRole('button', {name: 'Force Sign-In'}).click();
        await expect(page.getByText(/revoked the customer's tokens/)).toBeVisible();
        await expect(page).toHaveURL(new RegExp(`/loki_customer/index/form/id/${ids[0]}/`));
        expect(confirmMessage).toBe("Are you sure you want to revoke the customer's tokens?");

        await openCustomer(page, marker, ids[0]);
        await form.getByRole('button', {name: 'Create Order'}).click();
        await expect(page).toHaveURL(new RegExp(`/sales/order_create/(start|index)/`));
    });
});
