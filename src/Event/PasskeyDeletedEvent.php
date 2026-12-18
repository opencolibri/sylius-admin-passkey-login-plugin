<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Event;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Dispatched after a passkey was deleted. Doctrine has reset the id of the removed passkey,
 * getPasskeyId() returns the id it had.
 */
final class PasskeyDeletedEvent extends AdminPasskeyEvent
{
    public function __construct(
        AdminPasskeyInterface $passkey,
        ?Request $request,
        private readonly int $passkeyId,
    ) {
        parent::__construct($passkey, $request);
    }

    public function getPasskeyId(): int
    {
        return $this->passkeyId;
    }
}
