<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Event;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyAddedEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyDeletedEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyRenamedEvent;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AdminUser;
use Symfony\Component\HttpFoundation\Request;

final class AdminPasskeyEventTest extends TestCase
{
    public function testItExposesThePasskeyItsOwnerAndTheRequest(): void
    {
        $adminUser = new AdminUser();
        $passkey = $this->createStub(AdminPasskeyInterface::class);
        $passkey->method('getAdminUser')->willReturn($adminUser);
        $request = new Request();

        $event = new PasskeyAddedEvent($passkey, $request);

        self::assertSame($passkey, $event->getPasskey());
        self::assertSame($adminUser, $event->getAdminUser());
        self::assertSame($request, $event->getRequest());
    }

    public function testItCanBeDispatchedOutsideOfAnHttpRequest(): void
    {
        $passkey = $this->createStub(AdminPasskeyInterface::class);

        self::assertNull((new PasskeyAddedEvent($passkey))->getRequest());
        self::assertNull((new PasskeyRenamedEvent($passkey, null, 'Old name'))->getRequest());
        self::assertNull((new PasskeyDeletedEvent($passkey, null, 7))->getRequest());
    }
}
