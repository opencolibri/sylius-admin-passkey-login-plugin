<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\DependencyInjection;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Configuration;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\OpenColibriSyliusAdminPasskeyLoginExtension;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\OpenColibriSyliusAdminPasskeyLoginPlugin;
use PHPUnit\Framework\TestCase;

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
}
