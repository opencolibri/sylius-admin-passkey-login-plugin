<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker;

use Sylius\Component\Core\Model\AdminUserInterface;

interface AdminPasskeyCheckerInterface
{
    public function hasPasskey(AdminUserInterface $adminUser): bool;
}
