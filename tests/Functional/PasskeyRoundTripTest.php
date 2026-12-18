<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Functional;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyAddedEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyLoginEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\HttpFoundation\Response;
use Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Functional\WebAuthn\VirtualAuthenticator;

/**
 * Registers a passkey and signs in with it through the WebAuthn endpoints, with a software authenticator
 * answering the options the way the browser does in the Stimulus controllers (assets/admin/controllers/).
 */
final class PasskeyRoundTripTest extends FunctionalTestCase
{
    public function testAnAdminRegistersAPasskeyAndSignsInWithIt(): void
    {
        $alice = $this->createAdmin('alice');
        $authenticator = new VirtualAuthenticator();

        $this->registerPasskey($alice, $authenticator, 'Virtual key');

        $events = $this->getRecordedPasskeyEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(PasskeyAddedEvent::class, $events[0]);
        self::assertSame('Virtual key', $events[0]->getPasskey()->getName());
        self::assertSame($alice->getId(), $events[0]->getAdminUser()->getId());

        $passkeys = $this->findPasskeysOf($alice);
        self::assertCount(1, $passkeys);
        self::assertSame('Virtual key', $passkeys[0]->getName());
        self::assertNull($passkeys[0]->getLastUsedAt());

        /** @var UserHandleGeneratorInterface $userHandleGenerator */
        $userHandleGenerator = static::getContainer()->get(UserHandleGeneratorInterface::class);
        self::assertSame($userHandleGenerator->generate($alice), $passkeys[0]->getUserHandle());

        $this->client->restart();
        $this->signInWithPasskey($authenticator);

        self::assertResponseIsSuccessful();
        self::assertSame(['status' => 'ok', 'redirect' => '/admin/'], $this->decodeJsonResponse());

        $events = $this->getRecordedPasskeyEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(PasskeyLoginEvent::class, $events[0]);
        self::assertSame($passkeys[0]->getId(), $events[0]->getPasskey()->getId());
        self::assertSame($alice->getId(), $events[0]->getAdminUser()->getId());

        self::assertNotNull($this->findPasskeysOf($alice)[0]->getLastUsedAt());

        $this->assertSignedInAs($alice);
    }

    public function testThePasskeySignsInItsOwnerEvenWhenItsUsernameIsTheEmailOfAnotherAdmin(): void
    {
        // Sylius' user provider looks e-mail-like identifiers up by e-mail: it would load Bob for Alice's passkey.
        $bob = $this->createAdmin('bob');
        $alice = $this->createAdmin('alice', (string) $bob->getEmail());
        $authenticator = new VirtualAuthenticator();

        $this->registerPasskey($alice, $authenticator);
        $this->client->restart();
        $this->signInWithPasskey($authenticator);

        self::assertResponseIsSuccessful();
        $this->assertSignedInAs($alice);
    }

    public function testAnUnknownPasskeyCannotSignIn(): void
    {
        $alice = $this->createAdmin('alice');
        $authenticator = new VirtualAuthenticator();
        $this->registerPasskey($alice, $authenticator);

        // The passkey is deleted on the server, but still present in the authenticator.
        $entityManager = $this->getEntityManager();
        $entityManager->remove($this->findPasskeysOf($alice)[0]);
        $entityManager->flush();

        $this->client->restart();
        $this->signInWithPasskey($authenticator);

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $this->client->request('GET', $this->accountUrl($alice));
        self::assertResponseRedirects('https://localhost/admin/login');
    }

    public function testASignInAssertionCannotBeReplayed(): void
    {
        $alice = $this->createAdmin('alice');
        $authenticator = new VirtualAuthenticator();
        $this->registerPasskey($alice, $authenticator);

        $this->client->restart();
        $this->postJson('/admin/login/passkey/options', []);
        $assertion = $authenticator->get($this->decodeJsonResponse());

        $this->postJson('/admin/login/passkey', $assertion);
        self::assertResponseIsSuccessful();

        // Same session: the options of the challenge were redeemed by the first sign-in.
        $this->postJson('/admin/login/passkey', $assertion);
        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testRegistrationOptionsCannotBeUsedToSignIn(): void
    {
        $alice = $this->createAdmin('alice');
        $authenticator = new VirtualAuthenticator();
        $this->registerPasskey($alice, $authenticator);

        $this->postJson('/admin/passkeys/options', []);
        $assertion = $authenticator->get($this->decodeJsonResponse());

        // Same session: the options exist, but were issued by the registration endpoint, not by the firewall.
        $this->postJson('/admin/login/passkey', $assertion);

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    private function registerPasskey(AdminUserInterface $adminUser, VirtualAuthenticator $authenticator, ?string $name = null): void
    {
        $this->loginAs($adminUser);

        $this->postJson('/admin/passkeys/options', []);
        self::assertResponseIsSuccessful();
        $options = $this->decodeJsonResponse();
        $authenticatorSelection = $options['authenticatorSelection'] ?? null;
        self::assertIsArray($authenticatorSelection);
        self::assertSame('required', $authenticatorSelection['residentKey'] ?? null);
        self::assertSame('required', $authenticatorSelection['userVerification'] ?? null);

        $this->postJson('/admin/passkeys', [...$authenticator->create($options), 'name' => $name]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
    }

    private function signInWithPasskey(VirtualAuthenticator $authenticator): void
    {
        $this->postJson('/admin/login/passkey/options', []);
        self::assertResponseIsSuccessful();
        $options = $this->decodeJsonResponse();
        // Discoverable credentials: the server does not ask for a username nor list the passkeys.
        self::assertEmpty($options['allowCredentials'] ?? []);

        $this->postJson('/admin/login/passkey', $authenticator->get($options));
    }

    private function assertSignedInAs(AdminUserInterface $adminUser): void
    {
        // The passkey management section is only shown on the account of the signed-in admin.
        $this->client->request('GET', $this->accountUrl($adminUser));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller="opencolibri--admin-passkey-management"]');
    }

    /** @param array<string, mixed> $data */
    private function postJson(string $path, array $data): void
    {
        $this->client->request(
            'POST',
            $path,
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: json_encode($data, \JSON_THROW_ON_ERROR),
        );
    }

    /** @return array<string, mixed> */
    private function decodeJsonResponse(): array
    {
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $data;
    }
}
