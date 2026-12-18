<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Controller;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyDeletedEvent;
use Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\AuthorizationCheckerTrait;
use Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\EventDispatcherTrait;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller\DeletePasskeyAction;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use Sylius\Component\Core\Model\AdminUser;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Uid\Uuid;
use Webauthn\CredentialRecord;
use Webauthn\TrustPath\EmptyTrustPath;

final class DeletePasskeyActionTest extends TestCase
{
    use AuthorizationCheckerTrait;
    use EventDispatcherTrait;

    private const VALID_TOKEN = 'valid-token';

    private EntityManagerInterface&MockObject $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
    }

    public function testItDeletesTheOwnPasskeyAndAddsAFlashMessage(): void
    {
        $owner = self::createAdmin(1);
        $passkey = $this->createPasskey($owner);
        $session = new Session(new MockArraySessionStorage());
        $request = $this->createRequest(self::VALID_TOKEN);
        $request->setSession($session);

        $this->entityManager->expects(self::once())->method('remove')->with($passkey);
        $this->entityManager->expects(self::once())->method('flush');

        $response = $this->createAction($passkey, loggedInUser: $owner)($request, 7);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['opencolibri_sylius_admin_passkey_login.passkey_deleted'], $session->getFlashBag()->get('success'));

        self::assertCount(1, $this->dispatchedEvents);
        self::assertInstanceOf(PasskeyDeletedEvent::class, $this->dispatchedEvents[0]);
        self::assertSame($passkey, $this->dispatchedEvents[0]->getPasskey());
        self::assertSame($owner, $this->dispatchedEvents[0]->getAdminUser());
        self::assertSame($request, $this->dispatchedEvents[0]->getRequest());
        self::assertSame(7, $this->dispatchedEvents[0]->getPasskeyId());
    }

    public function testItRejectsAnInvalidCsrfToken(): void
    {
        $owner = self::createAdmin(1);
        $this->entityManager->expects(self::never())->method('remove');

        $this->expectException(AccessDeniedHttpException::class);

        $this->createAction($this->createPasskey($owner), loggedInUser: $owner)($this->createRequest('wrong-token'), 7);
    }

    public function testItAnswersAPasskeyOfAnotherAdminWithNotFound(): void
    {
        $this->entityManager->expects(self::never())->method('remove');

        $this->expectException(NotFoundHttpException::class);

        $this->createAction($this->createPasskey(self::createAdmin(1)), loggedInUser: self::createAdmin(2))(
            $this->createRequest(self::VALID_TOKEN),
            7,
        );
    }

    public function testItDispatchesNoEventWhenThePasskeyIsNotDeleted(): void
    {
        try {
            $this->createAction($this->createPasskey(self::createAdmin(1)), loggedInUser: self::createAdmin(2))($this->createRequest(self::VALID_TOKEN), 7);
        } catch (NotFoundHttpException) {
        }

        self::assertSame([], $this->dispatchedEvents);
    }

    public function testItAnswersAnUnknownPasskeyWithNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createAction(null, loggedInUser: self::createAdmin(1))($this->createRequest(self::VALID_TOKEN), 7);
    }

    private function createAction(?AdminPasskey $passkey, AdminUserInterface $loggedInUser): DeletePasskeyAction
    {
        $repository = $this->createStub(AdminPasskeyRepositoryInterface::class);
        $repository->method('find')->willReturnCallback(static fn (mixed $id): ?AdminPasskey => 7 === $id ? $passkey : null);

        $authorizationChecker = $this->createAuthorizationChecker($loggedInUser);

        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('isTokenValid')->willReturnCallback(
            static fn (CsrfToken $token): bool => DeletePasskeyAction::CSRF_TOKEN_PREFIX . '7' === $token->getId() && self::VALID_TOKEN === $token->getValue(),
        );

        return new DeletePasskeyAction($repository, $this->entityManager, $authorizationChecker, $csrfTokenManager, $this->createEventDispatcher());
    }

    private function createRequest(string $csrfToken): Request
    {
        return new Request(request: ['_csrf_token' => $csrfToken]);
    }

    private static function createAdmin(int $id): AdminUserInterface
    {
        $adminUser = new AdminUser();
        (new \ReflectionProperty($adminUser, 'id'))->setValue($adminUser, $id);

        return $adminUser;
    }

    private function createPasskey(AdminUserInterface $owner): AdminPasskey
    {
        return new AdminPasskey($owner, CredentialRecord::create(
            publicKeyCredentialId: 'credential-id',
            type: 'public-key',
            transports: [],
            attestationType: 'none',
            trustPath: EmptyTrustPath::create(),
            aaguid: Uuid::fromString('00000000-0000-0000-0000-000000000000'),
            credentialPublicKey: 'public-key',
            userHandle: 'user-handle',
            counter: 0,
        ), new \DateTimeImmutable());
    }
}
