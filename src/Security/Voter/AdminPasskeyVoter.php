<?php

declare(strict_types=1);

namespace OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\Voter;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskeyInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Grants OPENCOLIBRI_ADMIN_PASSKEY_MANAGE to the admin a passkey belongs to:
 * - on an AdminUserInterface: list, rename and delete the passkeys of this admin;
 * - on an AdminPasskeyInterface: rename and delete this passkey.
 *
 * Applications can grant it to more admins with their own voter (e.g. super admins revoking passkeys).
 * Adding a passkey is not covered: a passkey is always registered for the logged-in admin.
 *
 * @extends Voter<string, AdminUserInterface|AdminPasskeyInterface>
 */
final class AdminPasskeyVoter extends Voter
{
    public const MANAGE = 'OPENCOLIBRI_ADMIN_PASSKEY_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE === $attribute && ($subject instanceof AdminUserInterface || $subject instanceof AdminPasskeyInterface);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof AdminUserInterface || null === $user->getId()) {
            return false;
        }

        $owner = $subject instanceof AdminPasskeyInterface ? $subject->getAdminUser() : $subject;

        return $owner->getId() === $user->getId();
    }
}
