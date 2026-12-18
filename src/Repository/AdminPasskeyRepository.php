<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;
use Sylius\Component\Core\Model\AdminUserInterface;

/**
 * @implements AdminPasskeyRepositoryInterface<AdminPasskeyInterface>
 */
class AdminPasskeyRepository extends EntityRepository implements AdminPasskeyRepositoryInterface
{
    public function findOneByPublicKeyCredentialId(string $publicKeyCredentialId): ?AdminPasskeyInterface
    {
        return $this->findOnePasskeyBy(['credentialIdHash' => AdminPasskey::hashCredentialId($publicKeyCredentialId)]);
    }

    public function findOneByUserHandle(string $userHandle): ?AdminPasskeyInterface
    {
        return $this->findOnePasskeyBy(['userHandle' => $userHandle]);
    }

    public function findByUserHandle(string $userHandle): array
    {
        return $this->findPasskeysBy(['userHandle' => $userHandle]);
    }

    public function findByAdminUser(AdminUserInterface $adminUser): array
    {
        return $this->findPasskeysBy(['adminUser' => $adminUser], ['createdAt' => 'ASC']);
    }

    public function findAdminUserIdsWithPasskey(): array
    {
        /** @var list<int|string> $ids */
        $ids = $this->createQueryBuilder('passkey')
            ->select('DISTINCT IDENTITY(passkey.adminUser)')
            ->getQuery()
            ->getSingleColumnResult()
        ;

        return array_map(intval(...), $ids);
    }

    /** @param array<string, mixed> $criteria */
    private function findOnePasskeyBy(array $criteria): ?AdminPasskeyInterface
    {
        $passkey = $this->findOneBy($criteria);

        return $passkey instanceof AdminPasskeyInterface ? $passkey : null;
    }

    /**
     * @param array<string, mixed> $criteria
     * @param array<string, 'ASC'|'DESC'> $orderBy
     *
     * @return list<AdminPasskeyInterface>
     */
    private function findPasskeysBy(array $criteria, array $orderBy = []): array
    {
        return array_values(array_filter(
            $this->findBy($criteria, $orderBy),
            static fn (mixed $passkey): bool => $passkey instanceof AdminPasskeyInterface,
        ));
    }
}
