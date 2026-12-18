<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;

/**
 * Decorates the user repository configured in the WebAuthn bundle: requests of the plugin's firewall use the admin
 * users, every other request the decorated repository.
 *
 * @see RegisteringFirewallAwareUserEntityRepository used when the decorated repository can register users
 */
final class FirewallAwareUserEntityRepository implements PublicKeyCredentialUserEntityRepositoryInterface
{
    use FirewallAwareUserEntityRepositoryTrait;
}
