| Field | Value |
| --- | --- |
| Version | 2.1.0 |
| Last updated | 2026-12-16 |
| Owner | Magepow |

# Changelog

All notable changes to the Magepow Social Login module are documented in this
file.

## 2.1.0 - 2026-12-16

- Added service contracts under `Api/` for configuration, the provider
  registry, authentication, customer account resolution and social identity
  storage, bound through `etc/di.xml` and `etc/frontend/di.xml`.
- Prefixed configuration paths, ACL resources, layout block names, events and
  browser events with the module name. Added the `MigrateConfigPaths` data
  patch to move legacy `sociallogin/` configuration values to
  `magepow_sociallogin/`.
- Renamed the redirect event to `magepow_sociallogin_get_login_redirect`.
- Refactored the login controller into `LoginRedirectResolver`,
  `LoginResponseRenderer` and `LoginService`, and replaced the deprecated block
  escaper call with an injected `Escaper`.
- Replaced the `window.socialCallback` global with the
  `magepow:social-login:success` browser event and a namespaced RequireJS
  module key.
- Serialized the button `data-mage-init` configuration through
  `SerializerInterface` and prefixed the module CSS classes with
  `magepow-social-login`.
- Updated constructor injection to promoted readonly properties, refreshed
  `composer.json` (package `magepow/module-social-login`, `ext-mbstring`),
  documentation, translation strings and unit tests, and added
  `Setup/Uninstall`.
- Added unit tests for the redirect resolver, popup response renderer, login
  service and configuration path migration patch.

## 2.0.0 - 2026-12-03

- Rewrote the module against the Magento 2 extension standards with
  `declare(strict_types=1)`, constructor dependency injection and typed
  configuration accessors.
- Removed the legacy `InstallSchema` and added a declarative `db_schema.xml`
  for the `magepow_social_login` table, including a customer foreign key and
  lookup indexes.
- Fixed the login controller so that the provider code is read from the `type`
  request parameter instead of being overwritten by the `hauth_done` flag.
- Replaced the Hybridauth native session storage with a Magento customer
  session storage implementation.
- Replaced Hybridauth `header()` and `exit()` redirects with a redirect
  exception that the controller converts into a Magento redirect result.
- Added Microsoft, GitHub and Discord providers and moved X to the Hybridauth
  X adapter while keeping the `twitter` configuration code.
- Added a configurable Facebook Graph API version and a configurable Microsoft
  tenant.
- Added verified email checks before an existing customer is linked to a social
  identity.
- Added optional placeholder email addresses for providers that do not return
  an email address.
- Added an optional welcome email with a password setup link for automatically
  created customers.
- Replaced the `Block\Social` block and the `Helper` classes with a view model
  and dedicated services.
- Removed the unused popup, "request more information" and checkout mapping
  code that referenced configuration and controllers that no longer exist.
- Escaped every storefront output and moved the button styles to a scoped LESS
  file.
- Added `i18n/en_US.csv`, `LICENSE`, this changelog and unit tests.
- Added a `Setup/Patch/Data` patch that encrypts provider secrets stored in
  plain text by earlier versions.

### Security

- Provider errors are logged and no longer rendered to the customer.
- Account linking by email requires a verified email address.
- Provider application secrets use the encrypted configuration backend model.
- Redirect URLs are validated against the current store host.
