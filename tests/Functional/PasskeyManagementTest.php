<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Functional;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller\DeletePasskeyAction;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyDeletedEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyRenamedEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

final class PasskeyManagementTest extends FunctionalTestCase
{
    public function testTheLoginPageOffersToSignInWithAPasskey(): void
    {
        $crawler = $this->client->request('GET', '/admin/login');

        self::assertResponseIsSuccessful();
        $container = $crawler->filter('[data-controller="opencolibri--admin-passkey-login"]');
        self::assertCount(1, $container);
        self::assertSame('/admin/login/passkey/options', $container->attr('data-opencolibri--admin-passkey-login-options-url-value'));
        self::assertSame('/admin/login/passkey', $container->attr('data-opencolibri--admin-passkey-login-result-url-value'));
        self::assertSelectorExists('[data-opencolibri--admin-passkey-login-target="button"]');
    }

    public function testTheOwnAccountListsAndManagesItsPasskeys(): void
    {
        $alice = $this->createAdmin('alice');
        $passkey = $this->createPasskey($alice, 'MacBook Touch ID');
        $this->loginAs($alice);

        $crawler = $this->client->request('GET', $this->accountUrl($alice));

        self::assertResponseIsSuccessful();
        // The core personal information section is still rendered next to the passkeys.
        $cardTitles = $crawler->filter('.card-title')->each(static fn ($title): string => trim($title->text()));
        self::assertContains('Personal information', $cardTitles);
        self::assertContains('Passkeys', $cardTitles);

        $section = $crawler->filter('[data-controller="opencolibri--admin-passkey-management"]');
        self::assertCount(1, $section);
        self::assertSame('/admin/passkeys/options', $section->attr('data-opencolibri--admin-passkey-management-options-url-value'));
        self::assertSame('/admin/passkeys', $section->attr('data-opencolibri--admin-passkey-management-result-url-value'));
        self::assertStringContainsString('MacBook Touch ID', $section->text());
        self::assertCount(1, $section->filter(sprintf('a[href="/admin/passkeys/%d/rename"]', $passkey->getId())));
        self::assertSame(
            sprintf('/admin/passkeys/%d/delete', $passkey->getId()),
            $section->filter('[data-action*="opencolibri--admin-passkey-management#delete"]')->attr('data-opencolibri--admin-passkey-management-url-param'),
        );
        self::assertSelectorExists('[data-opencolibri--admin-passkey-management-target="add"]');
    }

