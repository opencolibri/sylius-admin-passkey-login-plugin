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
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(OpenColibriSyliusAdminPasskeyLoginExtension::ALIAS);

        $this->addResourcesSection($treeBuilder->getRootNode());

        return $treeBuilder;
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
