# Customer page panels

- Date: 2026-12-29
- Status: Accepted

## Context

The customer UI form includes account fields alongside HTML-based sections with their own grids, dialogs and actions. Rendering only the fields loses customer-management workflows. Optional modules and section-specific permissions also vary between installations.

## Decision

Keep the Loki account and address components and provide server-rendered customer-section navigation through `Loki\AdminCustomer\Block\CustomerPage`. `Loki\AdminCustomer\Model\NativePanel::render()` renders native customer, sales, newsletter, wishlist and review blocks inside isolated module-owned layout handles. This preserves their grid and dialog implementations rather than introducing read-only replacement tables or links to the native customer editor.

`Model\TabPolicy` checks customer-management access, section-specific permissions and optional-module availability. `Model\CustomerContext::initialize()` establishes registry and backend-session customer context for page and panel reads. Item mutations are validated by `Model\PanelItemOwnership::validate()` before forwarding to native customer actions, which initialize their own registry context. `Model\AddressOwnership::validate()` checks address existence and parent ownership before address form metadata or values are loaded. All these class names are relative to `Loki\AdminCustomer`.

The route contracts are:

- `loki_customer/index/form/id/<id>/tab/<tab>`: existing customer form route with an optional section selector. `account` remains the default; other selectors are `view`, `addresses`, `orders`, `cart`, `newsletter`, `wishlist` and `reviews`.
- `loki_customer/address/form/parent_id/<id>/entity_id/<addressId>`: existing address route, now rejecting missing addresses and addresses belonging to another customer.
- `loki_customer/panel/load/id/<id>/tab/<tab>`: new GET/POST endpoint in `Controller\Adminhtml\Panel\Load`. Reads independently enforce section access. Cart and wishlist deletion requests require POST, a valid form key and item ownership before forwarding to `customer/index/cart` or `customer/index/wishlist`.
- `loki_customer/newsletter/save`: new POST endpoint in `Controller\Adminhtml\Newsletter\Save`, using `Magento\Newsletter\Model\SubscriptionManagerInterface` with customer, website/store and read-only checks.

Login uses the native `loginascustomer_confirmation_popup` handle and `loginascustomer/login/login` endpoint rather than a replacement authentication implementation.

## Consequences

- **Backward compatibility:** existing listing, account and address route names remain available. Requests without `tab` still render the account form and address grid. Invalid or unauthorized section selectors return a denial rather than silently displaying the account form. Missing or mismatched address requests now redirect instead of loading independent address and parent identifiers.
- **Changed constructor signatures:** `Loki\AdminCustomer\Controller\Adminhtml\Index\Form::__construct(Context, CustomerRepositoryInterface, Registry)` becomes `__construct(Context, CustomerContext, TabPolicy)`. `Loki\AdminCustomer\Controller\Adminhtml\Address\Form::__construct(Context, CustomerRepositoryInterface)` gains a required `AddressOwnership` argument. Direct instantiators, subclasses forwarding constructor arguments and constructor-specific DI customizations must be updated. Both controllers retain `execute(): ResultInterface`.
- **Templates and layout:** `view/adminhtml/layout/loki_customer_index_form.xml` adds `loki_customer.navigation` and `loki_customer.panel` blocks. New templates are `view/adminhtml/templates/customer/navigation.phtml`, `panel.phtml` and `newsletter.phtml`. Account and address blocks are omitted from non-account sections as appropriate. Overrides that assume the account form is always present must account for the selected section.
- **Panel handles:** new files under `view/adminhtml/layout/` are `loki_customer_panel_view.xml`, `loki_customer_panel_orders.xml`, `loki_customer_panel_cart.xml`, `loki_customer_panel_cart_grid.xml`, `loki_customer_panel_newsletter.xml`, `loki_customer_panel_newsletter_grid.xml`, `loki_customer_panel_wishlist.xml` and `loki_customer_panel_reviews.xml`. Wishlist imports the native `customer_index_wishlist` handle. These isolated layouts do not automatically import third-party `customer_form` HTML-content contributions.
- **JavaScript:** `view/adminhtml/web/js/login.js` invokes the native login confirmation; `view/adminhtml/web/js/newsletter.js` normalizes checkbox values for the standalone subscription form. The page combines Loki forms with native RequireJS grid/dialog widgets; neither frontend system is replaced.
- **DI and interception:** `etc/adminhtml/di.xml` adds `loki_customer_panel_grid_url` on `Magento\Backend\Block\Widget\Grid` through `Plugin\PanelGridUrl::afterGetGridUrl()`, and `loki_customer_address_context` on `Loki\AdminComponents\UiComponent\FormDefinitionProvider` through `Plugin\AddressFormContext::beforeGet()` and `beforeGetData()`. The latter applies to `customer_address_form` loads through that shared provider, including callers outside the page controller; they must supply a consistent `parent_id`.
- **Configuration, schema and public API:** no configuration paths, database tables, columns, preferences, events or REST/GraphQL contracts are added or changed. The new endpoints are admin routes. Login availability reads the existing `login_as_customer/general/enabled` setting.
- **Behavior:** unavailable optional sections are omitted, and direct panel requests receive independent authorization checks. Native panel rendering failures produce a controlled message. Newsletter is saved separately from the account form. Section navigation is server-rendered rather than an in-place tab switch.

## Upgrade notes

Update controller subclasses and direct constructor calls for the dependency changes, and regenerate compiled DI when applicable. Review admin layout/template overrides for the new navigation and conditional account/address blocks.

Integrators adding customer HTML-content sections must extend the module-owned panel layouts or provide an explicit adapter; this change is not a general HTML-content renderer. Test native grid filtering and pagination, cart/wishlist mutation and product-configuration dialogs, multiwebsite newsletter subscriptions and Login as Customer after Magento or extension upgrades. Constructor compatibility and third-party layout contributions require review even though the original customer route names remain unchanged.

The customer page is not cacheable. Otherwise the shared scripts replace the form keys rendered into the section forms, and saving fails.
