<?php

declare(strict_types=1);

namespace Tests\OpenColibri\SyliusAdminPasskeyLoginPlugin\Unit\Security\Voter;

use OpenColibri\SyliusAdminPasskeyLoginPlugin\Entity\AdminPasskey;
use OpenColibri\SyliusAdminPasskeyLoginPlugin\Security\Voter\AdminPasskeyVoter;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AdminUser;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Component\Core\Model\ShopUser;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Uid\Uuid;
use Webauthn\CredentialRecord;
use Webauthn\TrustPath\EmptyTrustPath;

final class AdminPasskeyVoterTest extends TestCase
{
    public function testAnAdminManagesTheirOwnPasskeys(): void
    {
        $alice = self::createAdmin(1);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote(self::token($alice), $alice));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote(self::token($alice), self::createPasskey($alice)));
    }

    public function testAnAdminDoesNotManageThePasskeysOfAnotherAdmin(): void
    {
        $alice = self::createAdmin(1);
        $bob = self::createAdmin(2);

        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote(self::token($bob), $alice));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote(self::token($bob), self::createPasskey($alice)));
    }

    public function testOnlyLoggedInAdminsManagePasskeys(): void
    {
        $alice = self::createAdmin(1);
        $shopUser = new ShopUser();
        (new \ReflectionProperty($shopUser, 'id'))->setValue($shopUser, 1);

        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote(new NullToken(), $alice));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote(new UsernamePasswordToken($shopUser, 'shop'), $alice));
    }

    public function testAnUnsavedAdminIsNotTheOwnerOfAnotherUnsavedAdmin(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote(self::token(new AdminUser()), new AdminUser()));
    }

    public function testItAbstainsOnOtherAttributesAndSubjects(): void
    {
        $alice = self::createAdmin(1);

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, (new AdminPasskeyVoter())->vote(self::token($alice), $alice, ['ROLE_ADMIN']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->vote(self::token($alice), new \stdClass()));
    }

    private function vote(TokenInterface $token, mixed $subject): int
    {
        return (new AdminPasskeyVoter())->vote($token, $subject, [AdminPasskeyVoter::MANAGE]);
    }

    private static function token(AdminUserInterface $adminUser): TokenInterface
    {
        return new UsernamePasswordToken($adminUser, 'admin', $adminUser->getRoles());
    }

    private static function createAdmin(int $id): AdminUserInterface
    {
        $adminUser = new AdminUser();
        (new \ReflectionProperty($adminUser, 'id'))->setValue($adminUser, $id);

        return $adminUser;
    }

    private static function createPasskey(AdminUserInterface $owner): AdminPasskey
    {
        return new AdminPasskey($owner, CredentialRecord::create(
            publicKeyCredentialId: 'credential-id',
            type: 'public-key',
            transports: [],
            attestationType: 'none',
            trustPath: EmptyTrustPath::create(),
            aaguid: Uuid::fromString('00000000-0000-0000-0000-000000000000'),
            credentialPublicKey: 'public-key',
            userHandle: 'user-handle',
            counter: 0,
        ), new \DateTimeImmutable());
    }
}
