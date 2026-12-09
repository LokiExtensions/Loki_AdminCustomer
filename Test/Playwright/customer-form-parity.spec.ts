import {expect, Page, test} from '@playwright/test';
import {adminLogin, gotoMenuLink, sql} from './helpers/admin';
import {createMarker, lokiGrid, lokiSearch, lokiUpdate, resetBookmarks, sqlRows, waitForLokiForm, waitForLokiGrid} from './helpers/grid';
import {cleanupCustomers, getAddresses, getCustomers, seedAddress, seedCustomers} from './helpers/customer';

test.describe.configure({mode: 'serial'});

function form(page: Page) {
    return page.locator('.loki-form');
}

function addressGrid(page: Page) {
    return page.locator('.loki-grid');
}

async function openCustomer(page: Page, marker: string, id: string): Promise<void> {
    await gotoMenuLink(page, 'loki_customer/index/index/');
    await waitForLokiGrid(page);
    await lokiSearch(page, marker);
    await lokiGrid(page).locator(`tr[data-item-id="${id}"] [data-action="edit"] a`).click();
    await expect(page).toHaveURL(new RegExp(`/loki_customer/index/form/id/${id}/`));
    await waitForLokiForm(page);
}

test.describe('Loki customer form has parity with the core customer_form', () => {
    let marker = '';
    let ids: string[] = [];
    let addressId = '';

    test.beforeEach(async ({page}) => {
        marker = createMarker();
        resetBookmarks('customer_listing');
        resetBookmarks('customer_address_listing');
        ids = seedCustomers(marker, 1);
        addressId = seedAddress(ids[0], marker);
        await adminLogin(page);
    });

    test.afterEach(() => {
        cleanupCustomers(marker);
        resetBookmarks('customer_listing');
        resetBookmarks('customer_address_listing');
    });

    test('the form shows the customer data in the scope of the customer fieldset', async ({page}) => {
        await openCustomer(page, marker, ids[0]);
        await expect(form(page).locator('input[data-name="customer__firstname"]')).toHaveValue(`${marker}First1`);
        await expect(form(page).locator('input[data-name="customer__email"]')).toHaveValue(`${marker}1@example.com`);
        await expect(form(page).locator('select[data-name="customer__group_id"]')).toHaveValue('1');
        await expect(form(page).getByRole('button', {name: 'Delete Customer'})).toBeVisible();
        await expect(addressGrid(page).locator(`tr[data-item-id="${addressId}"]`)).toContainText(`${marker}City`);
    });

    test('"Save and Continue Edit" posts customer[...] to customer/index/save', async ({page}) => {
        await openCustomer(page, marker, ids[0]);
        await form(page).locator('input[data-name="customer__firstname"]').fill(`${marker}Saved`);
        await form(page).locator('select[data-name="customer__group_id"]').selectOption('2');
        await form(page).getByRole('button', {name: 'Save and Continue Edit'}).click();

        await expect(page.getByText('You saved the customer.')).toBeVisible();
        await expect(page).toHaveURL(new RegExp(`/loki_customer/index/form/id/${ids[0]}/`));
        expect(getCustomers(marker)[ids[0]].firstname).toBe(`${marker}Saved`);
        expect(getCustomers(marker)[ids[0]].group).toBe('2');
    });

    test('"Delete Customer" posts to customer/index/delete after confirmation', async ({page}) => {
        await openCustomer(page, marker, ids[0]);
        page.once('dialog', dialog => dialog.accept());
        await form(page).getByRole('button', {name: 'Delete Customer'}).click();

        await expect(page.getByText('You deleted the customer.')).toBeVisible();
        await expect(page).toHaveURL(/\/loki_customer\/index\/index\//);
        expect(getCustomers(marker)).toEqual({});
    });

    test('editing an address saves via customer/address/save (AJAX) and returns to the customer', async ({page}) => {
        await openCustomer(page, marker, ids[0]);
        await addressGrid(page).locator(`tr[data-item-id="${addressId}"] [data-action="edit"] a`).click();
        await expect(page).toHaveURL(new RegExp(`/loki_customer/address/form/parent_id/${ids[0]}/entity_id/${addressId}/`));
        await waitForLokiForm(page);
        await expect(form(page).locator('input[data-name="street__0"]')).toHaveValue(`${marker} Street 1`);
        await form(page).locator('input[data-name="city"]').fill(`${marker}Changed`);
        await form(page).locator('input[data-name="city"]').blur();
        await form(page).getByRole('button', {name: 'Save', exact: true}).click();

        await expect(page).toHaveURL(new RegExp(`/loki_customer/index/form/id/${ids[0]}/`));
        expect(getAddresses(ids[0])[addressId]).toBe(`${marker}Changed`);
    });

    test('a new address is added via the "Add New Address" button', async ({page}) => {
        await openCustomer(page, marker, ids[0]);
        await addressGrid(page).getByRole('button', {name: 'Add New Address'}).click();
        await waitForLokiForm(page);
        for (const [name, value] of [['firstname', 'New'], ['lastname', 'Address'], ['street__0', 'New Street 2'], ['city', `${marker}New`], ['postcode', '54321'], ['telephone', '0612345678']]) {
            await form(page).locator(`input[data-name="${name}"]`).fill(value);
            await form(page).locator(`input[data-name="${name}"]`).blur();
        }
        await form(page).locator('select[data-name="country_id"]').selectOption('NL');
        await form(page).getByRole('button', {name: 'Save', exact: true}).click();

        await expect(page).toHaveURL(new RegExp(`/loki_customer/index/form/id/${ids[0]}/`));
        expect(Object.values(getAddresses(ids[0]))).toContain(`${marker}New`);
    });

    test('deleting an address via the row action posts to customer/address/delete (AJAX)', async ({page}) => {
        await openCustomer(page, marker, ids[0]);
        page.once('dialog', dialog => dialog.accept());
        await lokiUpdate(page, () => addressGrid(page).locator(`tr[data-item-id="${addressId}"] [data-action="delete"] a`).click());

        await expect.poll(() => getAddresses(ids[0])).toEqual({});
        await expect(addressGrid(page).locator(`tr[data-item-id="${addressId}"]`)).toHaveCount(0);
    });

    test('"Set as default billing" posts to the core controller (AJAX)', async ({page}) => {
        await openCustomer(page, marker, ids[0]);
        page.once('dialog', dialog => dialog.accept());
        await lokiUpdate(page, () => addressGrid(page).locator(`tr[data-item-id="${addressId}"] [data-action="setDefaultBilling"] a`).click());

        await expect.poll(() => sqlRows(`SELECT entity_id, IFNULL(default_billing, 0) FROM customer_entity WHERE entity_id = ${ids[0]}`)[0][1]).toBe(addressId);
    });
});
