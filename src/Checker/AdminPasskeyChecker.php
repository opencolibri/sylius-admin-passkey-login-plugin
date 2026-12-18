<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Contracts\Service\ResetInterface;

final class AdminPasskeyChecker implements AdminPasskeyCheckerInterface, ResetInterface
{
    /** @var array<int, true>|null */
    private ?array $adminUserIdsWithPasskey = null;

    /** @param AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $adminPasskeyRepository */
    public function __construct(
        private readonly AdminPasskeyRepositoryInterface $adminPasskeyRepository,
    ) {
    }

    public function hasPasskey(AdminUserInterface $adminUser): bool
    {
        if (null === $this->adminUserIdsWithPasskey) {
            $this->adminUserIdsWithPasskey = array_fill_keys($this->adminPasskeyRepository->findAdminUserIdsWithPasskey(), true);
        }

        $id = $adminUser->getId();

        return (is_int($id) || is_string($id)) && isset($this->adminUserIdsWithPasskey[$id]);
    }

    public function reset(): void
    {
        $this->adminUserIdsWithPasskey = null;
    }
}
