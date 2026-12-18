<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Security;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\DependencyInjection\Configuration;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Event\PasskeyLoginEvent;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Webauthn\Bundle\Security\Http\Authenticator\Passport\Credentials\WebauthnCredentials;

/** Dispatches a PasskeyLoginEvent when an admin signs in with a passkey on the plugin's firewall. */
final class PasskeyLoginListener implements EventSubscriberInterface
{
    /** @param AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $adminPasskeyRepository */
    public function __construct(
        private readonly AdminPasskeyRepositoryInterface $adminPasskeyRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly string $firewallName = Configuration::DEFAULT_FIREWALL,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [LoginSuccessEvent::class => 'dispatchPasskeyLogin'];
    }

    public function dispatchPasskeyLogin(LoginSuccessEvent $event): void
    {
        if ($this->firewallName !== $event->getFirewallName()) {
            return;
        }

        $credentials = $event->getPassport()->getBadge(WebauthnCredentials::class);
        if (!$credentials instanceof WebauthnCredentials) {
            return;
        }

        $passkey = $this->adminPasskeyRepository->findOneByPublicKeyCredentialId(
            $credentials->getPublicKeyCredentialSource()->publicKeyCredentialId,
        );
        if (null === $passkey) {
            return;
        }

        $this->eventDispatcher->dispatch(new PasskeyLoginEvent($passkey, $event->getRequest()));
    }
}
