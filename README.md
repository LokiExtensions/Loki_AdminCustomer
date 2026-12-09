# Loki_AdminCustomer

**A drop-in alternative for the customers grid and customer edit page in the Magento 2 Admin Panel (**Customers > All Customers (Loki)**), built with [Loki Admin Components](https://github.com/LokiExtensions/Loki_AdminComponents) instead of the KnockoutJS-based UI components.**

The grid is driven by the core UI component `customer_listing`: columns, filters, keyword search, sorting, paging, mass actions (Delete, Subscribe, Unsubscribe, Assign a Customer Group), inline editing, CSV/XML export and row actions come from that listing. The Loki grid shares its bookmarks with the core grid, and posts its mass actions, inline edits and exports to the original core controllers.

Editing a customer opens a Loki form driven by the core UI component `customer_form`: the account information fieldset, its buttons (Back, Delete Customer, Reset, Create Order, Reset Password, Force Sign-In, Save and Continue Edit, Save Customer) and the addresses of the customer. The addresses are shown in a Loki grid driven by `customer_address_listing` (with the AJAX row actions Set as default billing, Set as default shipping and Delete). Editing or adding an address opens a Loki form driven by `customer_address_form`, which saves via AJAX like the core modal does.

Not (yet) available compared to the core page: the tabs of other modules (Customer View, Orders, Shopping cart, Newsletter, Wishlist, Product Reviews) and the "Login as Customer" button, because these are not part of the account information form.

## Installation
```bash
composer require loki/magento2-admin-customer
bin/magento module:enable Loki_AdminCustomer
```

## Permissions
The grid and forms require the ACL resource `Magento_Customer::manage`, like the core pages. Buttons follow their own ACL resources (like `Magento_Customer::delete`).
