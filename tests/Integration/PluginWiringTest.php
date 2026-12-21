<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Integration;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker\AdminPasskeyChecker;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker\AdminPasskeyCheckerInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller\DeletePasskeyAction;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Controller\RenamePasskeyAction;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactory;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyCredentialRecordRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareCredentialRecordRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\RegisteringFirewallAwareUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyAuthenticationSuccessHandler;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyCreationSuccessHandler;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\PasskeyUserLoaderListener;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGenerator;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\UserHandleGeneratorInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Twig\AdminPasskeyExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use Sylius\TwigHooks\Hookable\AbstractHookable;
use Sylius\TwigHooks\Hookable\HookableTemplate;
use Sylius\TwigHooks\Registry\HookablesRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Twig\Environment;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;

final class PluginWiringTest extends KernelTestCase
{
    /** @return iterable<string, array{string, class-string}> */
    public static function provideServices(): iterable
    {
        yield 'user handle generator' => ['opencolibri_sylius_admin_passkey_login.security.user_handle_generator', UserHandleGenerator::class];
        yield 'user handle generator interface' => [UserHandleGeneratorInterface::class, UserHandleGenerator::class];
        yield 'passkey repository' => ['opencolibri_sylius_admin_passkey_login.repository.admin_passkey', AdminPasskeyRepository::class];
        yield 'passkey repository interface' => [AdminPasskeyRepositoryInterface::class, AdminPasskeyRepository::class];
        yield 'passkey factory' => ['opencolibri_sylius_admin_passkey_login.factory.admin_passkey', AdminPasskeyFactory::class];
        yield 'passkey factory interface' => [AdminPasskeyFactoryInterface::class, AdminPasskeyFactory::class];
        yield 'credential record repository' => ['opencolibri_sylius_admin_passkey_login.repository.admin_passkey_credential_record', AdminPasskeyCredentialRecordRepository::class];
        yield 'user entity repository' => ['opencolibri_sylius_admin_passkey_login.repository.admin_passkey_user_entity', AdminPasskeyUserEntityRepository::class];
        yield 'creation success handler' => ['opencolibri_sylius_admin_passkey_login.security.passkey_creation_success_handler', PasskeyCreationSuccessHandler::class];
        yield 'authentication success handler' => ['opencolibri_sylius_admin_passkey_login.security.passkey_authentication_success_handler', PasskeyAuthenticationSuccessHandler::class];
        yield 'user loader listener' => ['opencolibri_sylius_admin_passkey_login.security.passkey_user_loader_listener', PasskeyUserLoaderListener::class];
        yield 'delete controller' => ['opencolibri_sylius_admin_passkey_login.controller.delete_passkey', DeletePasskeyAction::class];
        yield 'rename controller' => ['opencolibri_sylius_admin_passkey_login.controller.rename_passkey', RenamePasskeyAction::class];
        yield 'passkey checker' => ['opencolibri_sylius_admin_passkey_login.checker.admin_passkey', AdminPasskeyChecker::class];
        yield 'passkey checker interface' => [AdminPasskeyCheckerInterface::class, AdminPasskeyChecker::class];
        yield 'twig extension' => ['opencolibri_sylius_admin_passkey_login.twig.extension.admin_passkey', AdminPasskeyExtension::class];
    }

    /** @param class-string $class */
    #[DataProvider('provideServices')]
    public function testTheServicesAreRegistered(string $id, string $class): void
    {
        self::assertInstanceOf($class, self::getContainer()->get($id));
    }

    public function testTheWebauthnBundleUsesThePluginRepositories(): void
    {
        $container = self::getContainer();

        // The repositories configured in the WebAuthn bundle are decorated, see WebauthnRepositoriesTest.
        self::assertInstanceOf(FirewallAwareCredentialRecordRepository::class, $container->get(CredentialRecordRepositoryInterface::class));
        // The class of the user repository decorator depends on the configured repository (UserEntityRepositoryDecoratorPass).
        self::assertContains(
            $container->get(PublicKeyCredentialUserEntityRepositoryInterface::class)::class,
            [FirewallAwareUserEntityRepository::class, RegisteringFirewallAwareUserEntityRepository::class],
        );
    }

