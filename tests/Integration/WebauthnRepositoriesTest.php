<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Integration;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareCredentialRecordRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\RegisteringFirewallAwareUserEntityRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;

/**
 * The plugin decorates the repositories configured in the WebAuthn bundle. The test application keeps the bundle's
 * default (dummy) repositories, which throw: they are reached for every request outside the admin firewall.
 */
final class WebauthnRepositoriesTest extends KernelTestCase
{
    public function testTheAdminFirewallUsesTheAdminPasskeys(): void
    {
        $this->pushRequest('/admin/login/passkey');

        self::assertNull($this->getCredentialRepository()->findOneByCredentialId('unknown-credential'));
        self::assertNull($this->getUserEntityRepository()->findOneByUserHandle('unknown-user-handle'));
    }

    public function testOtherFirewallsUseTheConfiguredRepositories(): void
    {
        $this->pushRequest('/en_US/login');

        try {
            $this->getCredentialRepository()->findOneByCredentialId('unknown-credential');
            self::fail('The configured credential repository was not used.');
        } catch (\LogicException $exception) {
            self::assertStringContainsString('DummyPublicKeyCredentialSourceRepository', $exception->getMessage());
        }

        try {
            $this->getUserEntityRepository()->findOneByUserHandle('unknown-user-handle');
            self::fail('The configured user repository was not used.');
        } catch (\LogicException $exception) {
            self::assertStringContainsString('DummyPublicKeyCredentialUserEntityRepository', $exception->getMessage());
        }
    }

    public function testRequestsWithoutFirewallUseTheConfiguredRepositories(): void
    {
        $this->expectException(\LogicException::class);

        $this->getCredentialRepository()->findOneByCredentialId('unknown-credential');
    }

    private function pushRequest(string $path): void
    {
        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push(Request::create('https://localhost' . $path));
    }

    private function getCredentialRepository(): CredentialRecordRepositoryInterface
    {
        $repository = self::getContainer()->get(CredentialRecordRepositoryInterface::class);
        self::assertInstanceOf(FirewallAwareCredentialRecordRepository::class, $repository);

        return $repository;
    }

    private function getUserEntityRepository(): PublicKeyCredentialUserEntityRepositoryInterface
    {
        $repository = self::getContainer()->get(PublicKeyCredentialUserEntityRepositoryInterface::class);
        self::assertInstanceOf(PublicKeyCredentialUserEntityRepositoryInterface::class, $repository);
        self::assertContains($repository::class, [FirewallAwareUserEntityRepository::class, RegisteringFirewallAwareUserEntityRepository::class]);

        return $repository;
    }
}
