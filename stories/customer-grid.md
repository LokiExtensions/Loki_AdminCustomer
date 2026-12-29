%title: Find and manage customers in the grid
%status: pending
---

**As a** customer administrator,  
**I want to** search, organize, update, and export customer records,  
**So that** the Loki grid preserves core customer-listing capabilities.

## Acceptance Criteria

### when-filtering-sorting-and-paging

**Given** enough customers across websites and groups to span pages  
**When** search, filters, sorting, page size, or page navigation is changed  
**Then** rows and totals match the equivalent core listing.

### when-saving-a-bookmark

**Given** two administrators with independent listing preferences  
**When** one saves or deletes a bookmark  
**Then** that administrator's settings persist across reloads  
**And** the other administrator's bookmarks are unchanged.

### when-running-mass-actions

**Given** selected customers or a filtered all-pages selection with exclusions  
**When** Delete, Subscribe, Unsubscribe, or Assign a Customer Group is confirmed  
**Then** only the intended eligible customers are changed by the core action.

### when-editing-inline

**Given** an editable customer column  
**When** a valid value is saved inline  
**Then** the core endpoint persists the value  
**And** an invalid update displays its failure rather than a success.

### when-exporting-customers

**Given** a filtered listing with an explicit selection or an all-pages selection with exclusions  
**When** CSV or XML export is requested  
**Then** the export includes the intended customer records and excludes deselected records.

## Test mapping

| Scenario | Tests |
| --- | --- |
| `when-filtering-sorting-and-paging` | `customer-grid-parity.spec.ts`: search compared with the core grid; `customer-lifecycle-parity.spec.ts`: column filter and paging, sorting |
| `when-saving-a-bookmark` | `customer-lifecycle-parity.spec.ts`: remembered sorting, bookmark of one administrator does not change the grid of another |
| `when-running-mass-actions` | `customer-grid-parity.spec.ts`: Assign a Customer Group; `customer-lifecycle-parity.spec.ts`: Subscribe, Unsubscribe, Delete |
| `when-editing-inline` | `customer-grid-parity.spec.ts`: inline editing a tax/VAT number |
| `when-exporting-customers` | `customer-grid-parity.spec.ts`: export of a search (CSV); `customer-lifecycle-parity.spec.ts`: export with a deselected customer (CSV) |

Playwright specs are in `Test/Playwright/`, integration and unit tests in `Test/Integration/` and `Test/Unit/`.

Not covered: deleting a bookmark view, a mass action on an all-pages selection, a failing inline edit and XML export.
