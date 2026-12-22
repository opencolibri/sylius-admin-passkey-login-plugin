<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Security;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\AdminFirewallContext;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class AdminFirewallContextTest extends TestCase
{
    public function testItMatchesTheConfiguredFirewallOfTheMainRequest(): void
    {
        self::assertTrue($this->createContext('backoffice', 'backoffice')->isAdminFirewall());
        self::assertFalse($this->createContext('shop', 'backoffice')->isAdminFirewall());
        self::assertFalse($this->createContext(null, 'backoffice')->isAdminFirewall());
    }

    public function testItDoesNotMatchWithoutRequest(): void
    {
        self::assertFalse((new AdminFirewallContext($this->createStub(Security::class), new RequestStack()))->isAdminFirewall());
    }

    private function createContext(?string $requestFirewall, string $configuredFirewall): AdminFirewallContext
    {
        $security = $this->createStub(Security::class);
        $security->method('getFirewallConfig')->willReturn(
            null !== $requestFirewall ? new FirewallConfig($requestFirewall, 'security.user_checker') : null,
        );

        $requestStack = new RequestStack();
        $requestStack->push(new Request());

        return new AdminFirewallContext($security, $requestStack, $configuredFirewall);
    }
}
