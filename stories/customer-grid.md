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

Browser coverage: `Test/Playwright/customer-grid-parity.spec.ts`.
Exact scenario mappings and executed version results must be recorded before this story is marked complete.
