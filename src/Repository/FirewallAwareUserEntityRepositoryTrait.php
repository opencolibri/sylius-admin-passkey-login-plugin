<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\AdminFirewallContextInterface;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;
use Webauthn\PublicKeyCredentialUserEntity;

/** @internal */
trait FirewallAwareUserEntityRepositoryTrait
{
    public function __construct(
        private readonly PublicKeyCredentialUserEntityRepositoryInterface $adminUserEntityRepository,
        private readonly PublicKeyCredentialUserEntityRepositoryInterface $decoratedRepository,
        private readonly AdminFirewallContextInterface $adminFirewallContext,
    ) {
    }

    public function findOneByUsername(string $username): ?PublicKeyCredentialUserEntity
    {
        return $this->getRepository()->findOneByUsername($username);
    }

    public function findOneByUserHandle(string $userHandle): ?PublicKeyCredentialUserEntity
    {
        return $this->getRepository()->findOneByUserHandle($userHandle);
    }

    private function getRepository(): PublicKeyCredentialUserEntityRepositoryInterface
    {
        return $this->adminFirewallContext->isAdminFirewall() ? $this->adminUserEntityRepository : $this->decoratedRepository;
    }
}
