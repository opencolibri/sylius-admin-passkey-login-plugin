<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin;

use Sylius\Bundle\CoreBundle\Application\SyliusPluginTrait;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class OpenColibriSyliusAdminPasskeyLoginPlugin extends Bundle
{
    use SyliusPluginTrait;

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    /**
     * The extension alias is "opencolibri_sylius_admin_passkey_login", like the service ids, routes and translations.
     * The alias derived from the class name would be "open_colibri_…", which SyliusPluginTrait enforces.
     */
    public function getContainerExtension(): ?ExtensionInterface
    {
        if (null === $this->containerExtension) {
            $extension = $this->createContainerExtension();
            $this->containerExtension = $extension instanceof ExtensionInterface ? $extension : false;
        }

        return $this->containerExtension instanceof ExtensionInterface ? $this->containerExtension : null;
    }
}
