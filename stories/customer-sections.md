%title: Use the complete customer page
%status: pending
---

**As a** customer administrator,  
**I want to** access every supported core customer section from the Loki page,  
**So that** I do not lose customer-service workflows when replacing the core page.

## Acceptance Criteria

### when-viewing-customer-information

**Given** an existing customer  
**When** Customer View is selected  
**Then** customer summary and activity information match the core page for that customer.

### when-viewing-orders-and-cart

**Given** a customer with order and shopping-cart data  
**When** Orders or Shopping Cart is selected  
**Then** the section displays only that customer's data  
**And** supported actions and navigation preserve core behavior.

### when-managing-newsletter-subscriptions

**Given** Newsletter is installed and enabled and the administrator is permitted access  
**When** subscription preferences are changed and saved  
**Then** the correct website or store scope is preserved and saved values survive reload.

### when-viewing-wishlist-and-reviews

**Given** enabled Wishlist and Product Reviews functionality and corresponding access  
**When** either section is selected  
**Then** its customer-specific data and supported actions match the core page.

### when-logging-in-as-customer

**Given** Login as Customer is installed, enabled, configured, and authorized  
**When** the administrator invokes Login as Customer  
**Then** the core login workflow applies its normal eligibility and security checks.

### when-an-optional-module-is-unavailable

**Given** an optional customer-section module is missing or disabled  
**When** the customer page is opened or refreshed  
**Then** unavailable functionality is omitted without breaking account or address management.

## Test mapping

| Scenario | Tests |
| --- | --- |
| `when-viewing-customer-information` | `customer-sections-parity.spec.ts`: every section shows the data of the customer |
| `when-viewing-orders-and-cart` | The same test; a shopping cart item is removed; `Model/PanelItemOwnershipTest::testCartItemIsRestrictedToItsCustomer` |
| `when-managing-newsletter-subscriptions` | `customer-sections-parity.spec.ts`: subscription is saved and removed; `MultiWebsiteFormTest::testNewsletterSubscriptionIsSavedForTheWebsiteOfTheCustomer`; `Controller/Adminhtml/Newsletter/SaveTest` |
| `when-viewing-wishlist-and-reviews` | `customer-sections-parity.spec.ts`: every section, wish list item removal, filtering the reviews grid |
| `when-logging-in-as-customer` | `customer-sections-parity.spec.ts`: Login as Customer; `Test/Unit/Model/TabPolicyTest::testLoginRequiresItsOwnPermission` |
| `when-an-optional-module-is-unavailable` | `Test/Unit/Model/TabPolicyTest::testDisabledModulesRemoveTheirTabs`; `testLoginIsUnavailableWhenOptionalModulesAreDisabled` |

Playwright specs are in `Test/Playwright/`, integration and unit tests in `Test/Integration/` and `Test/Unit/`.

Not covered: a running installation with the optional modules disabled.
