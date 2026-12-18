<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Event;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\Event;

abstract class AdminPasskeyEvent extends Event
{
    public function __construct(
        private readonly AdminPasskeyInterface $passkey,
        private readonly ?Request $request = null,
    ) {
    }

    public function getPasskey(): AdminPasskeyInterface
    {
        return $this->passkey;
    }

    /** The admin the passkey belongs to. */
    public function getAdminUser(): AdminUserInterface
    {
        return $this->passkey->getAdminUser();
    }

    /** The request that triggered the event, or null outside of an HTTP request (console command, message handler…). */
    public function getRequest(): ?Request
    {
        return $this->request;
    }
}
