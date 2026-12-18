<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;

/**
 * @template T of AdminPasskeyInterface
 * @extends RepositoryInterface<T>
 */
interface AdminPasskeyRepositoryInterface extends RepositoryInterface
{
    /** @return T|null */
    public function findOneByPublicKeyCredentialId(string $publicKeyCredentialId): ?AdminPasskeyInterface;

    /** @return T|null */
    public function findOneByUserHandle(string $userHandle): ?AdminPasskeyInterface;

    /** @return list<T> */
    public function findByUserHandle(string $userHandle): array;

    /** @return list<T> */
    public function findByAdminUser(AdminUserInterface $adminUser): array;

    /** @return list<int> */
    public function findAdminUserIdsWithPasskey(): array;
}
