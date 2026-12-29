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

The following references are intended coverage, not execution evidence:

| Scenario | Test |
| --- | --- |
| `when-viewing-customer-information` | `Test/Integration/Controller/Adminhtml/Panel/LoadTest.php::testDirectPanelRequestInitializesItsOwnCustomerContext` (`view`) |
| `when-viewing-orders-and-cart` | The same method (`orders`, `cart`); `Test/Integration/Model/PanelItemOwnershipTest.php::testCartItemIsRestrictedToItsCustomer` |
| `when-managing-newsletter-subscriptions` | `Test/Integration/Controller/Adminhtml/Newsletter/SaveTest.php::testAclHasAccess`; `testUnsubscribeUsesTheCustomerWebsite`; `testInvalidStoreDoesNotSubscribe` |
| `when-viewing-wishlist-and-reviews` | Panel context method above (`wishlist`, `reviews`); `Test/Integration/Model/PanelItemOwnershipTest.php::testWishlistItemIsRestrictedToItsCustomer` |
| `when-logging-in-as-customer` | `Test/Unit/Model/TabPolicyTest.php::testLoginRequiresItsOwnPermission` |
| `when-an-optional-module-is-unavailable` | `Test/Unit/Model/TabPolicyTest.php::testDisabledModulesRemoveTheirTabs`; `testLoginIsUnavailableWhenOptionalModulesAreDisabled` |

Panel smoke tests and mocked policies do not prove full workflows. Populated-grid actions, login execution, multiwebsite newsletter behavior and actual optional-module runtime configurations still require verification. Source presence alone is not passing evidence.
