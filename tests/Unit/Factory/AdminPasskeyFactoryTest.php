<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Factory;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactory;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AdminUser;
use Symfony\Component\Uid\Uuid;
use Webauthn\CredentialRecord;
use Webauthn\TrustPath\EmptyTrustPath;

final class AdminPasskeyFactoryTest extends TestCase
{
    public function testItCreatesTheConfiguredModel(): void
    {
        $adminUser = new AdminUser();
        $createdAt = new \DateTimeImmutable('2026-12-18 10:00:00');

        $passkey = (new AdminPasskeyFactory(CustomAdminPasskey::class))->createFromCredentialRecord($adminUser, self::createCredentialRecord(), $createdAt);

        self::assertInstanceOf(CustomAdminPasskey::class, $passkey);
        self::assertSame($adminUser, $passkey->getAdminUser());
        self::assertSame($createdAt, $passkey->getCreatedAt());
        self::assertSame('user-handle', $passkey->getUserHandle());
    }

    private static function createCredentialRecord(): CredentialRecord
    {
        return CredentialRecord::create(
            publicKeyCredentialId: 'credential-id',
            type: 'public-key',
            transports: [],
            attestationType: 'none',
            trustPath: EmptyTrustPath::create(),
            aaguid: Uuid::fromString('00000000-0000-0000-0000-000000000000'),
            credentialPublicKey: 'public-key',
            userHandle: 'user-handle',
            counter: 0,
        );
    }
}

class CustomAdminPasskey extends AdminPasskey
{
}
