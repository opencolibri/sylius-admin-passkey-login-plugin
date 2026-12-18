<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Functional;

use Doctrine\ORM\EntityManagerInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\AdminPasskeyEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionFactoryInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Uid\Uuid;
use Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\EventSubscriber\PasskeyEventRecorder;
use Webauthn\CredentialRecord;
use Webauthn\TrustPath\EmptyTrustPath;

abstract class FunctionalTestCase extends WebTestCase
{
    /** Every admin user created by the tests uses this e-mail domain, so they can be removed afterwards. */
    protected const EMAIL_DOMAIN = 'passkey-plugin.test';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        // WebAuthn requires a secure origin: every request is sent over HTTPS to "localhost".
        $this->client = static::createClient([], ['HTTPS' => 'on', 'HTTP_HOST' => 'localhost']);

        $this->purge();
    }

    protected function tearDown(): void
    {
        $this->purge();

        parent::tearDown();
    }

    protected function createAdmin(string $name, ?string $username = null): AdminUserInterface
    {
        /** @var FactoryInterface<AdminUserInterface> $factory */
        $factory = static::getContainer()->get('sylius.factory.admin_user');

        $adminUser = $factory->createNew();
        $adminUser->setUsername($username ?? $name);
        $adminUser->setEmail(sprintf('%s@%s', $name, self::EMAIL_DOMAIN));
        $adminUser->setPlainPassword('sylius');
        $adminUser->setFirstName(ucfirst($name));
        $adminUser->setLastName('Admin');
        $adminUser->setLocaleCode('en_US');
        $adminUser->setEnabled(true);

        $entityManager = $this->getEntityManager();
        $entityManager->persist($adminUser);
        $entityManager->flush();

        return $adminUser;
    }

    protected function createPasskey(AdminUserInterface $adminUser, ?string $name = null): AdminPasskey
    {
        /** @var UserHandleGeneratorInterface $userHandleGenerator */
        $userHandleGenerator = static::getContainer()->get(UserHandleGeneratorInterface::class);

        $passkey = new AdminPasskey(
            $adminUser,
            CredentialRecord::create(
                publicKeyCredentialId: random_bytes(32),
                type: 'public-key',
                transports: ['internal'],
                attestationType: 'none',
                trustPath: EmptyTrustPath::create(),
                aaguid: Uuid::fromString('00000000-0000-0000-0000-000000000000'),
                credentialPublicKey: random_bytes(77),
                userHandle: $userHandleGenerator->generate($adminUser),
                counter: 0,
            ),
            new \DateTimeImmutable(),
        );
        $passkey->setName($name);

        $entityManager = $this->getEntityManager();
        $entityManager->persist($passkey);
        $entityManager->flush();

        return $passkey;
    }

    protected function accountUrl(AdminUserInterface $adminUser): string
    {
        $id = $adminUser->getId();
        self::assertIsInt($id);

        return sprintf('/admin/users/%d/edit', $id);
    }

    protected function loginAs(AdminUserInterface $adminUser): void
    {
        $this->client->loginUser($adminUser, 'admin');
    }

    /** Generates a CSRF token in the session of the client, as a page rendering csrf_token() would. */
    protected function generateCsrfToken(string $tokenId): string
    {
        $container = static::getContainer();

        /** @var SessionFactoryInterface $sessionFactory */
        $sessionFactory = $container->get('session.factory');
        $session = $sessionFactory->createSession();

        $cookie = $this->client->getCookieJar()->get($session->getName(), '/', 'localhost');
        if (null !== $cookie) {
            $session->setId($cookie->getValue());
        }

        // The token manager namespaces the tokens of secure requests: build the request the client would send.
        $request = Request::create('https://localhost/');
        $request->setSession($session);

        /** @var RequestStack $requestStack */
        $requestStack = $container->get('request_stack');
        $requestStack->push($request);

        try {
            /** @var CsrfTokenManagerInterface $csrfTokenManager */
            $csrfTokenManager = $container->get('security.csrf.token_manager');
            $token = $csrfTokenManager->getToken($tokenId)->getValue();
        } finally {
            $requestStack->pop();
        }

        $session->save();
        if (null === $cookie) {
            $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId(), domain: 'localhost'));
        }

        return $token;
    }

    /**
     * The passkey events dispatched during the last request of the client.
     *
     * @return list<AdminPasskeyEvent>
     */
    protected function getRecordedPasskeyEvents(): array
    {
        /** @var PasskeyEventRecorder $recorder */
        $recorder = static::getContainer()->get(PasskeyEventRecorder::class);

        return $recorder->getEvents();
    }

    protected function findPasskey(int $id): ?AdminPasskey
    {
        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        return $entityManager->find(AdminPasskey::class, $id);
    }

    /** @return list<AdminPasskey> */
    protected function findPasskeysOf(AdminUserInterface $adminUser): array
    {
        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        /** @var list<AdminPasskey> $passkeys */
        $passkeys = $entityManager->getRepository(AdminPasskey::class)->findBy(['adminUser' => $adminUser->getId()]);

        return $passkeys;
    }

    protected function getEntityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');

        return $entityManager;
    }

    private function purge(): void
    {
        $entityManager = $this->getEntityManager();
        $adminUserClass = static::getContainer()->getParameter('sylius.model.admin_user.class');
        self::assertIsString($adminUserClass);

        // Passkeys are removed with their admin user (ON DELETE CASCADE).
        $entityManager->createQuery(sprintf('DELETE FROM %s passkey', AdminPasskey::class))->execute();
        $entityManager->createQuery(sprintf('DELETE FROM %s adminUser WHERE adminUser.email LIKE :email', $adminUserClass))
            ->setParameter('email', '%@' . self::EMAIL_DOMAIN)
            ->execute()
        ;
        $entityManager->clear();
    }
}
