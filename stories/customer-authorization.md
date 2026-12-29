%title: Respect customer permissions and record boundaries
%status: pending
---

**As a** store owner,  
**I want to** enforce the core administrative access boundaries on every Loki customer request,  
**So that** replacing the customer page does not expand administrator permissions.

## Acceptance Criteria

### when-a-restricted-role-opens-the-page

**Given** an administrator without customer-management permission  
**When** a customer grid, form, or address URL is requested directly  
**Then** access is denied and customer data is not rendered.

### when-an-action-is-not-authorized

**Given** an administrator with customer access but without permission for a specific action or section  
**When** the customer page is displayed or the action is requested directly  
**Then** the unavailable action is not offered and the request is denied.

### when-an-ajax-request-is-not-authorized

**Given** a missing session, invalid form key, or insufficient permission  
**When** a customer component or mutation is requested through AJAX  
**Then** the server rejects the request without revealing protected data or changing records.

### when-a-record-is-missing

**Given** a customer or address identifier that no longer exists  
**When** its page or AJAX operation is requested  
**Then** the administrator receives a controlled failure without a server exception or unintended creation.

### when-an-address-belongs-to-another-customer

**Given** an address belonging to a different customer than the requested parent  
**When** that address is requested in the parent's address form  
**Then** the inconsistent request is rejected rather than rendering or modifying the other customer's address.

## Test mapping

The following references are intended coverage, not execution evidence:

| Scenario | Integration test |
| --- | --- |
| `when-a-restricted-role-opens-the-page` | `Controller/Adminhtml/Index/FormTest.php::testAclNoAccess` (inherited) |
| `when-an-action-is-not-authorized` | `Controller/Adminhtml/Panel/LoadTest.php::testSectionPermissionIsEnforcedOnDirectRequests` |
| `when-an-ajax-request-is-not-authorized` | `Controller/Adminhtml/Newsletter/SaveTest.php::testInvalidFormKeyDoesNotSubscribe` |
| `when-a-record-is-missing` | `Controller/Adminhtml/Address/FormTest.php::testMissingAddressRedirectsWithoutRenderingForm` |
| `when-an-address-belongs-to-another-customer` | `Controller/Adminhtml/Address/FormTest.php::testAddressMustBelongToTheRequestedParent`; `Model/AddressFormContextTest.php::testDirectMetadataLoadingRejectsAnAddressFromAnotherCustomer` |

Paths are relative to `Test/Integration/`. These mappings do not by themselves establish complete scenario coverage. Direct shared-component AJAX authorization, persisted-state assertions, address-page ACL and browser role coverage remain verification requirements.
