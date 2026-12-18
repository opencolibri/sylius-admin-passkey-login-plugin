<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity;

use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Resource\Model\ResourceInterface;
use Webauthn\CredentialRecord;

interface AdminPasskeyInterface extends ResourceInterface
{
    public function getId(): ?int;

    public function getAdminUser(): AdminUserInterface;

    public function getName(): ?string;

    public function setName(?string $name): void;

    public function getUserHandle(): string;

    public function getCreatedAt(): \DateTimeImmutable;

    public function getLastUsedAt(): ?\DateTimeImmutable;

    public function markAsUsed(\DateTimeImmutable $lastUsedAt): void;

    public function toCredentialRecord(): CredentialRecord;

    public function updateFromCredentialRecord(CredentialRecord $credentialRecord): void;
}
