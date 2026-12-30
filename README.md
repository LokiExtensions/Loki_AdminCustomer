# Loki_AdminCustomer

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/loki/magento2-admin-customer)

</div>
<!-- badges.specs.end -->


**A drop-in alternative for the customers grid and customer edit page in the Magento 2 Admin Panel (**Customers > All Customers (Loki)**), built with [Loki Admin Components](https://github.com/LokiExtensions/Loki_AdminComponents) instead of the KnockoutJS-based UI components.**

The grid is driven by the core UI component `customer_listing`: columns, filters, keyword search, sorting, paging, mass actions (Delete, Subscribe, Unsubscribe, Assign a Customer Group), inline editing, CSV/XML export and row actions come from that listing. The Loki grid shares its bookmarks with the core grid, and posts its mass actions, inline edits and exports to the original core controllers.

Editing a customer opens a Loki form driven by the core UI component `customer_form`: the account information fieldset, its buttons (Back, Delete Customer, Reset, Create Order, Reset Password, Force Sign-In, Save and Continue Edit, Save Customer) and the addresses of the customer. The addresses are shown in a Loki grid driven by `customer_address_listing` (with the AJAX row actions Set as default billing, Set as default shipping and Delete). Editing or adding an address opens a Loki form driven by `customer_address_form`, which saves via AJAX like the core modal does.

Customer View, Orders, Shopping Cart, Newsletter, Wishlist and Product Reviews use native Magento blocks within the Loki customer page. These sections retain their native widgets and workflows rather than redirecting to the core customer editor. Login as Customer uses the native login workflow. Optional sections and actions depend on installed/enabled modules, configuration and administrator permissions.

Account and address fields remain driven by core UI metadata, including contributed customer attributes. Third-party HTML sections added to the core customer form are not automatically imported; they may need explicit layout integration.

## Installation
```bash
composer require loki/magento2-admin-customer
bin/magento module:enable Loki_AdminCustomer
```

## Permissions
The grid and forms require the ACL resource `Magento_Customer::manage`, like the core pages. Buttons follow their own ACL resources (like `Magento_Customer::delete`).

Section permissions are checked again on direct panel requests. Address forms require the requested address to belong to the requested customer; missing or inconsistent records are rejected.

## Limitations

- The PayPal Billing Agreements section and third-party sections of the core customer page are not carried over.
- The customer page opens on Account Information, while the core page opens on Customer View.
- The page buttons (like Delete Customer and Reset Password) are only shown on Account Information.
- With Login as Customer Assistance and no consent of the customer, Login as Customer only reports this after the confirmation.
- On Adobe Commerce, website restrictions of admin roles are not enforced on the pages of this module. Do not rely on them there.

## Acceptance coverage

The `stories/` directory documents account, grid, section and authorization requirements with test mappings. A pending story indicates that its full acceptance coverage has not yet been verified. Tests live under `Test/Unit`, `Test/Eris`, `Test/Integration` and `Test/Playwright`; test source alone is not evidence of compatibility with a Magento version.

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomer/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomer/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomer/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomer/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomer/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
