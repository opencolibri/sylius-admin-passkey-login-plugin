<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Compiler;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\RegisteringFirewallAwareUserEntityRepository;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Webauthn\Bundle\Repository\CanGenerateUserEntity;
use Webauthn\Bundle\Repository\CanRegisterUserEntity;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;

/**
 * Keeps the registration features of the user repository configured in the WebAuthn bundle: the bundle checks them
 * with instanceof on the (decorated) service.
 */
final class UserEntityRepositoryDecoratorPass implements CompilerPassInterface
{
    public const DECORATOR_ID = 'opencolibri_sylius_admin_passkey_login.repository.firewall_aware_user_entity';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(self::DECORATOR_ID) || !$container->has(PublicKeyCredentialUserEntityRepositoryInterface::class)) {
            return;
        }

        $class = $container->getParameterBag()->resolveValue(
            $container->findDefinition(PublicKeyCredentialUserEntityRepositoryInterface::class)->getClass(),
        );

        if (is_string($class) && (is_a($class, CanRegisterUserEntity::class, true) || is_a($class, CanGenerateUserEntity::class, true))) {
            $container->getDefinition(self::DECORATOR_ID)->setClass(RegisteringFirewallAwareUserEntityRepository::class);
        }
    }
}
