<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Event;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Symfony\Component\HttpFoundation\Request;

/** Dispatched after a passkey was renamed and the new name was saved. */
final class PasskeyRenamedEvent extends AdminPasskeyEvent
{
    public function __construct(
        AdminPasskeyInterface $passkey,
        ?Request $request,
        private readonly ?string $previousName,
    ) {
        parent::__construct($passkey, $request);
    }

    public function getPreviousName(): ?string
    {
        return $this->previousName;
    }
}
