<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Webauthn\CredentialRecord;

/**
 * Factory of the admin_passkey resource (….factory.admin_passkey).
 *
 * It does not implement Sylius' FactoryInterface: a passkey cannot exist without its owner and its WebAuthn
 * credential record, so there is no createNew(). Code that expects a FactoryInterface from the resource factory
 * service will not work with it.
 *
 * The configured model is built with new $className($adminUser, $credentialRecord, $createdAt): a model that
 * changes this constructor signature has to come with its own factory.
 */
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
