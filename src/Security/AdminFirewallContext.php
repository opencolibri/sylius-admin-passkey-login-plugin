<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

final class AdminFirewallContext implements AdminFirewallContextInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly RequestStack $requestStack,
        private readonly string $firewallName = 'admin',
    ) {
    }

    public function isAdminFirewall(): bool
    {
        $request = $this->requestStack->getMainRequest();

        return null !== $request && $this->firewallName === $this->security->getFirewallConfig($request)?->getName();
    }
}
