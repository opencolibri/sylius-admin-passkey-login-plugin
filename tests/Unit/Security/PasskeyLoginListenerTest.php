<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Security;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyLoginEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyLoginListener;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Uid\Uuid;
use Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\EventDispatcherTrait;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\Bundle\Security\Http\Authenticator\Passport\Credentials\WebauthnCredentials;
use Webauthn\CredentialRecord;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\TrustPath\EmptyTrustPath;

final class PasskeyLoginListenerTest extends TestCase
{
    use EventDispatcherTrait;

    public function testItDispatchesAPasskeyLoginEvent(): void
    {
        $adminUser = new AdminUser();
        $passkey = new AdminPasskey($adminUser, self::createCredentialRecord(), new \DateTimeImmutable());
        $request = new Request();

        $this->createListener($passkey)->dispatchPasskeyLogin($this->createLoginSuccessEvent($this->createWebauthnPassport(), $request, 'admin'));

        self::assertCount(1, $this->dispatchedEvents);
        self::assertInstanceOf(PasskeyLoginEvent::class, $this->dispatchedEvents[0]);
        self::assertSame($passkey, $this->dispatchedEvents[0]->getPasskey());
        self::assertSame($adminUser, $this->dispatchedEvents[0]->getAdminUser());
        self::assertSame($request, $this->dispatchedEvents[0]->getRequest());
    }

    public function testItIgnoresOtherFirewalls(): void
    {
        $passkey = new AdminPasskey(new AdminUser(), self::createCredentialRecord(), new \DateTimeImmutable());

        $this->createListener($passkey)->dispatchPasskeyLogin($this->createLoginSuccessEvent($this->createWebauthnPassport(), new Request(), 'shop'));

        self::assertSame([], $this->dispatchedEvents);
    }

    public function testItIgnoresOtherLogins(): void
    {
        $passkey = new AdminPasskey(new AdminUser(), self::createCredentialRecord(), new \DateTimeImmutable());
        $passport = new SelfValidatingPassport(new UserBadge('admin'));

        $this->createListener($passkey)->dispatchPasskeyLogin($this->createLoginSuccessEvent($passport, new Request(), 'admin'));

        self::assertSame([], $this->dispatchedEvents);
    }

    public function testItIgnoresUnknownPasskeys(): void
    {
        $this->createListener(null)->dispatchPasskeyLogin($this->createLoginSuccessEvent($this->createWebauthnPassport(), new Request(), 'admin'));

        self::assertSame([], $this->dispatchedEvents);
    }

    private function createListener(?AdminPasskey $passkey): PasskeyLoginListener
    {
        $repository = $this->createStub(AdminPasskeyRepositoryInterface::class);
        $repository->method('findOneByPublicKeyCredentialId')->willReturnMap([['credential-id', $passkey]]);

        return new PasskeyLoginListener($repository, $this->createEventDispatcher(), 'admin');
    }

    private function createLoginSuccessEvent(Passport $passport, Request $request, string $firewallName): LoginSuccessEvent
    {
        return new LoginSuccessEvent(
            $this->createStub(AuthenticatorInterface::class),
            $passport,
            new UsernamePasswordToken(new AdminUser(), $firewallName),
            $request,
            null,
            $firewallName,
        );
    }

    private function createWebauthnPassport(): Passport
    {
        return new Passport(new UserBadge('admin'), new WebauthnCredentials(
            $this->createStub(AuthenticatorAssertionResponse::class),
            PublicKeyCredentialRequestOptions::create('challenge'),
            PublicKeyCredentialUserEntity::create('admin', 'user-handle', 'Admin'),
            self::createCredentialRecord(),
            'admin',
        ));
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
