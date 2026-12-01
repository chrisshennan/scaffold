<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Override;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Stringable;
use Symfony\Component\Uid\UuidV7;

#[ORM\MappedSuperclass]
abstract class AbstractWorkspace implements Stringable
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\Column(length: 255)]
    private string $name;

    /**
     * @var Collection<int, AbstractUser>
     */
    #[ORM\ManyToMany(targetEntity: AbstractUser::class, mappedBy: 'workspaces')]
    private Collection $users;

    /**
     * @var Collection<int, AbstractSubscription>
     */
    #[ORM\OneToMany(targetEntity: Subscription::class, mappedBy: 'workspace', orphanRemoval: true)]
    private Collection $subscriptions;

    public function __construct()
    {
        $this->id = new UuidV7();
        $this->users = new ArrayCollection();
        $this->subscriptions = new ArrayCollection();
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    #[Override]
    public function __toString(): string
    {
        return $this->getName();
    }

    /**
     * @return Collection<int, AbstractUser>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(AbstractUser $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->addWorkspace($this);
        }

        return $this;
    }

    public function removeUser(AbstractUser $user): static
    {
        if ($this->users->removeElement($user)) {
            $user->removeWorkspace($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, AbstractSubscription>
     */
    public function getSubscriptions(): Collection
    {
        return $this->subscriptions;
    }

    public function addSubscription(AbstractSubscription $subscription): static
    {
        if (!$this->subscriptions->contains($subscription)) {
            $this->subscriptions->add($subscription);
            $subscription->setWorkspace($this);
        }

        return $this;
    }

    public function removeSubscription(AbstractSubscription $subscription): static
    {
        $this->subscriptions->removeElement($subscription);

        return $this;
    }

    public function getActiveSubscription(): ?AbstractSubscription
    {
        foreach ($this->subscriptions as $subscription) {
            if ($subscription->getSubscriptionStatus() === WorkspaceSubscriptionStatus::ACTIVE) {
                return $subscription;
            }
        }

        return null;
    }

    public function hasActiveSubscription(): bool
    {
        return $this->getActiveSubscription() !== null;
    }

    public function getUsableSubscription(): ?AbstractSubscription
    {
        $activeSubscription = $this->getActiveSubscription();

        if ($activeSubscription !== null) {
            return $activeSubscription;
        }

        $now = new DateTimeImmutable();

        foreach ($this->subscriptions as $subscription) {
            if ($subscription->getSubscriptionStatus() !== WorkspaceSubscriptionStatus::CANCELLED) {
                continue;
            }

            $expiresAt = $subscription->getExpiresAt();
            if ($expiresAt !== null && $expiresAt > $now) {
                return $subscription;
            }
        }

        return null;
    }

    public function hasValidSubscription(): bool
    {
        $now = new DateTimeImmutable();

        foreach ($this->subscriptions as $subscription) {
            if ($subscription->getSubscriptionStatus() === WorkspaceSubscriptionStatus::ACTIVE) {
                return true;
            }

            if ($subscription->getSubscriptionStatus() === WorkspaceSubscriptionStatus::CANCELLED) {
                $expiresAt = $subscription->getExpiresAt();
                if ($expiresAt !== null && $expiresAt > $now) {
                    return true;
                }
            }
        }

        return false;
    }
}
