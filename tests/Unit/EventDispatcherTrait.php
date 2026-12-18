<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/** Event dispatcher that records the dispatched events in $dispatchedEvents. */
trait EventDispatcherTrait
{
    /** @var list<object> */
    private array $dispatchedEvents = [];

    private function createEventDispatcher(): EventDispatcherInterface
    {
        $eventDispatcher = $this->createStub(EventDispatcherInterface::class);
        $eventDispatcher->method('dispatch')->willReturnCallback(function (object $event): object {
            $this->dispatchedEvents[] = $event;

            return $event;
        });

        return $eventDispatcher;
    }
}
