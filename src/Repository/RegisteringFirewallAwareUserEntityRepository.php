<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use Webauthn\Bundle\Repository\CanGenerateUserEntity;
use Webauthn\Bundle\Repository\CanRegisterUserEntity;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;
use Webauthn\Exception\UnsupportedFeatureException;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * Same as FirewallAwareUserEntityRepository, for a decorated repository that can register or generate users
 * (e.g. customers signing up with a passkey). Admin users are never registered by the WebAuthn bundle.
 */
final class RegisteringFirewallAwareUserEntityRepository implements PublicKeyCredentialUserEntityRepositoryInterface, CanRegisterUserEntity, CanGenerateUserEntity
{
    use FirewallAwareUserEntityRepositoryTrait;

    public function saveUserEntity(PublicKeyCredentialUserEntity $userEntity): void
    {
        $repository = $this->getRepository();
        if (!$repository instanceof CanRegisterUserEntity) {
            throw UnsupportedFeatureException::create('The user entity repository does not support registration.');
        }

        $repository->saveUserEntity($userEntity);
    }

    public function generateUserEntity(?string $username, ?string $displayName): PublicKeyCredentialUserEntity
    {
        $repository = $this->getRepository();
        if (!$repository instanceof CanGenerateUserEntity) {
            throw UnsupportedFeatureException::create('The user entity repository cannot generate user entities.');
        }

        return $repository->generateUserEntity($username, $displayName);
    }
}