    public function testThePasskeyEntityIsMapped(): void
    {
        /** @var \Doctrine\ORM\EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');

        self::assertSame('opencolibri_admin_passkey', $entityManager->getClassMetadata(AdminPasskey::class)->getTableName());
        self::assertInstanceOf(AdminPasskeyRepository::class, $entityManager->getRepository(AdminPasskey::class));
    }

    public function testThePasskeyIsASyliusResource(): void
    {
        $container = self::getContainer();

        self::assertSame(AdminPasskey::class, $container->getParameter('opencolibri_sylius_admin_passkey_login.model.admin_passkey.class'));
        self::assertSame(
            self::getContainer()->get('doctrine.orm.entity_manager'),
            $container->get('opencolibri_sylius_admin_passkey_login.manager.admin_passkey'),
        );
    }

    public function testThePasskeyOwnerIsLoadedBeforeTheUserProvider(): void
    {
        /** @var EventDispatcherInterface $eventDispatcher */
        $eventDispatcher = self::getContainer()->get('security.event_dispatcher.admin');

        $priority = null;
        foreach ($eventDispatcher->getListeners(CheckPassportEvent::class) as $listener) {
            if (is_array($listener) && is_callable($listener) && $listener[0] instanceof PasskeyUserLoaderListener) {
                $priority = $eventDispatcher->getListenerPriority(CheckPassportEvent::class, $listener);
            }
        }

        self::assertSame(PasskeyUserLoaderListener::PRIORITY, $priority);
    }

    /** @return iterable<string, array{string, string, list<string>}> */
    public static function provideRoutes(): iterable
    {
        yield 'registration options' => ['webauthn.controller.creation.request.opencolibri_admin_passkey', '/admin/passkeys/options', ['POST']];
        yield 'registration result' => ['webauthn.controller.creation.response.opencolibri_admin_passkey', '/admin/passkeys', ['POST']];
        yield 'login options' => ['webauthn.controller.security.admin.request.options', '/admin/login/passkey/options', ['POST']];
        yield 'login result' => ['webauthn.controller.security.admin.request.result', '/admin/login/passkey', ['POST']];
        yield 'delete' => ['opencolibri_sylius_admin_passkey_login_admin_passkey_delete', '/admin/passkeys/{id}/delete', ['POST']];
        yield 'rename' => ['opencolibri_sylius_admin_passkey_login_admin_passkey_rename', '/admin/passkeys/{id}/rename', ['GET', 'POST']];
    }

    /** @param list<string> $methods */
    #[DataProvider('provideRoutes')]
    public function testTheRoutesAreRegistered(string $name, string $path, array $methods): void
    {
        /** @var RouterInterface $router */
        $router = self::getContainer()->get('router');

        $route = $router->getRouteCollection()->get($name);

        self::assertNotNull($route, sprintf('The route "%s" is not registered.', $name));
        self::assertSame($path, $route->getPath());
        self::assertSame($methods, $route->getMethods());
    }

    /** @return iterable<string, array{string}> */
    public static function providePasskeyPaths(): iterable
    {
        yield 'registration options' => ['/admin/passkeys/options'];
        yield 'registration result' => ['/admin/passkeys'];
        yield 'login options' => ['/admin/login/passkey/options'];
        yield 'login result' => ['/admin/login/passkey'];
        yield 'delete' => ['/admin/passkeys/1/delete'];
        yield 'rename' => ['/admin/passkeys/1/rename'];
    }

    #[DataProvider('providePasskeyPaths')]
    public function testThePasskeyEndpointsAreBehindTheAdminFirewall(string $path): void
    {
        /** @var FirewallMap $firewallMap */
        $firewallMap = self::getContainer()->get('security.firewall.map');

        $firewallConfig = $firewallMap->getFirewallConfig(Request::create($path, 'POST'));

        self::assertNotNull($firewallConfig);
        self::assertSame('admin', $firewallConfig->getName());
        self::assertContains('webauthn', $firewallConfig->getAuthenticators());
    }

