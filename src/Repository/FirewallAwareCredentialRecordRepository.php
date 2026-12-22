<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\AdminFirewallContextInterface;
use Webauthn\Bundle\Repository\CanSaveCredentialRecord;
use Webauthn\Bundle\Repository\CanSaveCredentialSource;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\CredentialRecord;
use Webauthn\Exception\UnsupportedFeatureException;
use Webauthn\PublicKeyCredentialSource;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * Decorates the credential repository configured in the WebAuthn bundle: requests of the plugin's firewall use the
 * admin passkeys, every other request (customer passkeys, 2FA…) the decorated repository.
 */
final class FirewallAwareCredentialRecordRepository implements CredentialRecordRepositoryInterface, CanSaveCredentialRecord
{
    public function __construct(
        private readonly CredentialRecordRepositoryInterface&CanSaveCredentialRecord $adminCredentialRepository,
        private readonly CredentialRecordRepositoryInterface $decoratedRepository,
        private readonly AdminFirewallContextInterface $adminFirewallContext,
    ) {
    }

    public function findAllForUserEntity(PublicKeyCredentialUserEntity $publicKeyCredentialUserEntity): array
    {
        return $this->getRepository()->findAllForUserEntity($publicKeyCredentialUserEntity);
    }

    public function findOneByCredentialId(string $publicKeyCredentialId): ?CredentialRecord
    {
        return $this->getRepository()->findOneByCredentialId($publicKeyCredentialId);
    }

    public function saveCredentialRecord(CredentialRecord $credentialRecord): void
    {
        $repository = $this->getRepository();

        if ($repository instanceof CanSaveCredentialRecord) {
            $repository->saveCredentialRecord($credentialRecord);

            return;
        }

        // As the bundle does for repositories that only implement the legacy interface: the validators return plain
        // credential records.
        if ($repository instanceof CanSaveCredentialSource) {
            $repository->saveCredentialSource(PublicKeyCredentialSource::fromCredentialRecord($credentialRecord));

            return;
        }

        throw UnsupportedFeatureException::create('The credential repository does not support saving credentials.');
    }

    private function getRepository(): CredentialRecordRepositoryInterface
    {
        return $this->adminFirewallContext->isAdminFirewall() ? $this->adminCredentialRepository : $this->decoratedRepository;
    }
}
