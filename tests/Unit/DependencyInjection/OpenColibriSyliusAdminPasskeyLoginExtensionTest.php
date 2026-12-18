<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\DependencyInjection;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Configuration;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\OpenColibriSyliusAdminPasskeyLoginExtension;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\OpenColibriSyliusAdminPasskeyLoginPlugin;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactory;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class OpenColibriSyliusAdminPasskeyLoginExtensionTest extends TestCase
{
    public function testTheAliasIsTheServicePrefix(): void
    {
        self::assertSame('opencolibri_sylius_admin_passkey_login', (new OpenColibriSyliusAdminPasskeyLoginExtension())->getAlias());
    }

    public function testThePluginReturnsTheExtension(): void
    {
        $plugin = new OpenColibriSyliusAdminPasskeyLoginPlugin();

        $extension = $plugin->getContainerExtension();

        self::assertInstanceOf(OpenColibriSyliusAdminPasskeyLoginExtension::class, $extension);
        self::assertSame($extension, $plugin->getContainerExtension());
    }

    public function testTheConfigurationRootIsTheAlias(): void
    {
        $tree = (new Configuration())->getConfigTreeBuilder()->buildTree();

        self::assertSame('opencolibri_sylius_admin_passkey_login', $tree->getName());
    }

    public function testTheAdminPasskeyResourceHasDefaultClasses(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        self::assertSame([
            'model' => AdminPasskey::class,
            'interface' => AdminPasskeyInterface::class,
            'repository' => AdminPasskeyRepository::class,
            'factory' => AdminPasskeyFactory::class,
        ], $config['resources']['admin_passkey']['classes']);
    }

    public function testTheAdminPasskeyModelCanBeReplaced(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [
            ['resources' => ['admin_passkey' => ['classes' => ['model' => 'App\\Entity\\AdminPasskey']]]],
        ]);

        self::assertSame('App\\Entity\\AdminPasskey', $config['resources']['admin_passkey']['classes']['model']);
        self::assertSame(AdminPasskeyRepository::class, $config['resources']['admin_passkey']['classes']['repository']);
    }

    public function testTheOptionsHaveDefaults(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        self::assertSame('admin', $config['firewall']);
        self::assertSame('opencolibri_admin_passkey', $config['profile']);
        self::assertSame('%kernel.secret%', $config['user_handle_secret']);
        self::assertSame(['default_target' => 'sylius_admin_dashboard', 'admin_user_update' => 'sylius_admin_admin_user_update'], $config['routes']);
    }

    public function testTheOptionsAreExposedAsParameters(): void
    {
        $container = new ContainerBuilder();

        (new OpenColibriSyliusAdminPasskeyLoginExtension())->load([[
            'firewall' => 'backoffice',
            'profile' => 'custom_profile',
            'user_handle_secret' => '%env(PASSKEY_USER_HANDLE_SECRET)%',
            'routes' => ['default_target' => 'app_dashboard', 'admin_user_update' => 'app_admin_user'],
        ]], $container);

        self::assertSame('backoffice', $container->getParameter('opencolibri_sylius_admin_passkey_login.firewall'));
        self::assertSame('custom_profile', $container->getParameter('opencolibri_sylius_admin_passkey_login.profile'));
        self::assertSame('%env(PASSKEY_USER_HANDLE_SECRET)%', $container->getParameter('opencolibri_sylius_admin_passkey_login.user_handle_secret'));
        self::assertSame('app_dashboard', $container->getParameter('opencolibri_sylius_admin_passkey_login.routes.default_target'));
        self::assertSame('app_admin_user', $container->getParameter('opencolibri_sylius_admin_passkey_login.routes.admin_user_update'));
    }

    public function testTheWebauthnDefaultsUseTheConfiguredProfile(): void
    {
        $container = new ContainerBuilder();
        $container->prependExtensionConfig('opencolibri_sylius_admin_passkey_login', ['profile' => 'custom_profile']);

        (new OpenColibriSyliusAdminPasskeyLoginExtension())->prepend($container);

        $webauthn = $container->getExtensionConfig('webauthn')[0];
        self::assertSame(['custom_profile'], array_keys($webauthn['creation_profiles']));
        self::assertSame(['custom_profile'], array_keys($webauthn['request_profiles']));
        self::assertSame(['custom_profile'], array_keys($webauthn['controllers']['creation']));
        self::assertSame('custom_profile', $webauthn['controllers']['creation']['custom_profile']['profile']);
        self::assertSame('required', $webauthn['creation_profiles']['custom_profile']['authenticator_selection_criteria']['resident_key']);
    }

    public function testTheUserHandleSecretCannotBeEmpty(): void
    {
        $this->expectException(\Symfony\Component\Config\Definition\Exception\InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [['user_handle_secret' => '']]);
    }
}
