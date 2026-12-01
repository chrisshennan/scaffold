<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Entity;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\Entity\Workspace;
use Symfony\Component\Uid\UuidV7;

/**
 * @internal
 */
#[CoversClass(User::class)]
class UserTest extends TestCase
{
    public function testAccessors(): void
    {
        $user = new User();

        $email = 'user@email.address';
        self::assertSame($email, $user->setEmail($email)->getEmail());
        self::assertSame($email, $user->getUserIdentifier());

        $password = 'hashed-password';
        self::assertSame($password, $user->setPassword($password)->getPassword());

        $firstName = 'Standard';
        self::assertSame($firstName, $user->setFirstName($firstName)->getFirstName());

        $surname = 'User';
        self::assertSame($surname, $user->setSurname($surname)->getSurname());

        self::assertSame($firstName.' '.$surname, $user->getFullName());

        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertFalse($user->isSiteAdmin());

        $user->setRoles(['ROLE_SITE_ADMIN']);
        self::assertSame(['ROLE_SITE_ADMIN'], $user->getRoles());
        self::assertTrue($user->isSiteAdmin());
    }

    public function testWorkspaces(): void
    {
        $user = new User();
        $workspace = new Workspace();

        self::assertCount(0, $user->getWorkspaces());

        $user->addWorkspace($workspace);
        self::assertCount(1, $user->getWorkspaces());

        $user->removeWorkspace($workspace);
        self::assertCount(0, $user->getWorkspaces());
    }

    public function testEmailVerification(): void
    {
        $user = new User();

        self::assertFalse($user->isVerified());
        self::assertInstanceOf(UuidV7::class, $user->getVerificationToken());

        // Repeated calls return the same lazily-generated token.
        self::assertTrue($user->getVerificationToken()->equals($user->getVerificationToken()));

        $user->setIsVerified(true);
        self::assertTrue($user->isVerified());

        $user->clearVerificationToken();
        // A fresh token is lazily generated again once cleared.
        self::assertInstanceOf(UuidV7::class, $user->getVerificationToken());
    }

    public function testPendingEmailChange(): void
    {
        $user = new User();

        self::assertFalse($user->hasPendingEmailChange());
        self::assertNull($user->getPendingEmail());

        $newEmail = 'new@email.address';
        $user->setPendingEmail($newEmail);
        self::assertTrue($user->hasPendingEmailChange());
        self::assertSame($newEmail, $user->getPendingEmail());

        $requestedAt = new DateTimeImmutable('2026-01-01T12:00:00Z');
        self::assertSame($requestedAt, $user->setEmailChangeRequestedAt($requestedAt)->getEmailChangeRequestedAt());

        self::assertInstanceOf(UuidV7::class, $user->getEmailChangeToken());

        $user->clearPendingEmailChange();
        self::assertFalse($user->hasPendingEmailChange());
        self::assertNull($user->getPendingEmail());
        self::assertNull($user->getEmailChangeRequestedAt());
    }

    public function testPasswordReset(): void
    {
        $user = new User();

        self::assertFalse($user->hasPendingPasswordReset());

        $token = $user->getResetPasswordToken();
        self::assertInstanceOf(UuidV7::class, $token);
        self::assertTrue($user->hasPendingPasswordReset());

        $requestedAt = new DateTimeImmutable('2026-01-01T12:00:00Z');
        self::assertSame($requestedAt, $user->setResetPasswordRequestedAt($requestedAt)->getResetPasswordRequestedAt());

        $user->clearResetPasswordToken();
        self::assertFalse($user->hasPendingPasswordReset());
        self::assertNull($user->getResetPasswordRequestedAt());
    }
}
