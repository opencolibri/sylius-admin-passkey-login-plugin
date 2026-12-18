<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Twig;

use PHPUnit\Framework\TestCase;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker\AdminPasskeyChecker;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Twig\AdminPasskeyExtension;
use Sylius\Component\Core\Model\AdminUser;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\TwigFunction;

final class AdminPasskeyExtensionTest extends TestCase
{
    public function testItRegistersItsFunctionsWithTheShortPrefix(): void
    {
        $names = array_map(
            static fn (TwigFunction $function): string => $function->getName(),
            $this->createExtension($this->createStub(UrlGeneratorInterface::class))->getFunctions(),
        );

        self::assertSame(
            [
                'opencolibri_admin_passkeys',
                'opencolibri_admin_passkey_exists',
                'opencolibri_admin_passkey_login_urls',
                'opencolibri_admin_passkey_registration_urls',
                'opencolibri_admin_passkey_admin_user_path',
            ],
            $names,
        );
    }

    public function testItReturnsTheLoginUrlsOfTheAdminFirewall(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnMap([
            ['webauthn.controller.security.admin.request.options', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/login/passkey/options'],
            ['webauthn.controller.security.admin.request.result', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/login/passkey'],
        ]);

        self::assertSame(
            ['options' => '/admin/login/passkey/options', 'result' => '/admin/login/passkey'],
            $this->createExtension($urlGenerator)->getLoginUrls(),
        );
    }

    public function testItReturnsTheLoginUrlsOfTheConfiguredFirewall(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnMap([
            ['webauthn.controller.security.backoffice.request.options', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/backoffice/login/passkey/options'],
            ['webauthn.controller.security.backoffice.request.result', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/backoffice/login/passkey'],
        ]);

        self::assertSame(
            ['options' => '/backoffice/login/passkey/options', 'result' => '/backoffice/login/passkey'],
            $this->createExtension($urlGenerator, firewallName: 'backoffice')->getLoginUrls(),
        );
    }

    public function testItReturnsTheRegistrationUrlsOfTheConfiguredProfile(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnMap([
            ['webauthn.controller.creation.request.custom_profile', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/passkeys/options'],
            ['webauthn.controller.creation.response.custom_profile', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/passkeys'],
        ]);

        self::assertSame(
            ['options' => '/admin/passkeys/options', 'result' => '/admin/passkeys'],
            $this->createExtension($urlGenerator, profile: 'custom_profile')->getRegistrationUrls(),
        );
    }

    public function testItReturnsThePathOfTheAdminUserPage(): void
    {
        $adminUser = new AdminUser();
        (new \ReflectionProperty($adminUser, 'id'))->setValue($adminUser, 7);

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnMap([
            ['app_admin_user_passkeys', ['id' => 7], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/users/7/passkeys'],
        ]);

        self::assertSame(
            '/admin/users/7/passkeys',
            $this->createExtension($urlGenerator, adminUserUpdateRoute: 'app_admin_user_passkeys')->getAdminUserPath($adminUser),
        );
    }

    public function testItReturnsNullWhenTheFirewallIsNotConfigured(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willThrowException(new RouteNotFoundException());

        self::assertNull($this->createExtension($urlGenerator)->getLoginUrls());
    }

    private function createExtension(
        UrlGeneratorInterface $urlGenerator,
        string $firewallName = 'admin',
        string $profile = 'opencolibri_admin_passkey',
        string $adminUserUpdateRoute = 'sylius_admin_admin_user_update',
    ): AdminPasskeyExtension {
        $repository = $this->createStub(AdminPasskeyRepositoryInterface::class);

        return new AdminPasskeyExtension($repository, new AdminPasskeyChecker($repository), $urlGenerator, $firewallName, $profile, $adminUserUpdateRoute);
    }
}
