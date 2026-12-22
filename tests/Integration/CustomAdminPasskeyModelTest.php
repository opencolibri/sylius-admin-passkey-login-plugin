<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Integration;

use Doctrine\ORM\EntityManagerInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Uid\Uuid;
use Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\CustomModel\Entity\CustomAdminPasskey;
use Webauthn\Bundle\Repository\CanSaveCredentialRecord;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\CredentialRecord;
use Webauthn\TrustPath\EmptyTrustPath;

/**
 * Stores and reads a passkey in an application that replaces the model of the admin_passkey resource.
 *
 * Runs in its own environment, with its own database: the other tests use the default model.
 */
final class CustomAdminPasskeyModelTest extends KernelTestCase
{
    private const ENVIRONMENT = 'test_custom_model';

    protected function setUp(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);

        $this->runCommand('doctrine:database:drop', ['--force' => true, '--if-exists' => true]);
        $this->runCommand('doctrine:database:create');
        // Not "doctrine:schema:create": on PostgreSQL, it fails on the "public" schema of the new database.
        $this->runCommand('doctrine:schema:update', ['--force' => true]);
    }

    public function testAPasskeyIsRegisteredAndFoundWithTheCustomModel(): void
    {
        $adminUser = $this->createLoggedInAdmin();
        $credentialRecord = $this->createCredentialRecord($adminUser);

        $credentialRecordRepository = $this->getCredentialRecordRepository();
        $credentialRecordRepository->saveCredentialRecord($credentialRecord);

        $passkey = $this->findPasskey($credentialRecord);
        self::assertInstanceOf(CustomAdminPasskey::class, $passkey);
        self::assertSame($adminUser->getId(), $passkey->getAdminUser()->getId());
        self::assertSame($credentialRecord->userHandle, $passkey->getUserHandle());
        // Doctrine also stores an instance of the parent class, without the added column: the default value of the
        // column is only there when the factory created the custom model.
        self::assertSame(CustomAdminPasskey::DEFAULT_DEVICE_TYPE, $passkey->getDeviceType());

        $passkey->setDeviceType('security key');
        $this->getEntityManager()->flush();

        $passkey = $this->findPasskey($credentialRecord);
        self::assertInstanceOf(CustomAdminPasskey::class, $passkey);
        self::assertSame('security key', $passkey->getDeviceType());

        $storedRecord = $credentialRecordRepository->findOneByCredentialId($credentialRecord->publicKeyCredentialId);
        self::assertNotNull($storedRecord);
        self::assertSame($credentialRecord->publicKeyCredentialId, $storedRecord->publicKeyCredentialId);
        self::assertSame($credentialRecord->credentialPublicKey, $storedRecord->credentialPublicKey);
    }

    private function createLoggedInAdmin(): AdminUserInterface
    {
        /** @var FactoryInterface<AdminUserInterface> $factory */
        $factory = self::getContainer()->get('sylius.factory.admin_user');

        $adminUser = $factory->createNew();
        $adminUser->setUsername('alice');
        $adminUser->setEmail('alice@passkey-plugin.test');
        $adminUser->setPlainPassword('sylius');
        $adminUser->setLocaleCode('en_US');
        $adminUser->setEnabled(true);

        $entityManager = $this->getEntityManager();
        $entityManager->persist($adminUser);
        $entityManager->flush();

        /** @var TokenStorageInterface $tokenStorage */
        $tokenStorage = self::getContainer()->get('security.token_storage');
        $tokenStorage->setToken(new UsernamePasswordToken($adminUser, 'admin', $adminUser->getRoles()));

        return $adminUser;
    }

    private function createCredentialRecord(AdminUserInterface $adminUser): CredentialRecord
    {
        /** @var UserHandleGeneratorInterface $userHandleGenerator */
        $userHandleGenerator = self::getContainer()->get(UserHandleGeneratorInterface::class);

        return CredentialRecord::create(
            publicKeyCredentialId: random_bytes(32),
            type: 'public-key',
            transports: ['internal'],
            attestationType: 'none',
            trustPath: EmptyTrustPath::create(),
            aaguid: Uuid::fromString('00000000-0000-0000-0000-000000000000'),
            credentialPublicKey: random_bytes(77),
            userHandle: $userHandleGenerator->generate($adminUser),
            counter: 0,
        );
    }

    /** Reads the passkey from the database, not from the identity map. */
    private function findPasskey(CredentialRecord $credentialRecord): ?AdminPasskeyInterface
    {
        $this->getEntityManager()->clear();

        /** @var AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $repository */
        $repository = self::getContainer()->get(AdminPasskeyRepositoryInterface::class);

        return $repository->findOneByPublicKeyCredentialId($credentialRecord->publicKeyCredentialId);
    }

    private function getCredentialRecordRepository(): CredentialRecordRepositoryInterface&CanSaveCredentialRecord
    {
        /** @var CredentialRecordRepositoryInterface&CanSaveCredentialRecord $repository */
        $repository = self::getContainer()->get('opencolibri_sylius_admin_passkey_login.repository.admin_passkey_credential_record');

        return $repository;
    }

    private function getEntityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');

        return $entityManager;
    }

    /** @param array<string, bool> $options */
    private function runCommand(string $name, array $options = []): void
    {
        self::assertNotNull(self::$kernel);
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);
        $output = new BufferedOutput();

        $exitCode = $application->run(new ArrayInput(['command' => $name, ...$options]), $output);

        self::assertSame(0, $exitCode, $output->fetch());
    }
}
