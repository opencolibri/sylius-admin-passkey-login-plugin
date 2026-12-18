<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Repository;

use Doctrine\Persistence\ObjectManager;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactory;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyCredentialRecordRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AdminUser;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;
use Webauthn\CredentialRecord;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\TrustPath\EmptyTrustPath;

final class AdminPasskeyCredentialRecordRepositoryTest extends TestCase
{
    private AdminPasskeyRepositoryInterface&Stub $adminPasskeyRepository;

    private ObjectManager&MockObject $manager;

    private Security&Stub $security;

    private UserHandleGenerator $userHandleGenerator;

    private MockClock $clock;

    private AdminPasskeyCredentialRecordRepository $repository;

    protected function setUp(): void
    {
        $this->adminPasskeyRepository = $this->createStub(AdminPasskeyRepositoryInterface::class);
        $this->manager = $this->createMock(ObjectManager::class);
        $this->security = $this->createStub(Security::class);
        $this->userHandleGenerator = new UserHandleGenerator('secret');
        $this->clock = new MockClock('2026-12-18 10:00:00');

        $this->repository = new AdminPasskeyCredentialRecordRepository(
            $this->adminPasskeyRepository,
            new AdminPasskeyFactory(AdminPasskey::class),
            $this->manager,
            $this->security,
            $this->userHandleGenerator,
            $this->clock,
        );
    }

    public function testItFindsTheCredentialRecordOfAPasskey(): void
    {
        $passkey = new AdminPasskey(self::createAdmin(1), self::createCredentialRecord('user-handle', counter: 3), $this->clock->now());
        $this->adminPasskeyRepository->method('findOneByPublicKeyCredentialId')->willReturnMap([['credential-id', $passkey]]);

        self::assertSame(3, $this->repository->findOneByCredentialId('credential-id')?->counter);
        self::assertNull($this->repository->findOneByCredentialId('unknown'));
    }

    public function testItFindsTheCredentialRecordsOfAUserEntity(): void
    {
        $passkey = new AdminPasskey(self::createAdmin(1), self::createCredentialRecord('user-handle'), $this->clock->now());
        $this->adminPasskeyRepository->method('findByUserHandle')->willReturnMap([['user-handle', [$passkey]]]);

        $records = $this->repository->findAllForUserEntity(PublicKeyCredentialUserEntity::create('ada', 'user-handle', 'Ada'));

        self::assertCount(1, $records);
        self::assertSame('credential-id', $records[0]->publicKeyCredentialId);
    }

    public function testItSavesANewPasskeyForTheLoggedInAdmin(): void
    {
        $adminUser = self::createAdmin(1);
        $this->security->method('getUser')->willReturn($adminUser);

        $persisted = null;
        $this->manager->expects(self::once())->method('persist')->willReturnCallback(
            static function (object $passkey) use (&$persisted): void {
                $persisted = $passkey;
            },
        );
        $this->manager->expects(self::once())->method('flush');

        $this->repository->saveCredentialRecord(self::createCredentialRecord($this->userHandleGenerator->generate($adminUser)));

        self::assertInstanceOf(AdminPasskey::class, $persisted);
        self::assertSame($adminUser, $persisted->getAdminUser());
        self::assertEquals($this->clock->now(), $persisted->getCreatedAt());
    }

    public function testItUpdatesAnExistingPasskeyAfterALogin(): void
    {
        $passkey = new AdminPasskey(self::createAdmin(1), self::createCredentialRecord('user-handle', counter: 3), new \DateTimeImmutable('2026-12-01'));
        $this->adminPasskeyRepository->method('findOneByPublicKeyCredentialId')->willReturn($passkey);
        $this->manager->expects(self::never())->method('persist');
        $this->manager->expects(self::once())->method('flush');

        $this->repository->saveCredentialRecord(self::createCredentialRecord('user-handle', counter: 4));

        self::assertSame(4, $passkey->toCredentialRecord()->counter);
        self::assertEquals($this->clock->now(), $passkey->getLastUsedAt());
    }

    public function testItRefusesANewPasskeyWithoutLoggedInAdmin(): void
    {
        $this->security->method('getUser')->willReturn(null);
        $this->manager->expects(self::never())->method('persist');

        $this->expectException(\LogicException::class);

        $this->repository->saveCredentialRecord(self::createCredentialRecord('user-handle'));
    }

    public function testItRefusesANewPasskeyOfAnotherAdmin(): void
    {
        $this->security->method('getUser')->willReturn(self::createAdmin(1));
        $this->manager->expects(self::never())->method('persist');

        $this->expectException(\LogicException::class);

        $this->repository->saveCredentialRecord(self::createCredentialRecord($this->userHandleGenerator->generate(self::createAdmin(2))));
    }

    private static function createCredentialRecord(string $userHandle, int $counter = 0): CredentialRecord
    {
        return CredentialRecord::create(
            publicKeyCredentialId: 'credential-id',
            type: 'public-key',
            transports: [],
            attestationType: 'none',
            trustPath: EmptyTrustPath::create(),
            aaguid: Uuid::fromString('00000000-0000-0000-0000-000000000000'),
            credentialPublicKey: 'public-key',
            userHandle: $userHandle,
            counter: $counter,
        );
    }

    private static function createAdmin(int $id): AdminUserInterface
    {
        $adminUser = new AdminUser();
        (new \ReflectionProperty($adminUser, 'id'))->setValue($adminUser, $id);

        return $adminUser;
    }
}
