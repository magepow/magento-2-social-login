# Magento 2 Social Login

Magepow Social Login lets customers sign in to a Magento 2 storefront with an
account from a supported social network. The module uses
[Hybridauth 3](https://github.com/hybridauth/hybridauth) for the OAuth 2.0 and
OpenID Connect flows and stores the provider identity next to the Magento
customer account.

[![Latest Stable Version](https://poser.pugx.org/magepow/social-login/v/stable)](https://packagist.org/packages/magepow/social-login)
[![Total Downloads](https://poser.pugx.org/magepow/social-login/downloads)](https://packagist.org/packages/magepow/social-login)
[![Daily Downloads](https://poser.pugx.org/magepow/social-login/d/daily)](https://packagist.org/packages/magepow/social-login)

## Features

- Sign in and account creation from the customer login and customer create
  pages.
- Supported providers: Facebook, Google, Microsoft, LinkedIn, X, GitHub,
  Discord and Reddit.
- Automatic account creation for new customers, with an optional welcome email
  that contains a password setup link.
- Account linking by email only when the provider returns a verified email
  address.
- Optional placeholder email addresses for providers that never expose an
  email address, such as Reddit.
- Provider buttons sorted by a configurable sort order.
- Configurable Facebook Graph API version and Microsoft tenant.
- Provider tokens and OAuth state are stored in the Magento customer session,
  not in the native PHP session.
- CSP safe redirect handling: Hybridauth redirects are converted into Magento
  redirect results instead of calling `header()` and `exit()`.

## Requirements

- Magento 2.4.9 or later.
- PHP 8.3 or later.
- `hybridauth/hybridauth` 3.13 or later.

## Installation

Install the package with Composer:

```bash
composer require magepow/social-login
bin/magento module:enable Magepow_SocialLogin
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

When the module is copied to `app/code/Magepow/SocialLogin` manually, add the
Hybridauth dependency to the Magento project before running the Magento
commands:

```bash
composer require hybridauth/hybridauth:^3.13
```

## Configuration

Open **Stores > Configuration > Magepow > Social Login** in the Magento admin.

The **General** group controls module wide behavior:

| Setting | Description |
| --- | --- |
| Enable | Turns the storefront buttons on or off. |
| Show social login buttons on | Selects the customer login page, the customer create page, or both. |
| Create customer accounts automatically | When disabled, only existing customers can sign in. |
| Send welcome email with password setup link | Sends the Magento new account email after the account is created. |
| Allow accounts without an email address | Generates a non routable placeholder address for providers that do not share an email. |

Each provider group contains the client credentials, an optional sort order and
a read only callback URL. Register the callback URL shown in the admin at the
provider:

| Provider | Callback URL |
| --- | --- |
| Facebook | `https://store.example.com/sociallogin/social/login?type=facebook` |
| Google | `https://store.example.com/sociallogin/social/login?type=google` |
| Microsoft | `https://store.example.com/sociallogin/social/login?type=microsoft` |
| LinkedIn | `https://store.example.com/sociallogin/social/login?type=linkedin` |
| X | `https://store.example.com/sociallogin/social/login?type=twitter` |
| GitHub | `https://store.example.com/sociallogin/social/login?type=github` |
| Discord | `https://store.example.com/sociallogin/social/login?type=discord` |
| Reddit | `https://store.example.com/sociallogin/social/login?type=reddit` |

The X provider keeps the `twitter` configuration code for backward
compatibility with existing installations.

### Provider notes

- **Facebook** uses the Graph API version configured in the admin. Update the
  version when Meta retires the current Graph API version.
- **Microsoft** uses the Microsoft identity platform. The tenant may be
  `common`, `organizations`, `consumers`, a tenant ID, or a verified domain.
- **X** uses OAuth 2.0 with PKCE and requests the `users.email` scope. Email
  delivery depends on the access level of the X application.
- **Reddit** never returns an email address. Enable placeholder email addresses
  to create accounts from Reddit profiles.
- **GitHub** requests the `user:email` scope and uses the primary verified
  email address.

## Security model

- A provider identity is matched to a customer by the stored provider
  identifier before any email lookup happens.
- An existing customer is linked to a provider automatically only when the
  provider returns a verified email address. Otherwise the customer must sign
  in with the existing password first.
- Placeholder email addresses use the reserved `example.com` domain and cannot
  receive mail.
- Provider application secrets use Magento's encrypted configuration backend.
  The `Setup/Patch/Data/EncryptProviderSecrets` patch encrypts values that were
  stored in plain text by earlier versions.
- Provider error details are written to the Magento log. Customers only see a
  generic message.
- The callback URL is generated from the store base URL, so the module works in
  the storefront and in the admin configuration scope.

## Architecture

| Path | Responsibility |
| --- | --- |
| `Model/Config.php` | Typed access to the module configuration. |
| `Model/Provider/Registry.php` | Supported providers, adapter classes and scopes. |
| `Model/Provider/Authenticator.php` | Builds the Hybridauth configuration and authenticates the customer. |
| `Model/Hybridauth/Factory.php` | Creates Hybridauth instances and installs the redirect handler. |
| `Model/Hybridauth/SessionStorage.php` | Hybridauth storage backed by the Magento customer session. |
| `Model/Customer/AccountManager.php` | Resolves a provider profile to a Magento customer. |
| `Model/ResourceModel/Social.php` | Stores and looks up provider identities. |
| `Controller/Social/Login.php` | Handles the authorization start and callback requests. |
| `ViewModel/SocialButtons.php` | Provides the storefront buttons. |

## Database

The module creates the `magepow_social_login` table with a declarative schema
(`etc/db_schema.xml`). The table stores the provider identifier, the provider
code, the customer identifier, the creation date and the welcome email flag.
A foreign key removes the relation when the customer is deleted.

## Testing

Run the unit tests from the Magento root directory:

```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist app/code/Magepow/SocialLogin/Test/Unit
```

Run the static checks:

```bash
vendor/bin/phpcs --standard=Magento2 app/code/Magepow/SocialLogin
vendor/bin/phpmd app/code/Magepow/SocialLogin text dev/tests/static/testsuite/Magento/Test/Php/_files/phpmd/ruleset.xml
```

The unit tests cover the provider registry, the configuration reader, the
Hybridauth session storage, the provider authenticator, the customer account
resolver, the social login button view model, the secret encryption patch and
the login controller error paths. They do not contact a social network. The
tests require the `hybridauth/hybridauth` package to be installed in the
Magento project.

## Limitations

- Social login requires HTTPS in production so that provider callbacks and
  secure cookies work correctly.
- Email based account linking depends on the verification data returned by the
  provider.
- Accounts created with a placeholder email address cannot receive store
  emails until the customer adds a real address.

## Support

- Documentation: https://docs.magepow.com
- Support: https://magepow.com/contact

## License

MIT. See [LICENSE](LICENSE).
