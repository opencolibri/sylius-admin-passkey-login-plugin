# Sylius Admin Passkey Login Plugin

Lets Sylius administrators sign in with a **passkey** (WebAuthn / FIDO2) instead of a password -
using Touch ID, Face ID, Windows Hello, Android, a password manager or a FIDO2 security key
(plain U2F keys are not supported, since discoverable credentials are required).

Built on top of [`web-auth/webauthn-symfony-bundle`](https://github.com/web-auth/webauthn-framework).

## Features

- Admins can add and delete passkeys on the edit page of **their own** account. Other admins only see a notice.
- The administrators grid shows which admins have a passkey.
- The login page gets a **"Sign in with a passkey"** button. No username has to be typed
  (discoverable credentials).
- Admins can also edit the names of their passkeys.

The login with password still works as before.

## Requirements

| | Version |
|---|---|
| PHP | 8.4 or higher |
| Sylius | 2.0 - 2.3 with Symfony 7.4, Sylius 2.3 with Symfony 8 |
| Database | MySQL / MariaDB or PostgreSQL |

WebAuthn only works on **HTTPS** (or `localhost`). The browser has to support the WebAuthn JSON helpers
(Chrome/Edge 129+, Firefox 119+, Safari 18.4+); in older browsers the passkey UI is hidden.

## Demo

### Managing passkeys

![Managing passkeys on the own account](docs/sylius_passkey_setup.png)

### Signing in with a passkey

![Signing in with a passkey](docs/sylius_passkey_admin_login.png)

### Other admins' accounts

Only the currently logged-in admin can manage their own passkeys.

![Passkey section on another admin's account](docs/sylius_passkey_setup_other_admin.png)

## Installation

1. Require the plugin:

    ```bash
    composer require opencolibri/sylius-admin-passkey-login-plugin
    ```

2. Register the bundles in `config/bundles.php` (if Symfony Flex has not done it already):

    ```php
    return [
        // ...
        Webauthn\Bundle\WebauthnBundle::class => ['all' => true],
        OpenColibri\SyliusAdminPasskeyLoginPlugin\OpenColibriSyliusAdminPasskeyLoginPlugin::class => ['all' => true],
    ];
    ```

    If Symfony Flex executed the contrib recipe of `web-auth/webauthn-symfony-bundle`, it created:

    - `config/packages/webauthn.yaml` with the dummy repositories `DummyPublicKeyCredentialSourceRepository` and
      `DummyPublicKeyCredentialUserEntityRepository`. It can stay: the plugin decorates whatever repositories are
      configured there and handles the admin passkeys itself (see "Using the WebAuthn bundle elsewhere").
    - `config/routes/webauthn_routes.yaml`. It can be deleted: the plugin routes already import the WebAuthn routes.
      Keeping it does no harm, both imports register the same routes.
    - The variables `RELYING_PARTY_ID` and `RELYING_PARTY_NAME` in `.env`. The plugin does not use them.

3. Import the plugin configuration in `config/packages/opencolibri_sylius_admin_passkey_login.yaml`:

    ```yaml
    imports:
        - { resource: "@OpenColibriSyliusAdminPasskeyLoginPlugin/config/config.yaml" }
    ```

4. Import the routes in `config/routes/opencolibri_sylius_admin_passkey_login.yaml`:

    ```yaml
    opencolibri_sylius_admin_passkey_login_admin:
        resource: "@OpenColibriSyliusAdminPasskeyLoginPlugin/config/routes/admin.yaml"
    ```

5. Enable the passkey login in the `admin` firewall in `config/packages/security.yaml`:

    ```yaml
    security:
        firewalls:
            admin:
                # ... existing configuration (form_login, remember_me, ...)
                webauthn:
                    authentication:
                        profile: opencolibri_admin_passkey
                        routes:
                            options_path: '/%sylius_admin.path_name%/login/passkey/options'
                            result_path: '/%sylius_admin.path_name%/login/passkey'
                    success_handler: opencolibri_sylius_admin_passkey_login.security.passkey_authentication_success_handler
    ```

    Both paths are below `/admin/login`, which Sylius already allows for anonymous users.
    The block has to be added to your own `security.yaml`: Symfony only accepts new firewall settings
    from the file that defines the firewalls, so the plugin cannot ship it.
    Without this block, passkeys can still be managed, but the login page shows no passkey button.

6. Run the migrations (MySQL/MariaDB and PostgreSQL are supported):

    ```bash
    bin/console doctrine:migrations:migrate
    ```

7. Register the Stimulus controllers of the plugin and rebuild the assets. With Symfony Flex, `composer require`
   already added them to `package.json` and `assets/controllers.json` (the plugin has the `symfony-ux` keyword).
   Without Flex, add the package to `package.json`:

    ```json
    {
        "dependencies": {
            "@opencolibri/sylius-admin-passkey-login-plugin": "file:vendor/opencolibri/sylius-admin-passkey-login-plugin/assets"
        }
    }
    ```

    and the controllers to `assets/admin/controllers.json`:

    ```json
    {
        "controllers": {
            "@opencolibri/sylius-admin-passkey-login-plugin": {
                "passkey-login": { "enabled": true, "fetch": "lazy" },
                "passkey-management": { "enabled": true, "fetch": "lazy" }
            }
        }
    }
    ```

    With Flex, `assets/admin/controllers.json` matters in two cases:

    - Sylius-Standard 2.0 has no `assets/controllers.json`, so Flex only updates `package.json`. Add the controllers to
      `assets/admin/controllers.json` as above, and start Stimulus in the admin entry point, which 2.0 does not do:

        ```js
        // assets/admin/bootstrap.js
        import { startStimulusApp } from '@symfony/stimulus-bridge';

        export const app = startStimulusApp();
        ```

        ```js
        // assets/admin/entrypoint.js
        import './bootstrap.js';
        ```

    - Sylius-Standard 2.1 and later merges `assets/controllers.json` into both the admin and the shop build, so the shop
      build gets two lazy chunks it never loads. This is harmless; to avoid it, add the controllers to
      `assets/admin/controllers.json` as above, which takes precedence in the admin build, and disable them in
      `assets/controllers.json`:

        ```json
        "@opencolibri/sylius-admin-passkey-login-plugin": {
            "passkey-login": { "enabled": false, "fetch": "lazy" },
            "passkey-management": { "enabled": false, "fetch": "lazy" }
        }
        ```

        Do not remove the entry from `assets/controllers.json`: Flex adds it back, enabled, the next time it
        synchronizes the file (e.g. on `composer update`).

    Then rebuild the assets:

    ```bash
    yarn install --force
    yarn build
    ```

    If you imported `assets/admin/entrypoint` of an earlier version in your admin entry point, remove that import.

8. Clear the cache:

    ```bash
    bin/console cache:clear
    ```

## Configuration

### Plugin options

All options are optional; these are the defaults:

```yaml
# config/packages/opencolibri_sylius_admin_passkey_login.yaml
opencolibri_sylius_admin_passkey_login:
    # Firewall with the passkey login (the "webauthn" block of step 5 of the installation). It must match the
    # name of that firewall: its requests use the admin passkeys, and it builds the URLs of the login button.
    # The firewall itself is configured in your security.yaml.
    firewall: admin
    # Name of the WebAuthn profiles and of the registration controller configured by the plugin.
    profile: opencolibri_admin_passkey
    # Secret of the WebAuthn user handles, see "User handle secret" below.
    user_handle_secret: '%kernel.secret%'
    routes:
        # Redirect after a passkey login, when no target path is stored in the session.
        default_target: sylius_admin_dashboard
        # Page with the passkeys of an admin user (receives "id"): redirect after renaming,
        # back button and breadcrumb of the rename page.
        admin_user_update: sylius_admin_admin_user_update
```

The `routes` options cover only these two places. The other links of the plugin pages, such as the dashboard and the
admin users list in the breadcrumb of the rename page, use the Sylius routes; override the templates through their
Twig hooks to change them.

If you change `profile`, use the same name in the `webauthn.authentication.profile` option of your firewall and in
the WebAuthn overrides below. The registration routes are named after it
(`webauthn.controller.creation.request.<profile>`, `webauthn.controller.creation.response.<profile>`). The profile is needed at compile time, so it cannot be set through
an environment variable (`%env()%`).

The options are available as container parameters (`opencolibri_sylius_admin_passkey_login.firewall`, `….profile`,
`….routes.default_target`, `….routes.admin_user_update`). Templates get the URLs through the Twig functions
`opencolibri_admin_passkey_login_urls()`, `opencolibri_admin_passkey_registration_urls()` and
`opencolibri_admin_passkey_admin_user_path(admin_user)`.

### User handle secret

The WebAuthn user handle of an admin is an HMAC-SHA256 of the admin id, keyed with `user_handle_secret`. By default
this is `%kernel.secret%`, i.e. `APP_SECRET`. Changing the secret changes the user handle of every admin:

- Existing passkeys still sign in: the plugin finds their owner through the stored credential.
- But the registration no longer recognizes them (the existing passkeys are not excluded any more), so an authenticator
  may create a second passkey for the same admin, and the device then lists both.

To rotate `APP_SECRET` without this, pin the user handle secret to the current value first, for example through
an environment variable:

```yaml
opencolibri_sylius_admin_passkey_login:
    user_handle_secret: '%env(PASSKEY_USER_HANDLE_SECRET)%'
```

```dotenv
# .env.local: the current value of APP_SECRET, kept when APP_SECRET changes
PASSKEY_USER_HANDLE_SECRET=…
```

Treat it like any other secret: it must not leak (the user handle would identify the admin across sites).

### WebAuthn bundle

The plugin pre-configures the WebAuthn bundle with its own profile `opencolibri_admin_passkey`.
All defaults are defined in the plugin's [`config/packages/webauthn.yaml`](config/packages/webauthn.yaml).
Single values can be overridden in your application's `config/packages/webauthn.yaml`, for example the relying party ID
(by default the browser uses the domain of the admin panel):

```yaml
webauthn:
    creation_profiles:
        opencolibri_admin_passkey:
            rp:
                id: 'shop.example.com'
    request_profiles:
        opencolibri_admin_passkey:
            rp_id: 'shop.example.com'
```

The name shown by the browser defaults to `Sylius Administration` and can be changed with
`creation_profiles.opencolibri_admin_passkey.rp.name`. This option is deprecated since `web-auth/webauthn-lib` 5.3 and
will be removed in 6.0. If you set it to `''`, you also have to set `rp.id`: the bundle then uses the ID as name,
otherwise the browser rejects the registration.

Lists are merged, not replaced: values added to `public_key_credential_parameters` are appended to the default
algorithms, so ES256 and RS256 cannot be removed this way.

Defaults: discoverable credentials (`resident_key: required`), user verification required
(fingerprint, face or PIN), no attestation, algorithms ES256 and RS256.

### Using the WebAuthn bundle elsewhere

The WebAuthn bundle has one credential repository and one user repository for the whole application
(`webauthn.credential_repository`, `webauthn.user_repository`). The plugin does not set these options. It decorates the
configured repositories instead:

- requests of the plugin's firewall (option `firewall`, by default `admin`) use the admin passkeys and the admin users;
- every other request (customer passkeys, two-factor authentication, …) and code running without request use the
  configured repositories, unchanged.

So a shop that uses WebAuthn for something else keeps its own configuration:

```yaml
webauthn:
    credential_repository: App\Repository\CustomerPasskeyRepository
    user_repository: App\Repository\CustomerPasskeyUserRepository
```

The option `firewall` has to match the name of the firewall with the passkey login. With another name, the requests of
the admin firewall reach the configured repositories (by default the bundle's dummy repositories, which throw), and the
passkey login fails.

If the configured user repository can register users (`CanRegisterUserEntity`, `CanGenerateUserEntity`), the decorator
keeps these features for the other firewalls. Admin users are never registered through the WebAuthn bundle.

The decorators always advertise saving credentials (`CanSaveCredentialRecord`) and, when the configured user repository
supports one of the registration features, both of them. A configured repository that lacks a feature therefore fails
when the feature is used (`UnsupportedFeatureException`), not at the bundle's earlier check: the attestation is verified
before saving fails, and `RequestBodyUserEntityGuesser` reports an unsupported feature instead of a missing user.

The listener that loads the passkey owner (`PasskeyUserLoaderListener`) only acts on the plugin's firewall too.
Profiles and controllers of your own (`creation_profiles`, `request_profiles`, `controllers`) can be added next to the
plugin's profile `opencolibri_admin_passkey`.

### Using with two-factor authentication

The plugin can be installed side by side with two-factor authentication based on
[scheb/2fa](https://github.com/scheb/2fa), such as [bitexpert/sylius-2fa](https://github.com/bitExpert/sylius-2fa).
Install both plugins as documented; the `admin` firewall then has a `webauthn` and a `two_factor` block.

By default, an admin with two-factor authentication enabled:

- has to enter the second factor after signing in with the password;
- is signed in directly with a passkey, **without the second factor**. A passkey is already a strong,
  phishing-resistant factor, and the plugin requires user verification by default (fingerprint, face or PIN).

This is because scheb/2fa only asks for the second factor for the token classes listed in
`scheb_two_factor.security_tokens`, and a passkey login creates a `WebauthnToken`, which is not one of them. To require
the second factor after a passkey login too, add it. The list replaces the default one, so keep the two default classes:

```yaml
# config/packages/scheb_2fa.yaml
scheb_two_factor:
    security_tokens:
        - Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken
        - Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken
        - Webauthn\Bundle\Security\Authentication\Token\WebauthnToken
```

`PasskeyLoginEvent` is then dispatched once the passkey is accepted, before the second factor is entered.

### Decorating services

The services of the plugin are `final`, but every dependency is typed on an interface, so they can be
decorated:

| Interface | Service id |
|---|---|
| `Repository\AdminPasskeyRepositoryInterface` | `opencolibri_sylius_admin_passkey_login.repository.admin_passkey` |
| `Factory\AdminPasskeyFactoryInterface` | `opencolibri_sylius_admin_passkey_login.factory.admin_passkey` |
| `Checker\AdminPasskeyCheckerInterface` | `opencolibri_sylius_admin_passkey_login.checker.admin_passkey` |
| `Security\UserHandleGeneratorInterface` | `opencolibri_sylius_admin_passkey_login.security.user_handle_generator` |

The interfaces are registered as autowiring aliases. Passkeys are exposed as `Entity\AdminPasskeyInterface`.
Every other service of the plugin is registered as `opencolibri_sylius_admin_passkey_login.<type>.<name>` with an
alias for its class (e.g. `….controller.delete_passkey`, `….twig.extension.admin_passkey`,
`….grid.mutator.admin_user`).

```php
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker\AdminPasskeyCheckerInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

#[AsDecorator('opencolibri_sylius_admin_passkey_login.checker.admin_passkey')]
final class CustomAdminPasskeyChecker implements AdminPasskeyCheckerInterface
{
    public function __construct(
        #[AutowireDecorated] private readonly AdminPasskeyCheckerInterface $inner,
    ) {
    }

    public function hasPasskey(AdminUserInterface $adminUser): bool
    {
        return $this->inner->hasPasskey($adminUser);
    }
}
```

### Extending the passkey model

`AdminPasskey` is a Sylius resource (`opencolibri_sylius_admin_passkey_login.admin_passkey`), mapped as a
mapped superclass. To add columns or relations, extend it in your application:

```php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey as BaseAdminPasskey;

#[ORM\Entity]
#[ORM\Table(name: 'opencolibri_admin_passkey')]
class AdminPasskey extends BaseAdminPasskey
{
    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $deviceType = null;
}
```

```yaml
# config/packages/opencolibri_sylius_admin_passkey_login.yaml
opencolibri_sylius_admin_passkey_login:
    resources:
        admin_passkey:
            classes:
                model: App\Entity\AdminPasskey
```

Then generate a migration (`bin/console doctrine:migrations:diff`). The table name has to be repeated on the
entity. The factory creates passkeys with `new $model($adminUser, $credentialRecord, $createdAt)`, so a constructor
of your model must keep these arguments.

The `repository` and `factory` classes can be replaced the same way. A repository has to implement
`Repository\AdminPasskeyRepositoryInterface` (the default one extends Sylius' `EntityRepository`), a factory
`Factory\AdminPasskeyFactoryInterface`. The factory does not implement Sylius' `FactoryInterface`: a passkey needs
its owner and its credential record, so there is no `createNew()`, and generic Sylius code expecting a
`FactoryInterface` from `….factory.admin_passkey` will not work with it. The resource services are
`opencolibri_sylius_admin_passkey_login.repository.admin_passkey`, `….factory.admin_passkey` and
`….manager.admin_passkey`; the model class is available as the parameter
`opencolibri_sylius_admin_passkey_login.model.admin_passkey.class`.

The WebAuthn bundle does not use the Doctrine repository directly but
`opencolibri_sylius_admin_passkey_login.repository.admin_passkey_credential_record`, which converts between
passkeys and WebAuthn credential records.

### Customizing the passkey section

The passkey section of the admin user page is the hookable `passkey_setup` in
`sylius_admin.admin_user.update.content.form.sections#right`. Its parts are Twig hooks, so single parts can be
replaced, disabled or extended without overriding the whole template (`P` stands for
`sylius_admin.admin_user.update.content.form.sections.passkey_setup`):

| Hook | Hookables (priority) | Context |
|---|---|---|
| `P` | `intro` (300), `list` (200), `add_form` (100) | `resource`, `passkeys`, `is_own_account` |
| `P.list.header` | `name` (300), `created_at` (200), `last_used_at` (100), `actions` (0) | |
| `P.list.row` | `name` (300), `created_at` (200), `last_used_at` (100), `actions` (0) | `passkey` |
| `P.list.row.actions` | `rename` (100), `delete` (0) | `passkey` |

The card around the section (title "Passkeys", the notice for other admins) and the error message element stay in
`form/sections/passkey_setup.html.twig` on purpose: they are the frame and the JavaScript plumbing of the section, not
parts to rearrange. To change them, override that template.

The section is driven by the Stimulus controller `opencolibri/admin-passkey-management` (see "JavaScript" below).
A replacement of a hookable has to keep its targets and actions (`C` stands for `'opencolibri/admin-passkey-management'`):

| Hookable | Required Stimulus helpers |
|---|---|
| `add_form` | name input: `stimulus_target(C, 'name')` and `stimulus_action(C, 'addOnEnter', 'keydown.enter')`; add button: `stimulus_target(C, 'add')` and `stimulus_action(C, 'add')` |
| `P.list.row.actions` `delete` | `stimulus_action(C, 'delete', 'click', {url: …, csrfToken: …, confirm: …})` |

Disabling `add_form` or `delete` simply removes the action. Without the name input, new passkeys stay unnamed.

For example, an additional column:

```yaml
sylius_twig_hooks:
    hooks:
        'sylius_admin.admin_user.update.content.form.sections.passkey_setup.list.header':
            device:
                template: 'admin/passkey/header/device.html.twig' # <th>…</th>
                priority: 150
        'sylius_admin.admin_user.update.content.form.sections.passkey_setup.list.row':
            device:
                template: 'admin/passkey/row/device.html.twig' # <td>{{ hookable_metadata.context.passkey… }}</td>
                priority: 150
```

### JavaScript

The admin JavaScript consists of two lazy Stimulus controllers, declared in
[`assets/package.json`](assets/package.json):

| Controller | Element | Targets | Actions |
|---|---|---|---|
| `opencolibri--admin-passkey-login` | login button block | `button`, `error` | `login` |
| `opencolibri--admin-passkey-management` | passkey section | `name`, `add`, `error` | `add`, `addOnEnter`, `delete` (params `url`, `csrfToken`, `confirm`) |

URLs and messages are passed as values (`optionsUrl`, `resultUrl`, `message…`). The login block is hidden until the
controller has checked that the browser supports passkeys.

To change the behavior, disable a controller in your `controllers.json` (`"enabled": false`) and register your own
controller under the same name, for example one extending the plugin's controller. The `require.context()` of
`assets/admin/bootstrap.js` derives the name from the path: the `opencolibri/` subfolder gives the `opencolibri--` prefix,
and underscores become dashes.

```js
// assets/admin/controllers/opencolibri/admin_passkey_management_controller.js,
// registered as "opencolibri--admin-passkey-management"
import PasskeyManagementController from '@opencolibri/sylius-admin-passkey-login-plugin/admin/controllers/passkey_management_controller';

export default class extends PasskeyManagementController {
    errorMessageFor(error) {
        return `${super.errorMessageFor(error)} (${error.name})`;
    }
}
```

### Events

The plugin dispatches these events (namespace `OpenColibri\SyliusAdminPasskeyLoginPlugin\Event`), e.g. for an audit log
or a "new passkey added to your account" e-mail:

| Event | When |
|---|---|
| `PasskeyAddedEvent` | after an admin registered a passkey and named it |
| `PasskeyRenamedEvent` | after a passkey was renamed (`getPreviousName()`); not when the name stays the same |
| `PasskeyDeletedEvent` | after a passkey was deleted (`getPasskeyId()`: Doctrine resets the id of the removed passkey) |
| `PasskeyLoginEvent` | after an admin signed in with a passkey on the plugin's firewall |

All events extend `AdminPasskeyEvent` and provide `getPasskey()`, `getAdminUser()` (the owner of the passkey) and
`getRequest()` (`null` if the event is dispatched outside of an HTTP request). The events are dispatched under their own
class name, so listen to each class you need: a listener on `AdminPasskeyEvent` receives nothing.

Deleting an admin user removes their passkeys through the database (`ON DELETE CASCADE`), without a
`PasskeyDeletedEvent`. For an audit log, also listen to the removal of admin users (e.g. the Sylius resource event
`sylius.admin_user.post_delete`).

```php
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyAddedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class NotifyAboutNewPasskey
{
    public function __invoke(PasskeyAddedEvent $event): void
    {
        // e.g. send an e-mail to $event->getAdminUser()->getEmail()
    }
}
```

### Who can manage passkeys

The voter `Security\Voter\AdminPasskeyVoter` grants the attribute `OPENCOLIBRI_ADMIN_PASSKEY_MANAGE`
(`AdminPasskeyVoter::MANAGE`) to the owner: on an admin user (list, rename and delete their passkeys) and on a
passkey (rename and delete it). The controllers, the creation success handler and the passkey section of the admin user
page check this attribute.

To let more admins manage passkeys, for example super admins revoking a lost passkey, add your own voter. With the
default `affirmative` strategy, one granting voter is enough:

```php
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\Voter\AdminPasskeyVoter;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class SuperAdminPasskeyVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return AdminPasskeyVoter::MANAGE === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return in_array('ROLE_SUPER_ADMIN', $token->getRoleNames(), true);
    }
}
```

Adding a passkey is not part of this rule: a passkey is always registered for the logged-in admin, so the add form
is only shown on the own account.

## Security notes

- A passkey is always attached to the **logged-in** admin; the registration endpoints never take a user
  from the request.
- The passkey login always signs in the owner of the passkey; the user is never looked up by username or email.
- Deleting a passkey requires a CSRF token. Renaming or deleting a passkey that the admin may not manage
  (security attribute `OPENCOLIBRI_ADMIN_PASSKEY_MANAGE`, see below) is answered with `404`.
- The login response does not reveal whether an account exists or has a passkey; unknown usernames get
  fake, stable credential IDs from the WebAuthn bundle.
- Disabled admins cannot sign in with a passkey (the firewall user checker applies).
- Cloned authenticators are detected through the signature counter where the authenticator supports it.

## Development

The repository contains a Sylius test application. With [DDEV](https://ddev.com):

```bash
ddev start
ddev bootstrap
```

Checks:

```bash
ddev exec vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/ecs check
```

The test suites:

- `unit`: no database or kernel.
- `integration`: boots the test application and checks the services, routes, firewall and Twig hooks.
  `CustomAdminPasskeyModelTest` replaces the passkey model, in the environment `test_custom_model`: it needs a database
  server and a user allowed to create databases, and recreates its own database (suffix `_custom_model`) on each run.
- `functional`: needs the database of the test application. It drives the admin pages and the passkey endpoints,
  and registers and signs in with a passkey through the WebAuthn endpoints, using a software authenticator
  (`tests/Functional/WebAuthn/VirtualAuthenticator.php`) instead of a browser.

### Naming conventions

The plugin uses two prefixes. Which one applies depends on what the identifier names.

**Long prefix `opencolibri_sylius_admin_passkey_login`**: the name of the plugin. Used for the parts of the plugin
that live in the shared registries of Symfony and Sylius, where every bundle adds entries and the name has to say
which bundle owns them:

| What | Pattern | Example |
|---|---|---|
| Extension alias (configuration root) | `<prefix>` | `opencolibri_sylius_admin_passkey_login:` |
| Service IDs | `<prefix>.<type>.<name>` | `opencolibri_sylius_admin_passkey_login.security.passkey_authentication_success_handler` |
| Sylius resources | `<prefix>.<resource>` | `opencolibri_sylius_admin_passkey_login.admin_passkey` |
| Route names | `<prefix>_<section>_<resource>_<action>` | `opencolibri_sylius_admin_passkey_login_admin_passkey_delete` |
| Route imports | `<prefix>_<section>` | `opencolibri_sylius_admin_passkey_login_admin` |
| Translation keys | `<prefix>.ui.*` (`messages`), `<prefix>.*` (`flashes`) | `opencolibri_sylius_admin_passkey_login.ui.add_passkey` |
| Twig hooks | `<prefix>.<section>.<resource>.<action>.…` | `opencolibri_sylius_admin_passkey_login.admin.passkey.rename.content.header` |

**Short prefix `opencolibri_admin_passkey`**: the name of the resource the plugin adds, an admin's passkey. Used for
identifiers that name this resource or something derived from it:

| What | Example |
|---|---|
| Database table and indexes | `opencolibri_admin_passkey`, `opencolibri_admin_passkey_user_handle_idx` |
| WebAuthn profile (also used in the WebAuthn route names) | `opencolibri_admin_passkey` |
| CSRF token IDs | `opencolibri_admin_passkey_delete_<id>` |
| Form block prefixes | `opencolibri_admin_passkey_rename` |
| Security attributes (upper case) | `OPENCOLIBRI_ADMIN_PASSKEY_MANAGE` |
| Twig functions | `opencolibri_admin_passkeys()`, `opencolibri_admin_passkey_exists()`, `opencolibri_admin_passkey_login_urls()` |
| Stimulus controllers (kebab-case) | `opencolibri--admin-passkey-login`, `opencolibri--admin-passkey-management` |

When in doubt: does the identifier name a part of the plugin (a service, a route, a message, a hook)? Then use the long
prefix. Does it name the admin passkey or something derived from it (a table, a profile, a token, a form, a template
function, an HTML attribute)? Then use the short prefix.

Some names do not follow either rule:

- Values, targets and actions of the Stimulus controllers follow Stimulus' own naming
  (`data-opencolibri--admin-passkey-management-target="add"`); the templates generate them with
  `stimulus_controller()`, `stimulus_target()` and `stimulus_action()`. The npm package is named after the Composer
  package (`@opencolibri/sylius-admin-passkey-login-plugin`).
- Hookables that the plugin adds to hooks of Sylius are named after what they render, without prefix
  (`passkey_login`, `passkey_setup`), like the hookables of Sylius itself. Hooks rendered inside such a hookable use
  relative names, so they are nested under the Sylius hook
  (`sylius_admin.admin_user.update.content.form.sections.passkey_setup.list.row`). The long prefix is used for the
  hooks of the plugin's own pages.
- Names derived by Symfony from the class names use the `OpenColibri` spelling: the PHP namespace
  `OpenColibri\SyliusAdminPasskeyLoginPlugin` and the Twig namespace `@OpenColibriSyliusAdminPasskeyLoginPlugin`.
  Do not use these spellings for new identifiers. The extension alias would be derived as
  `open_colibri_sylius_admin_passkey_login`, so the plugin sets it explicitly to the long prefix.

## License

The SyliusAdminPasskeyLogin Plugin is released under the MIT License. For more information see the license file: [LICENSE](LICENSE).
