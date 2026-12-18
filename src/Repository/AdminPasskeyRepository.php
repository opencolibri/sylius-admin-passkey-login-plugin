<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\ClockInterface;
use Webauthn\CredentialRecord;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * @extends ServiceEntityRepository<AdminPasskey>
 * @implements AdminPasskeyRepositoryInterface<AdminPasskey>
 */
class AdminPasskeyRepository extends ServiceEntityRepository implements AdminPasskeyRepositoryInterface
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly Security $security,
        private readonly UserHandleGeneratorInterface $userHandleGenerator,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct($registry, AdminPasskey::class);
    }

    public function findOneByCredentialId(string $publicKeyCredentialId): ?CredentialRecord
    {
        return $this->findOneByPublicKeyCredentialId($publicKeyCredentialId)?->toCredentialRecord();
    }

    /** @return list<CredentialRecord> */
    public function findAllForUserEntity(PublicKeyCredentialUserEntity $publicKeyCredentialUserEntity): array
    {
        /** @var list<AdminPasskey> $passkeys */
        $passkeys = $this->findBy(['userHandle' => $publicKeyCredentialUserEntity->id]);

        return array_map(
            static fn (AdminPasskeyInterface $passkey): CredentialRecord => $passkey->toCredentialRecord(),
            $passkeys,
        );
    }

    public function saveCredentialRecord(CredentialRecord $credentialRecord): void
    {
        $now = $this->clock->now();
        $passkey = $this->findOneByPublicKeyCredentialId($credentialRecord->publicKeyCredentialId);

        if (null !== $passkey) {
            $passkey->updateFromCredentialRecord($credentialRecord);
            $passkey->markAsUsed($now);
        } else {
            $passkey = AdminPasskey::fromCredentialRecord($this->getAdminUserForNewPasskey($credentialRecord), $credentialRecord, $now);
            $this->getEntityManager()->persist($passkey);
        }

        $this->getEntityManager()->flush();
    }

    public function findOneByPublicKeyCredentialId(string $publicKeyCredentialId): ?AdminPasskeyInterface
    {
        return $this->findOneBy(['credentialIdHash' => AdminPasskey::hashCredentialId($publicKeyCredentialId)]);
    }

    public function findOneByUserHandle(string $userHandle): ?AdminPasskeyInterface
    {
        return $this->findOneBy(['userHandle' => $userHandle]);
    }

    /** @return list<AdminPasskey> */
    public function findByAdminUser(AdminUserInterface $adminUser): array
    {
        /** @var list<AdminPasskey> $passkeys */
        $passkeys = $this->findBy(['adminUser' => $adminUser], ['createdAt' => 'ASC']);

        return $passkeys;
    }

    /** @return list<int> */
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
