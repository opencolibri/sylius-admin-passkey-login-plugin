<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use Doctrine\Persistence\ObjectManager;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\ClockInterface;
use Webauthn\Bundle\Repository\CanSaveCredentialRecord;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\CredentialRecord;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * Credential repository of the WebAuthn bundle: stores the credential records as admin passkeys.
 */
final class AdminPasskeyCredentialRecordRepository implements CredentialRecordRepositoryInterface, CanSaveCredentialRecord
{
    /** @param AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $adminPasskeyRepository */
    public function __construct(
        private readonly AdminPasskeyRepositoryInterface $adminPasskeyRepository,
        private readonly AdminPasskeyFactoryInterface $adminPasskeyFactory,
        private readonly ObjectManager $adminPasskeyManager,
        private readonly Security $security,
        private readonly UserHandleGeneratorInterface $userHandleGenerator,
        private readonly ClockInterface $clock,
    ) {
    }

    public function findOneByCredentialId(string $publicKeyCredentialId): ?CredentialRecord
    {
        return $this->adminPasskeyRepository->findOneByPublicKeyCredentialId($publicKeyCredentialId)?->toCredentialRecord();
    }

    /** @return list<CredentialRecord> */
    public function findAllForUserEntity(PublicKeyCredentialUserEntity $publicKeyCredentialUserEntity): array
    {
        return array_map(
            static fn (AdminPasskeyInterface $passkey): CredentialRecord => $passkey->toCredentialRecord(),
            $this->adminPasskeyRepository->findByUserHandle($publicKeyCredentialUserEntity->id),
        );
    }

    public function saveCredentialRecord(CredentialRecord $credentialRecord): void
    {
        $now = $this->clock->now();
        $passkey = $this->adminPasskeyRepository->findOneByPublicKeyCredentialId($credentialRecord->publicKeyCredentialId);

        if (null !== $passkey) {
            $passkey->updateFromCredentialRecord($credentialRecord);
            $passkey->markAsUsed($now);
        } else {
            $passkey = $this->adminPasskeyFactory->createFromCredentialRecord(
                $this->getAdminUserForNewPasskey($credentialRecord),
                $credentialRecord,
                $now,
            );
            $this->adminPasskeyManager->persist($passkey);
        }

        $this->adminPasskeyManager->flush();
    }

    private function getAdminUserForNewPasskey(CredentialRecord $credentialRecord): AdminUserInterface
    {
        $adminUser = $this->security->getUser();
        if (!$adminUser instanceof AdminUserInterface) {
            throw new \LogicException('A new passkey can only be saved for a logged-in admin user.');
        }

        if (!hash_equals($this->userHandleGenerator->generate($adminUser), $credentialRecord->userHandle)) {
            throw new \LogicException('The passkey does not belong to the logged-in admin user.');
        }

        return $adminUser;
    }
}
