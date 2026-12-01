<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Override;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\MappedSuperclass]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
abstract class AbstractUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    #[Assert\Email]
    private string $email;

    #[ORM\Column]
    private string $password;

    #[ORM\Column(length: 255)]
    private string $firstName;

    #[ORM\Column(length: 255)]
    private string $surname;

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column(type: 'uuid', unique: true, nullable: true)]
    private ?UuidV7 $verificationToken = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pendingEmail = null;

    #[ORM\Column(type: 'uuid', unique: true, nullable: true)]
    private ?UuidV7 $emailChangeToken = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $emailChangeRequestedAt = null;

    #[ORM\Column(type: 'uuid', unique: true, nullable: true)]
    private ?UuidV7 $resetPasswordToken = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $resetPasswordRequestedAt = null;

    /**
     * @var string[]
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var Collection<int, AbstractWorkspace>
     */
    #[ORM\JoinTable(name: 'user_workspace')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    #[ORM\InverseJoinColumn(name: 'workspace_id', referencedColumnName: 'id', nullable: false)]
    #[ORM\ManyToMany(targetEntity: AbstractWorkspace::class, inversedBy: 'users')]
    private Collection $workspaces;

    public function __construct()
    {
        $this->id = new UuidV7();
        $this->workspaces = new ArrayCollection();
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getSurname(): string
    {
        return $this->surname;
    }

    public function setSurname(string $surname): static
    {
        $this->surname = $surname;

        return $this;
    }

    /**
     * No-op. Removed from UserInterface in Symfony 8, so there is no #[Override];
     * kept so the class still satisfies the interface on Symfony 7.
     */
    public function eraseCredentials(): void
    {
    }

    #[Override]
    public function getUserIdentifier(): string
    {
        return $this->getEmail();
    }

    public function getFullName(): string
    {
        return $this->getFirstName().' '.$this->getSurname();
    }

    /**
     * @return string[]
     */
    #[Override]
    public function getRoles(): array
    {
        if (!empty($this->roles)) {
            return $this->roles;
        }

        return ['ROLE_USER'];
    }

    /**
     * @param string[] $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function isSiteAdmin(): bool
    {
        return in_array('ROLE_SITE_ADMIN', $this->getRoles());
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getVerificationToken(): UuidV7
    {
        if (!$this->verificationToken instanceof UuidV7) {
            $this->verificationToken = new UuidV7();
        }

        return $this->verificationToken;
    }

    public function clearVerificationToken(): static
    {
        $this->verificationToken = null;

        return $this;
    }

    public function getPendingEmail(): ?string
    {
        return $this->pendingEmail;
    }

    public function setPendingEmail(?string $pendingEmail): static
    {
        $this->pendingEmail = $pendingEmail;

        return $this;
    }

    public function getEmailChangeToken(): UuidV7
    {
        if (!$this->emailChangeToken instanceof UuidV7) {
            $this->emailChangeToken = new UuidV7();
        }

        return $this->emailChangeToken;
    }

    public function clearEmailChangeToken(): static
    {
        $this->emailChangeToken = null;

        return $this;
    }

    public function getEmailChangeRequestedAt(): ?DateTimeImmutable
    {
        return $this->emailChangeRequestedAt;
    }

    public function setEmailChangeRequestedAt(?DateTimeImmutable $emailChangeRequestedAt): static
    {
        $this->emailChangeRequestedAt = $emailChangeRequestedAt;

        return $this;
    }

    public function hasPendingEmailChange(): bool
    {
        return $this->pendingEmail !== null;
    }

    public function clearPendingEmailChange(): static
    {
        $this->pendingEmail = null;
        $this->emailChangeToken = null;
        $this->emailChangeRequestedAt = null;

        return $this;
    }

    public function getResetPasswordToken(): UuidV7
    {
        if (!$this->resetPasswordToken instanceof UuidV7) {
            $this->resetPasswordToken = new UuidV7();
        }

        return $this->resetPasswordToken;
    }

    public function clearResetPasswordToken(): static
    {
        $this->resetPasswordToken = null;
        $this->resetPasswordRequestedAt = null;

        return $this;
    }

    public function getResetPasswordRequestedAt(): ?DateTimeImmutable
    {
        return $this->resetPasswordRequestedAt;
    }

    public function setResetPasswordRequestedAt(?DateTimeImmutable $resetPasswordRequestedAt): static
    {
        $this->resetPasswordRequestedAt = $resetPasswordRequestedAt;

        return $this;
    }

    public function hasPendingPasswordReset(): bool
    {
        return $this->resetPasswordToken instanceof UuidV7;
    }

    /**
     * @return Collection<int, AbstractWorkspace>
     */
    public function getWorkspaces(): Collection
    {
        return $this->workspaces;
    }

    public function addWorkspace(AbstractWorkspace $workspace): static
    {
        if (!$this->workspaces->contains($workspace)) {
            $this->workspaces->add($workspace);
        }

        return $this;
    }

    public function removeWorkspace(AbstractWorkspace $workspace): static
    {
        $this->workspaces->removeElement($workspace);

        return $this;
    }
}
