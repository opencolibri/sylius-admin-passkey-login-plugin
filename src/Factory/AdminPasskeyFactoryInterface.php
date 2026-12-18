<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Webauthn\CredentialRecord;

interface AdminPasskeyFactoryInterface
{
    public function createFromCredentialRecord(
        AdminUserInterface $adminUser,
        CredentialRecord $credentialRecord,
        \DateTimeImmutable $createdAt,
    ): AdminPasskeyInterface;
}
