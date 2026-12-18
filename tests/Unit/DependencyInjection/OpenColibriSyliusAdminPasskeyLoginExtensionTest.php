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
}
