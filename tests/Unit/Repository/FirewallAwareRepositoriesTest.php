<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Repository;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareCredentialRecordRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\RegisteringFirewallAwareUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\AdminFirewallContextInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use Webauthn\Bundle\Repository\CanGenerateUserEntity;
use Webauthn\Bundle\Repository\CanRegisterUserEntity;
use Webauthn\Bundle\Repository\CanSaveCredentialRecord;
use Webauthn\Bundle\Repository\CanSaveCredentialSource;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;
use Webauthn\CredentialRecord;
use Webauthn\Exception\UnsupportedFeatureException;
use Webauthn\PublicKeyCredentialSource;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\TrustPath\EmptyTrustPath;

final class FirewallAwareRepositoriesTest extends TestCase
{
    /** @return iterable<string, array{bool, string}> */
    public static function provideFirewalls(): iterable
    {
        yield 'admin firewall' => [true, 'admin'];
        yield 'other firewall' => [false, 'decorated'];
    }

    #[DataProvider('provideFirewalls')]
    public function testTheCredentialRepositoryDependsOnTheFirewall(bool $isAdminFirewall, string $expected): void
    {
        $admin = $this->createCredentialRepository(self::createCredentialRecord('admin'));
        $decorated = $this->createCredentialRepository(self::createCredentialRecord('decorated'));

        $repository = new FirewallAwareCredentialRecordRepository($admin, $decorated, self::createContext($isAdminFirewall));

        self::assertSame($expected, $repository->findOneByCredentialId('id')?->publicKeyCredentialId);
        self::assertSame($expected, $repository->findAllForUserEntity(self::createUserEntity('ada'))[0]->publicKeyCredentialId);
    }

    #[DataProvider('provideFirewalls')]
    public function testCredentialsAreSavedInTheRepositoryOfTheFirewall(bool $isAdminFirewall, string $expected): void
    {
        $admin = $this->createMock(SavingCredentialRepository::class);
        $decorated = $this->createMock(SavingCredentialRepository::class);
        $admin->expects('admin' === $expected ? self::once() : self::never())->method('saveCredentialRecord');
        $decorated->expects('decorated' === $expected ? self::once() : self::never())->method('saveCredentialRecord');

        (new FirewallAwareCredentialRecordRepository($admin, $decorated, self::createContext($isAdminFirewall)))
            ->saveCredentialRecord(self::createCredentialRecord('new'))
        ;
    }

    public function testCredentialRecordsAreConvertedForLegacyRepositories(): void
    {
        $decorated = $this->createMock(LegacySavingCredentialRepository::class);
        $decorated->expects(self::once())->method('saveCredentialSource')->with(self::callback(
            static fn (PublicKeyCredentialSource $source): bool => 'new' === $source->publicKeyCredentialId,
        ));

        (new FirewallAwareCredentialRecordRepository($this->createStub(SavingCredentialRepository::class), $decorated, self::createContext(false)))
            ->saveCredentialRecord(self::createCredentialRecord('new'))
        ;
    }

    public function testSavingFailsWhenTheDecoratedRepositoryCannotSave(): void
    {
        $repository = new FirewallAwareCredentialRecordRepository(
            $this->createStub(SavingCredentialRepository::class),
            $this->createStub(CredentialRecordRepositoryInterface::class),
            self::createContext(false),
        );

        $this->expectException(UnsupportedFeatureException::class);

        $repository->saveCredentialRecord(self::createCredentialRecord('new'));
    }

    #[DataProvider('provideFirewalls')]
    public function testTheUserRepositoryDependsOnTheFirewall(bool $isAdminFirewall, string $expected): void
    {
        $repository = new FirewallAwareUserEntityRepository(
            $this->createUserRepository('admin'),
            $this->createUserRepository('decorated'),
            self::createContext($isAdminFirewall),
        );

        self::assertSame($expected, $repository->findOneByUsername('ada')?->name);
        self::assertSame($expected, $repository->findOneByUserHandle('handle')?->name);
    }

    public function testTheRegisteringUserRepositoryDelegatesRegistrationOutsideTheAdminFirewall(): void
    {
        $decorated = $this->createMock(RegisteringUserRepository::class);
        $decorated->expects(self::once())->method('saveUserEntity');
        $decorated->method('generateUserEntity')->willReturn(self::createUserEntity('generated'));

        $repository = new RegisteringFirewallAwareUserEntityRepository($this->createUserRepository('admin'), $decorated, self::createContext(false));
        $repository->saveUserEntity(self::createUserEntity('new'));

        self::assertSame('generated', $repository->generateUserEntity('new', 'New')->name);
    }

    public function testAdminUsersAreNeverRegistered(): void
    {
        $repository = new RegisteringFirewallAwareUserEntityRepository(
            $this->createUserRepository('admin'),
            $this->createStub(RegisteringUserRepository::class),
            self::createContext(true),
        );

        $this->expectException(UnsupportedFeatureException::class);

        $repository->saveUserEntity(self::createUserEntity('new'));
    }

    private function createCredentialRepository(CredentialRecord $record): SavingCredentialRepository
    {
        $repository = $this->createStub(SavingCredentialRepository::class);
        $repository->method('findOneByCredentialId')->willReturn($record);
        $repository->method('findAllForUserEntity')->willReturn([$record]);

        return $repository;
    }

    private function createUserRepository(string $name): PublicKeyCredentialUserEntityRepositoryInterface
    {
        $repository = $this->createStub(PublicKeyCredentialUserEntityRepositoryInterface::class);
        $repository->method('findOneByUsername')->willReturn(self::createUserEntity($name));
        $repository->method('findOneByUserHandle')->willReturn(self::createUserEntity($name));

        return $repository;
    }

    private static function createContext(bool $isAdminFirewall): AdminFirewallContextInterface
    {
        return new class($isAdminFirewall) implements AdminFirewallContextInterface {
            public function __construct(private readonly bool $isAdminFirewall)
            {
            }

            public function isAdminFirewall(): bool
            {
                return $this->isAdminFirewall;
            }
        };
    }

    private static function createUserEntity(string $name): PublicKeyCredentialUserEntity
    {
        return PublicKeyCredentialUserEntity::create($name, 'handle-' . $name, ucfirst($name));
    }

    private static function createCredentialRecord(string $id): CredentialRecord
    {
        return CredentialRecord::create(
            publicKeyCredentialId: $id,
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

interface SavingCredentialRepository extends CredentialRecordRepositoryInterface, CanSaveCredentialRecord
{
}

interface LegacySavingCredentialRepository extends CredentialRecordRepositoryInterface, CanSaveCredentialSource
{
}

interface RegisteringUserRepository extends PublicKeyCredentialUserEntityRepositoryInterface, CanRegisterUserEntity, CanGenerateUserEntity
{
}
