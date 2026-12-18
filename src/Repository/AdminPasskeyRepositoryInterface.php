<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use Doctrine\Persistence\ObjectRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Webauthn\Bundle\Repository\CanSaveCredentialRecord;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;

/**
 * @template T of AdminPasskeyInterface
 * @extends ObjectRepository<T>
 */
interface AdminPasskeyRepositoryInterface extends ObjectRepository, CredentialRecordRepositoryInterface, CanSaveCredentialRecord
{
    /** @return T|null */
    public function findOneByPublicKeyCredentialId(string $publicKeyCredentialId): ?AdminPasskeyInterface;

    /** @return T|null */
    public function findOneByUserHandle(string $userHandle): ?AdminPasskeyInterface;

    /** @return list<T> */
    public function findByAdminUser(AdminUserInterface $adminUser): array;

    /** @return list<int> */
    public function findAdminUserIdsWithPasskey(): array;
}
