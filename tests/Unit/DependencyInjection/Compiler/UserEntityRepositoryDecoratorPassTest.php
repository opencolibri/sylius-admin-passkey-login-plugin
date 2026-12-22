<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\DependencyInjection\Compiler;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Compiler\UserEntityRepositoryDecoratorPass;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\FirewallAwareUserEntityRepository;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\RegisteringFirewallAwareUserEntityRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Webauthn\Bundle\Repository\CanRegisterUserEntity;
use Webauthn\Bundle\Repository\DummyPublicKeyCredentialUserEntityRepository;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;
use Webauthn\PublicKeyCredentialUserEntity;

final class UserEntityRepositoryDecoratorPassTest extends TestCase
{
    /** @return iterable<string, array{class-string, class-string}> */
    public static function provideRepositories(): iterable
    {
        yield 'repository without registration' => [DummyPublicKeyCredentialUserEntityRepository::class, FirewallAwareUserEntityRepository::class];
        yield 'plugin repository' => [AdminPasskeyUserEntityRepository::class, FirewallAwareUserEntityRepository::class];
        yield 'repository with registration' => [RegisteringRepository::class, RegisteringFirewallAwareUserEntityRepository::class];
    }

    /**
     * @param class-string $configuredClass
     * @param class-string $expectedClass
     */
    #[DataProvider('provideRepositories')]
    public function testTheDecoratorKeepsTheRegistrationFeature(string $configuredClass, string $expectedClass): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('app.user_repository.class', $configuredClass);
        $container->register('app.user_repository', '%app.user_repository.class%');
        $container->setAlias(PublicKeyCredentialUserEntityRepositoryInterface::class, 'app.user_repository');
        $container->register(UserEntityRepositoryDecoratorPass::DECORATOR_ID, FirewallAwareUserEntityRepository::class);

        (new UserEntityRepositoryDecoratorPass())->process($container);

        self::assertSame($expectedClass, $container->getDefinition(UserEntityRepositoryDecoratorPass::DECORATOR_ID)->getClass());
    }
}

final class RegisteringRepository implements PublicKeyCredentialUserEntityRepositoryInterface, CanRegisterUserEntity
{
    public function findOneByUsername(string $username): ?PublicKeyCredentialUserEntity
    {
        return null;
    }

    public function findOneByUserHandle(string $userHandle): ?PublicKeyCredentialUserEntity
    {
        return null;
    }

    public function saveUserEntity(PublicKeyCredentialUserEntity $userEntity): void
    {
    }
}
