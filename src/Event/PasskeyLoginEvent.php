<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Event;

/** Dispatched after an admin signed in with a passkey; the passkey's counter and last use are already saved. */
final class PasskeyLoginEvent extends AdminPasskeyEvent
{
}
