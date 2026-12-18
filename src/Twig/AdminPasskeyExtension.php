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
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('opencolibri_admin_passkeys', $this->getPasskeys(...)),
            new TwigFunction('opencolibri_admin_passkey_exists', $this->adminPasskeyChecker->hasPasskey(...)),
            new TwigFunction('opencolibri_admin_passkey_login_urls', $this->getLoginUrls(...)),
        ];
    }

    /** @return list<AdminPasskeyInterface> */
    public function getPasskeys(AdminUserInterface $adminUser): array
    {
        return $this->adminPasskeyRepository->findByAdminUser($adminUser);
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
