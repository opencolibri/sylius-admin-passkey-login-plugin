<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Webauthn\CredentialRecord;

final class AdminPasskeyFactory implements AdminPasskeyFactoryInterface
{
    /** @param class-string<AdminPasskey> $className the configured model, AdminPasskey or a subclass */
    public function __construct(
        private readonly string $className,
    ) {
    }

    public function createFromCredentialRecord(
        AdminUserInterface $adminUser,
        CredentialRecord $credentialRecord,
        \DateTimeImmutable $createdAt,
    ): AdminPasskeyInterface {
        return new $this->className($adminUser, $credentialRecord, $createdAt);
    }
}
