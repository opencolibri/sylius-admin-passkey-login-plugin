<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Component\User\Canonicalizer\CanonicalizerInterface;
use Sylius\Component\User\Repository\UserRepositoryInterface;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;
use Webauthn\PublicKeyCredentialUserEntity;

final class AdminPasskeyUserEntityRepository implements PublicKeyCredentialUserEntityRepositoryInterface
{
    /**
     * @param UserRepositoryInterface<AdminUserInterface> $adminUserRepository
     * @param AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $adminPasskeyRepository
     */
    public function __construct(
        private readonly UserRepositoryInterface $adminUserRepository,
        private readonly AdminPasskeyRepositoryInterface $adminPasskeyRepository,
        private readonly UserHandleGeneratorInterface $userHandleGenerator,
        private readonly CanonicalizerInterface $canonicalizer,
    ) {
    }

    public function findOneByUsername(string $username): ?PublicKeyCredentialUserEntity
    {
        $adminUser = $this->adminUserRepository->findOneBy(['usernameCanonical' => $this->canonicalizer->canonicalize($username)]);
        if (null === $adminUser && filter_var($username, \FILTER_VALIDATE_EMAIL)) {
            $adminUser = $this->adminUserRepository->findOneByEmail($username);
        }

        return $adminUser instanceof AdminUserInterface ? $this->createUserEntity($adminUser) : null;
    }

    public function findOneByUserHandle(string $userHandle): ?PublicKeyCredentialUserEntity
    {
        $passkey = $this->adminPasskeyRepository->findOneByUserHandle($userHandle);

        return null !== $passkey ? $this->createUserEntity($passkey->getAdminUser()) : null;
    }

    private function createUserEntity(AdminUserInterface $adminUser): PublicKeyCredentialUserEntity
    {
        $displayName = trim(sprintf('%s %s', $adminUser->getFirstName() ?? '', $adminUser->getLastName() ?? ''));

        return PublicKeyCredentialUserEntity::create(
            name: $adminUser->getUserIdentifier(),
            id: $this->userHandleGenerator->generate($adminUser),
            displayName: '' !== $displayName ? $displayName : $adminUser->getUserIdentifier(),
        );
    }
}
