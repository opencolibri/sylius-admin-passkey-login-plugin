<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Security;

interface AdminFirewallContextInterface
{
    /** Whether the current main request belongs to the firewall of the plugin (option "firewall"). */
    public function isAdminFirewall(): bool;
}
