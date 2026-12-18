<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\EventSubscriber;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\AdminPasskeyEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyAddedEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyDeletedEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyLoginEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyRenamedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/** Records the passkey events of the current request, for the functional tests. */
final class PasskeyEventRecorder implements EventSubscriberInterface
{
    /** @var list<AdminPasskeyEvent> */
    private array $events = [];

    public static function getSubscribedEvents(): array
    {
        return [
            PasskeyAddedEvent::class => 'record',
            PasskeyRenamedEvent::class => 'record',
            PasskeyDeletedEvent::class => 'record',
            PasskeyLoginEvent::class => 'record',
        ];
    }

    public function record(AdminPasskeyEvent $event): void
    {
        $this->events[] = $event;
    }

    /** @return list<AdminPasskeyEvent> */
    public function getEvents(): array
    {
        return $this->events;
    }
}