    public function testTheLoginEndpointsAreAnonymousAndTheManagementEndpointsAreNot(): void
    {
        /** @var \Symfony\Component\Security\Http\AccessMapInterface $accessMap */
        $accessMap = self::getContainer()->get('security.access_map');

        [$loginAttributes] = $accessMap->getPatterns(Request::create('/admin/login/passkey', 'POST'));
        [$managementAttributes] = $accessMap->getPatterns(Request::create('/admin/passkeys', 'POST'));

        self::assertSame(['PUBLIC_ACCESS'], $loginAttributes);
        self::assertNotNull($managementAttributes);
        self::assertNotContains('PUBLIC_ACCESS', $managementAttributes);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function provideHookables(): iterable
    {
        yield 'login button' => [
            'sylius_admin.security.login.page.content.form',
            'passkey_login',
            '@OpenColibriSyliusAdminPasskeyLoginPlugin/admin/security/login/passkey_button.html.twig',
        ];
        yield 'personal information' => [
            'sylius_admin.admin_user.update.content.form.sections#right',
            'personal_information',
            '@SyliusAdmin/admin_user/form/sections/personal_information.html.twig',
        ];
        yield 'passkey setup' => [
            'sylius_admin.admin_user.update.content.form.sections#right',
            'passkey_setup',
            '@OpenColibriSyliusAdminPasskeyLoginPlugin/form/sections/passkey_setup.html.twig',
        ];
        yield 'rename breadcrumbs' => [
            'opencolibri_sylius_admin_passkey_login.admin.passkey.rename.content.header',
            'breadcrumbs',
            '@OpenColibriSyliusAdminPasskeyLoginPlugin/admin/passkey/rename/breadcrumbs.html.twig',
        ];
        yield 'rename title' => [
            'opencolibri_sylius_admin_passkey_login.admin.passkey.rename.content.header.title_block',
            'title',
            '@SyliusAdmin/shared/crud/update/content/header/title_block/title.html.twig',
        ];
        yield 'rename cancel' => [
            'opencolibri_sylius_admin_passkey_login.admin.passkey.rename.content.header.title_block.actions',
            'cancel',
            '@OpenColibriSyliusAdminPasskeyLoginPlugin/admin/passkey/rename/cancel.html.twig',
        ];
    }

    #[DataProvider('provideHookables')]
    public function testTheTwigHooksAreRegistered(string $hook, string $name, string $template): void
    {
        /** @var HookablesRegistry $registry */
        $registry = self::getContainer()->get('sylius_twig_hooks.registry.hookables');
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        $hookables = array_values(array_filter(
            $registry->getEnabledFor($hook),
            static fn (AbstractHookable $hookable): bool => $hookable->name === $name,
        ));

        self::assertCount(1, $hookables, sprintf('The hookable "%s" is not enabled in the hook "%s".', $name, $hook));
        self::assertInstanceOf(HookableTemplate::class, $hookables[0]);
        self::assertSame($template, $hookables[0]->template);
        self::assertTrue($twig->getLoader()->exists($template), sprintf('The template "%s" does not exist.', $template));
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function providePasskeySectionHooks(): iterable
    {
        $prefix = 'sylius_admin.admin_user.update.content.form.sections.passkey_setup';

        yield 'section' => [$prefix, ['intro', 'list', 'add_form']];
        yield 'list header' => [$prefix . '.list.header', ['name', 'created_at', 'last_used_at', 'actions']];
        yield 'list row' => [$prefix . '.list.row', ['name', 'created_at', 'last_used_at', 'actions']];
        yield 'row actions' => [$prefix . '.list.row.actions', ['rename', 'delete']];
    }

    /** @param list<string> $expectedNames */
    #[DataProvider('providePasskeySectionHooks')]
    public function testThePartsOfThePasskeySectionAreHookables(string $hook, array $expectedNames): void
    {
        /** @var HookablesRegistry $registry */
        $registry = self::getContainer()->get('sylius_twig_hooks.registry.hookables');
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        $hookables = $registry->getEnabledFor($hook);

        self::assertSame($expectedNames, array_map(static fn (AbstractHookable $hookable): string => $hookable->name, $hookables));
        foreach ($hookables as $hookable) {
            self::assertInstanceOf(HookableTemplate::class, $hookable);
            self::assertTrue($twig->getLoader()->exists($hookable->template), sprintf('The template "%s" does not exist.', $hookable->template));
        }
    }

    public function testThePasskeySectionComesAfterThePersonalInformation(): void
    {
        /** @var HookablesRegistry $registry */
        $registry = self::getContainer()->get('sylius_twig_hooks.registry.hookables');

        $names = array_map(
            static fn (AbstractHookable $hookable): string => $hookable->name,
            $registry->getEnabledFor('sylius_admin.admin_user.update.content.form.sections#right'),
        );

        self::assertLessThan(array_search('passkey_setup', $names, true), array_search('personal_information', $names, true));
    }

    public function testTheShowActionIsDisabledOnTheRenamePage(): void
    {
        /** @var HookablesRegistry $registry */
        $registry = self::getContainer()->get('sylius_twig_hooks.registry.hookables');

        $names = array_map(
            static fn (AbstractHookable $hookable): string => $hookable->name,
            $registry->getEnabledFor('opencolibri_sylius_admin_passkey_login.admin.passkey.rename.content.header.title_block.actions'),
        );

        self::assertNotContains('show', $names);
    }

    public function testTheTwigFunctionsAreRegistered(): void
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        foreach (['opencolibri_admin_passkeys', 'opencolibri_admin_passkey_exists', 'opencolibri_admin_passkey_login_urls'] as $function) {
            self::assertNotNull($twig->getFunction($function), sprintf('The Twig function "%s" is not registered.', $function));
        }
    }

    public function testTheAdministratorsGridHasAPasskeyColumn(): void
    {
        /** @var \Sylius\Component\Grid\Provider\GridProviderInterface $gridProvider */
        $gridProvider = self::getContainer()->get('sylius.grid.provider');

        self::assertTrue($gridProvider->get('sylius_admin_admin_user')->hasField('has_passkey'));
    }
}
