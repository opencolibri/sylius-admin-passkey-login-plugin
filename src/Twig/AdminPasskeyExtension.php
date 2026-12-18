<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Twig;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Checker\AdminPasskeyCheckerInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Repository\AdminPasskeyRepositoryInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class AdminPasskeyExtension extends AbstractExtension
{
    /** @param AdminPasskeyRepositoryInterface<AdminPasskeyInterface> $adminPasskeyRepository */
    public function __construct(
        private readonly AdminPasskeyRepositoryInterface $adminPasskeyRepository,
        private readonly AdminPasskeyCheckerInterface $adminPasskeyChecker,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly string $firewallName = 'admin',
        private readonly string $profile = 'opencolibri_admin_passkey',
        private readonly string $adminUserUpdateRoute = 'sylius_admin_admin_user_update',
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('opencolibri_admin_passkeys', $this->getPasskeys(...)),
            new TwigFunction('opencolibri_admin_passkey_exists', $this->adminPasskeyChecker->hasPasskey(...)),
            new TwigFunction('opencolibri_admin_passkey_login_urls', $this->getLoginUrls(...)),
            new TwigFunction('opencolibri_admin_passkey_registration_urls', $this->getRegistrationUrls(...)),
            new TwigFunction('opencolibri_admin_passkey_admin_user_path', $this->getAdminUserPath(...)),
        ];
    }

    /** @return list<AdminPasskeyInterface> */
    public function getPasskeys(AdminUserInterface $adminUser): array
    {
        return $this->adminPasskeyRepository->findByAdminUser($adminUser);
    }

    /** @return array{options: string, result: string} */
    public function getRegistrationUrls(): array
    {
        return [
            'options' => $this->urlGenerator->generate('webauthn.controller.creation.request.' . $this->profile),
            'result' => $this->urlGenerator->generate('webauthn.controller.creation.response.' . $this->profile),
        ];
    }

    /** Path of the page with the passkeys of the admin user. */
    public function getAdminUserPath(AdminUserInterface $adminUser): string
    {
        return $this->urlGenerator->generate($this->adminUserUpdateRoute, ['id' => $adminUser->getId()]);
    }

    /** @return array{options: string, result: string}|null */
    public function getLoginUrls(): ?array
    {
        $prefix = sprintf('webauthn.controller.security.%s.request.', $this->firewallName);

        try {
            return [
                'options' => $this->urlGenerator->generate($prefix . 'options'),
                'result' => $this->urlGenerator->generate($prefix . 'result'),
            ];
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
