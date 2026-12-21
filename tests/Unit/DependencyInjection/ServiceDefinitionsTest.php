<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\DependencyInjection;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Compiler\UserEntityRepositoryDecoratorPass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class ServiceDefinitionsTest extends TestCase
{
    private const PREFIX = 'opencolibri_sylius_admin_passkey_login.';

    public function testEveryServiceFollowsTheIdPatternAndHasAClassAlias(): void
    {
        $container = new ContainerBuilder();
        (new PhpFileLoader($container, new FileLocator(\dirname(__DIR__, 3) . '/config')))->load('services.php');

        $definitions = array_filter(
            $container->getDefinitions(),
            static fn (string $id): bool => str_starts_with($id, self::PREFIX),
            \ARRAY_FILTER_USE_KEY,
        );
        self::assertNotEmpty($definitions);

        foreach ($definitions as $id => $definition) {
            self::assertMatchesRegularExpression('/^' . preg_quote(self::PREFIX, '/') . '[a-z]+(\.[a-z]+)?\.[a-z_]+$/', $id);

            $class = $definition->getClass();
            self::assertNotNull($class, $id);

            // The class of this decorator is switched at compile time, so a class alias could resolve to another class.
            if (UserEntityRepositoryDecoratorPass::DECORATOR_ID === $id) {
                self::assertFalse($container->hasAlias($class), sprintf('"%s" must not have an alias for its class.', $id));

                continue;
            }

            self::assertTrue($container->hasAlias($class), sprintf('"%s" has no alias for its class "%s".', $id, $class));
            self::assertSame($id, (string) $container->getAlias($class));
        }
    }
}
