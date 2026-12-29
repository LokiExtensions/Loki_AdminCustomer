%title: Manage customer accounts and addresses
%status: pending
---

**As a** customer administrator,  
**I want to** manage customer accounts and addresses from the Loki customer page,  
**So that** I can use the same customer workflows as the core Admin page.

## Acceptance Criteria

### when-creating-a-customer

**Given** an administrator with customer-management access  
**When** a new customer is saved with valid required values  
**Then** the customer is created in the selected website with the selected group  
**And** invalid values show validation errors without creating a customer.

### when-saving-an-existing-customer

**Given** an existing customer with account and custom attribute values  
**When** Save Customer or Save and Continue Edit is used  
**Then** the values persist through the core save workflow  
**And** the selected action returns to the listing or remains on the customer respectively.

### when-managing-addresses

**Given** a customer with multiple addresses  
**When** an address is created, edited, deleted, or selected as default billing or shipping  
**Then** the change persists for that customer and default indicators agree with saved values.

### when-running-account-actions

**Given** a saved customer and permission for the requested action  
**When** Reset Password, Force Sign-In, Create Order, or Delete Customer is used  
**Then** the corresponding core workflow runs for that customer  
**And** destructive actions require confirmation.

### when-a-save-fails

**Given** an invalid value or failed save response  
**When** the administrator submits the form  
**Then** the failure is visible and the form does not report a successful save  
**And** entered values remain available for correction.

## Test mapping

| Scenario | Tests |
| --- | --- |
| `when-creating-a-customer` | `customer-lifecycle-parity.spec.ts`: a customer is created with the chosen group |
| `when-saving-an-existing-customer` | `customer-form-parity.spec.ts`: form data, "Save and Continue Edit"; `MultiWebsiteFormTest::testCustomAttributesAreRenderedInTheCustomerForm` |
| `when-managing-addresses` | `customer-form-parity.spec.ts`: edit, add, delete, set as default billing |
| `when-running-account-actions` | `customer-sections-parity.spec.ts`: Reset Password, Force Sign-In and Create Order; `customer-form-parity.spec.ts`: "Delete Customer" |
| `when-a-save-fails` | `customer-lifecycle-parity.spec.ts`: a rejected save shows the error and keeps the entered values |

Playwright specs are in `Test/Playwright/`, integration and unit tests in `Test/Integration/` and `Test/Unit/`.

Not covered: a custom attribute value being saved, "Set as default shipping", and browser validation of each invalid field.
