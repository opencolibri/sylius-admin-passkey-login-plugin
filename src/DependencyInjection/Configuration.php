<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Factory\AdminPasskeyFactory;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepository;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public const DEFAULT_FIREWALL = 'admin';

    public const DEFAULT_PROFILE = 'opencolibri_admin_passkey';

    public const DEFAULT_TARGET_ROUTE = 'sylius_admin_dashboard';

    public const DEFAULT_ADMIN_USER_UPDATE_ROUTE = 'sylius_admin_admin_user_update';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(OpenColibriSyliusAdminPasskeyLoginExtension::ALIAS);

        $rootNode = $treeBuilder->getRootNode();
        $this->addPasskeySection($rootNode);
        $this->addResourcesSection($rootNode);

        return $treeBuilder;
    }

    private function addPasskeySection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->scalarNode('firewall')
                    ->info('Name of the firewall with the passkey login, as configured in security.yaml. Requests of this firewall use the admin passkeys and admin users, and PasskeyUserLoaderListener only acts on it: with a name that does not match the firewall, the passkey login fails. Also used to build the URLs of the login button.')
                    ->defaultValue(self::DEFAULT_FIREWALL)
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('profile')
                    ->info('Name of the WebAuthn creation and request profiles, and of the creation controller, that the plugin configures.')
                    ->defaultValue(self::DEFAULT_PROFILE)
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('user_handle_secret')
                    ->info('Secret of the HMAC that derives the WebAuthn user handle of an admin. Changing it changes every user handle, see the README before rotating APP_SECRET.')
                    ->defaultValue('%kernel.secret%')
                    ->cannotBeEmpty()
                ->end()
                ->arrayNode('routes')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('default_target')
                            ->info('Route to redirect to after a passkey login, when no target path is stored in the session.')
                            ->defaultValue(self::DEFAULT_TARGET_ROUTE)
                            ->cannotBeEmpty()
                        ->end()
                        ->scalarNode('admin_user_update')
                            ->info('Route of the page with the passkeys of an admin user (receives the "id" parameter): redirect after renaming, back button and breadcrumb of the rename page.')
                            ->defaultValue(self::DEFAULT_ADMIN_USER_UPDATE_ROUTE)
                            ->cannotBeEmpty()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    private function addResourcesSection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->arrayNode('resources')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('admin_passkey')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->variableNode('options')->end()
                                ->arrayNode('classes')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->scalarNode('model')->defaultValue(AdminPasskey::class)->cannotBeEmpty()->end()
                                        ->scalarNode('interface')->defaultValue(AdminPasskeyInterface::class)->cannotBeEmpty()->end()
                                        ->scalarNode('repository')->defaultValue(AdminPasskeyRepository::class)->cannotBeEmpty()->end()
                                        ->scalarNode('factory')->defaultValue(AdminPasskeyFactory::class)->cannotBeEmpty()->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }
}