    public function testAnotherAdminAccountOnlyShowsANotice(): void
    {
        $alice = $this->createAdmin('alice');
        $bob = $this->createAdmin('bob');
        $this->createPasskey($bob, 'Bob YubiKey');
        $this->loginAs($alice);

        $crawler = $this->client->request('GET', $this->accountUrl($bob));

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-controller="opencolibri--admin-passkey-management"]');
        self::assertSelectorTextContains('body', 'Passkeys can only be managed by the administrator while signed in to their own account.');
        self::assertStringNotContainsString('Bob YubiKey', (string) $this->client->getResponse()->getContent());
    }

    public function testTheAdministratorsGridShowsWhetherAnAdminHasAPasskey(): void
    {
        $alice = $this->createAdmin('alice');
        $this->loginAs($alice);

        $crawler = $this->client->request('GET', '/admin/users/');

        self::assertResponseIsSuccessful();
        self::assertContains('Passkey', $crawler->filter('thead th')->each(static fn ($th): string => trim($th->text())));
    }

    public function testAnAdminDeletesTheirOwnPasskey(): void
    {
        $alice = $this->createAdmin('alice');
        $passkey = $this->createPasskey($alice);
        $passkeyId = (int) $passkey->getId();
        $this->loginAs($alice);

        $crawler = $this->client->request('GET', $this->accountUrl($alice));
        $csrfToken = (string) $crawler->filter('[data-action*="opencolibri--admin-passkey-management#delete"]')->attr('data-opencolibri--admin-passkey-management-csrf-token-param');

        $this->client->request('POST', sprintf('/admin/passkeys/%d/delete', $passkeyId), ['_csrf_token' => $csrfToken]);

        self::assertResponseIsSuccessful();
        self::assertSame(['status' => 'ok'], json_decode((string) $this->client->getResponse()->getContent(), true));

        $events = $this->getRecordedPasskeyEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(PasskeyDeletedEvent::class, $events[0]);
        self::assertSame($passkeyId, $events[0]->getPasskeyId());
        self::assertSame($alice->getId(), $events[0]->getAdminUser()->getId());

        self::assertNull($this->findPasskey($passkeyId));
    }

    public function testDeletingAPasskeyRequiresAValidCsrfToken(): void
    {
        $alice = $this->createAdmin('alice');
        $passkeyId = (int) $this->createPasskey($alice)->getId();
        $this->loginAs($alice);

        $this->client->request('POST', sprintf('/admin/passkeys/%d/delete', $passkeyId), ['_csrf_token' => 'invalid']);
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $this->client->request('POST', sprintf('/admin/passkeys/%d/delete', $passkeyId));
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertSame([], $this->getRecordedPasskeyEvents());

        self::assertNotNull($this->findPasskey($passkeyId));
    }

    public function testAnAdminCannotDeleteThePasskeyOfAnotherAdmin(): void
    {
        $alice = $this->createAdmin('alice');
        $bob = $this->createAdmin('bob');
        $passkeyId = (int) $this->createPasskey($bob)->getId();
        $this->loginAs($alice);

        $csrfToken = $this->generateCsrfToken(DeletePasskeyAction::CSRF_TOKEN_PREFIX . $passkeyId);
        $this->client->request('POST', sprintf('/admin/passkeys/%d/delete', $passkeyId), ['_csrf_token' => $csrfToken]);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertSame([], $this->getRecordedPasskeyEvents());
        self::assertNotNull($this->findPasskey($passkeyId));
    }

    public function testDeletingAnUnknownPasskeyReturnsNotFound(): void
    {
        $alice = $this->createAdmin('alice');
        $this->loginAs($alice);

        $csrfToken = $this->generateCsrfToken(DeletePasskeyAction::CSRF_TOKEN_PREFIX . '999999');
        $this->client->request('POST', '/admin/passkeys/999999/delete', ['_csrf_token' => $csrfToken]);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testAnAdminRenamesTheirOwnPasskey(): void
    {
        $alice = $this->createAdmin('alice');
        $passkeyId = (int) $this->createPasskey($alice, 'Old name')->getId();
        $this->loginAs($alice);

        $crawler = $this->client->request('GET', sprintf('/admin/passkeys/%d/rename', $passkeyId));
        self::assertResponseIsSuccessful();
        self::assertInputValueSame('opencolibri_admin_passkey_rename[name]', 'Old name');

        $form = $crawler->filter('form[name="opencolibri_admin_passkey_rename"]')->form([
            'opencolibri_admin_passkey_rename[name]' => '  Work laptop  ',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects($this->accountUrl($alice));

        $events = $this->getRecordedPasskeyEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(PasskeyRenamedEvent::class, $events[0]);
        self::assertSame('Old name', $events[0]->getPreviousName());
        self::assertSame('Work laptop', $events[0]->getPasskey()->getName());

        self::assertSame('Work laptop', $this->findPasskey($passkeyId)?->getName());
    }

    public function testRenamingAPasskeyWithABlankNameRemovesItsName(): void
    {
        $alice = $this->createAdmin('alice');
        $passkeyId = (int) $this->createPasskey($alice, 'Old name')->getId();
        $this->loginAs($alice);

        $crawler = $this->client->request('GET', sprintf('/admin/passkeys/%d/rename', $passkeyId));
        $this->client->submit($crawler->filter('form[name="opencolibri_admin_passkey_rename"]')->form([
            'opencolibri_admin_passkey_rename[name]' => '   ',
        ]));

        self::assertResponseRedirects();
        self::assertNull($this->findPasskey($passkeyId)?->getName());
    }

    public function testAnAdminCannotRenameThePasskeyOfAnotherAdmin(): void
    {
        $alice = $this->createAdmin('alice');
        $bob = $this->createAdmin('bob');
        $passkeyId = (int) $this->createPasskey($bob, 'Bob YubiKey')->getId();
        $this->loginAs($alice);

        $this->client->request('GET', sprintf('/admin/passkeys/%d/rename', $passkeyId));
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->client->request('POST', sprintf('/admin/passkeys/%d/rename', $passkeyId), [
            'opencolibri_admin_passkey_rename' => ['name' => 'Hijacked'],
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertSame([], $this->getRecordedPasskeyEvents());

        self::assertSame('Bob YubiKey', $this->findPasskey($passkeyId)?->getName());
    }

    #[DataProvider('provideManagementEndpoints')]
    public function testManagementEndpointsRequireAnAuthenticatedAdmin(string $method, string $path): void
    {
        $alice = $this->createAdmin('alice');
        $passkeyId = (int) $this->createPasskey($alice, 'MacBook')->getId();

        $this->client->request($method, sprintf($path, $passkeyId), server: ['CONTENT_TYPE' => 'application/json'], content: '{}');

        self::assertResponseRedirects('https://localhost/admin/login');
        self::assertSame('MacBook', $this->findPasskey($passkeyId)?->getName());
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideManagementEndpoints(): iterable
    {
        yield 'delete' => ['POST', '/admin/passkeys/%d/delete'];
        yield 'rename page' => ['GET', '/admin/passkeys/%d/rename'];
        yield 'rename' => ['POST', '/admin/passkeys/%d/rename'];
        yield 'registration options' => ['POST', '/admin/passkeys/options'];
        yield 'registration result' => ['POST', '/admin/passkeys'];
    }
}
