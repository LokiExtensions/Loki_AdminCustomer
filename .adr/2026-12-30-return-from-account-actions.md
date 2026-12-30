# Return to the Loki customer page after core account actions

- Date: 2026-12-30
- Status: Accepted

## Context
Reset Password, Force Sign-In and Unlock are GET links to core controllers, which always redirect to the core customer page. The redirect rewriting of the shared admin components only handles Loki form posts.

## Decision
`Loki\AdminCustomer\Plugin\ReturnToCustomerPage` runs after those three controllers and, when the referer is the Loki customer page, redirects to `loki_customer/index/form` for the same customer.

## Consequences
- Requests from the core customer page keep the core redirect.
- Without a referer header the administrator ends up on the core page.
