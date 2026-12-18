<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Security;

use Sylius\Component\Core\Model\AdminUserInterface;

interface UserHandleGeneratorInterface
{
    /** Returns the WebAuthn user handle of the admin user: stable, opaque and unique per admin user. */
    public function generate(AdminUserInterface $adminUser): string;
}
