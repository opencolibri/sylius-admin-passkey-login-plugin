<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection;

use Sylius\Bundle\CoreBundle\DependencyInjection\PrependDoctrineMigrationsTrait;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Extension\AbstractResourceExtension;
use Sylius\Bundle\ResourceBundle\SyliusResourceBundle;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\Yaml\Yaml;

final class OpenColibriSyliusAdminPasskeyLoginExtension extends AbstractResourceExtension implements PrependExtensionInterface
{
    use PrependDoctrineMigrationsTrait;

    public const ALIAS = 'opencolibri_sylius_admin_passkey_login';

    public function getAlias(): string
    {
        return self::ALIAS;
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processPluginConfiguration($configs);

        $container->setParameter(self::ALIAS . '.firewall', $config['firewall']);
        $container->setParameter(self::ALIAS . '.profile', $config['profile']);
        $container->setParameter(self::ALIAS . '.user_handle_secret', $config['user_handle_secret']);
        $container->setParameter(self::ALIAS . '.routes.default_target', $config['routes']['default_target']);
        $container->setParameter(self::ALIAS . '.routes.admin_user_update', $config['routes']['admin_user_update']);

        $this->registerResources(self::ALIAS, SyliusResourceBundle::DRIVER_DOCTRINE_ORM, $config['resources'], $container);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../config'));

        $loader->load('services.php');
    }

    public function prepend(ContainerBuilder $container): void
    {
        $this->prependDoctrineMapping($container);
        $this->prependDoctrineMigrations($container);

        $this->prependWebauthn($container, $this->resolveProfile($container));
    }

    /**
     * Resolves only the "profile" option: the other options are not needed before the extensions are loaded.
     * The profile names the WebAuthn configuration, so it has to be known at compile time.
     */
    private function resolveProfile(ContainerBuilder $container): string
    {
        $configs = array_map(
            static fn (mixed $profile): array => ['profile' => $profile],
            array_column($container->getExtensionConfig(self::ALIAS), 'profile'),
        );

        /** @var array<array<mixed>> $configs */
        $configs = $container->getParameterBag()->resolveValue($configs);
        $profile = $this->processPluginConfiguration($configs)['profile'];

        $usedEnvs = [];
        $container->resolveEnvPlaceholders($profile, null, $usedEnvs);
        if ([] !== $usedEnvs) {
            throw new InvalidConfigurationException(sprintf(
                'The option "%s.profile" cannot use environment variables: it names the WebAuthn profiles, which are configured at compile time.',
                self::ALIAS,
            ));
        }

        return $profile;
    }

    /**
     * @param array<array<mixed>> $configs
     *
     * @return array{firewall: string, profile: string, user_handle_secret: string, routes: array{default_target: string, admin_user_update: string}, resources: array<string, array<string, mixed>>}
     */
    private function processPluginConfiguration(array $configs): array
    {
        /** @var array{firewall: string, profile: string, user_handle_secret: string, routes: array{default_target: string, admin_user_update: string}, resources: array<string, array<string, mixed>>} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        return $config;
    }

    /**
     * Prepends the defaults of config/packages/webauthn.yaml, with the profiles and the creation controller
     * renamed to the configured profile.
     */
    private function prependWebauthn(ContainerBuilder $container, string $profile): void
    {
        $file = \dirname(__DIR__, 2) . '/config/packages/webauthn.yaml';
        $container->addResource(new FileResource($file));

        /** @var array{webauthn: array{creation_profiles: array<string, mixed>, request_profiles: array<string, mixed>, controllers: array{creation: array<string, array<string, mixed>>}}} $yaml */
        $yaml = Yaml::parseFile($file);
        $config = $yaml['webauthn'];
        $default = Configuration::DEFAULT_PROFILE;

        $config['creation_profiles'] = [$profile => $config['creation_profiles'][$default]];
        $config['request_profiles'] = [$profile => $config['request_profiles'][$default]];
        $config['controllers']['creation'] = [$profile => ['profile' => $profile] + $config['controllers']['creation'][$default]];

        $container->prependExtensionConfig('webauthn', $config);
    }

    private function prependDoctrineMapping(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('doctrine', [
            'orm' => [
                'mappings' => [
                    'OpenColibriSyliusAdminPasskeyLoginPlugin' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => \dirname(__DIR__) . '/Entity',
                        'prefix' => 'OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity',
                        'alias' => 'OpenColibriSyliusAdminPasskeyLoginPlugin',
                    ],
                ],
            ],
        ]);
    }

    protected function getMigrationsNamespace(): string
    {
        return 'OpenColibri\SyliusAdminPasskeyLoginPlugin\Migrations';
    }

    protected function getMigrationsDirectory(): string
    {
        return '@OpenColibriSyliusAdminPasskeyLoginPlugin/src/Migrations';
    }

    protected function getNamespacesOfMigrationsExecutedBefore(): array
    {
        return [
            'Sylius\Bundle\CoreBundle\Migrations',
        ];
    }
}
