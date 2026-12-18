<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\Voter\AdminPasskeyVoter;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/** Authorization checker deciding with the plugin's voter for the logged-in admin. */
trait AuthorizationCheckerTrait
{
    private function createAuthorizationChecker(AdminUserInterface $loggedInUser): AuthorizationCheckerInterface
    {
        $voter = new AdminPasskeyVoter();
        $token = new UsernamePasswordToken($loggedInUser, 'admin', $loggedInUser->getRoles());

        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute, mixed $subject = null): bool => VoterInterface::ACCESS_GRANTED === $voter->vote($token, $subject, [$attribute]),
        );

        return $authorizationChecker;
    }
}
