# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 30 December 2026
### Added
- Customers grid ("All Customers (Loki)") and customer form built with Loki Admin Components on top of the core customer UI components
- Customer sections: Customer View, Addresses, Orders, Shopping Cart, Newsletter, Wishlist and Product Reviews, shown only when the optional module is enabled and the administrator has the matching permission
- Newsletter subscriptions can be saved per website and store view from the customer page
- Login as Customer button on the customer page (when Login as Customer is enabled and permitted)
- Removing a cart or wishlist item of the customer checks that the item belongs to that customer

### Fixed
- Editing an address now rejects missing addresses and addresses that belong to another customer
- Reset Password, Force Sign-In and Unlock return to the Loki customer page instead of the core page
- Saving section forms no longer fails with an invalid form key
- Declare the Loki Admin Components, Newsletter, Sales and other module dependencies
- Pass explicit characters to trim() for PHP 8.6 compatibility
