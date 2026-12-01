<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Symfony\Component\Uid\UuidV7;

#[ORM\MappedSuperclass]
abstract class AbstractSubscription
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\Column(length: 64)]
    private string $provider;

    #[ORM\Column(type: 'string', enumType: WorkspaceSubscriptionStatus::class)]
    private WorkspaceSubscriptionStatus $subscriptionStatus = WorkspaceSubscriptionStatus::PENDING;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $subscriptionIdentifier = null;

    #[ORM\Column(type: 'json')]
    private array $metadata = [];

    // @todo Populated by the webhook integration when a subscription is cancelled.
    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $expiresAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $activatedAt = null;

    #[ORM\Column(type: 'text')]
    private string $cancellationReason = '';

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $cancelledAt = null;

    #[ORM\ManyToOne(targetEntity: AbstractWorkspace::class, inversedBy: 'subscriptions')]
    #[ORM\JoinColumn(nullable: false)]
    private AbstractWorkspace $workspace;

    public function __construct()
    {
        $this->id = new UuidV7();
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function setProvider(string $provider): static
    {
        $this->provider = $provider;

        return $this;
    }

    public function getSubscriptionStatus(): WorkspaceSubscriptionStatus
    {
        return $this->subscriptionStatus;
    }

    public function setSubscriptionStatus(WorkspaceSubscriptionStatus $subscriptionStatus): static
    {
        $this->subscriptionStatus = $subscriptionStatus;

        return $this;
    }

    public function getSubscriptionIdentifier(): ?string
    {
        return $this->subscriptionIdentifier;
    }

    public function setSubscriptionIdentifier(?string $subscriptionIdentifier): static
    {
        $this->subscriptionIdentifier = $subscriptionIdentifier;

        return $this;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): static
    {
        $this->metadata = $metadata;

        return $this;
    }

    public function getWorkspace(): AbstractWorkspace
    {
        return $this->workspace;
    }

    public function setWorkspace(AbstractWorkspace $workspace): static
    {
        $this->workspace = $workspace;

        return $this;
    }

    public function getExpiresAt(): ?DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        if ($expiresAt !== null && $this->activatedAt === null) {
            $this->activatedAt = new DateTimeImmutable();
        }

        return $this;
    }

    public function getActivatedAt(): ?DateTimeImmutable
    {
        return $this->activatedAt;
    }

    public function setActivatedAt(?DateTimeImmutable $activatedAt): static
    {
        $this->activatedAt = $activatedAt;

        return $this;
    }

    public function getCancellationReason(): string
    {
        return $this->cancellationReason;
    }

    public function setCancellationReason(string $cancellationReason): static
    {
        $this->cancellationReason = $cancellationReason;

        return $this;
    }

    public function getCancelledAt(): ?DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function setCancelledAt(?DateTimeImmutable $cancelledAt): static
    {
        $this->cancelledAt = $cancelledAt;

        return $this;
    }
}
