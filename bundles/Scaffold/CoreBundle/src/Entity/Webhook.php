<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Repository\WebhookRepository;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: WebhookRepository::class)]
#[ORM\Table(name: 'scaffold_webhook')]
class Webhook
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\Column(length: 64)]
    private string $provider;

    #[ORM\Column(length: 128)]
    private string $event;

    #[ORM\Column(type: 'json')]
    private array $payload = [];

    #[ORM\Column(type: 'json')]
    private array $meta = [];

    #[ORM\Column(type: 'string', enumType: WebhookStatus::class)]
    private WebhookStatus $status = WebhookStatus::RECEIVED;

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

    public function getEvent(): string
    {
        return $this->event;
    }

    public function setEvent(string $event): static
    {
        $this->event = $event;

        return $this;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function setPayload(array $payload): static
    {
        $this->payload = $payload;

        return $this;
    }

    public function getMeta(): array
    {
        return $this->meta;
    }

    public function setMeta(array $meta): static
    {
        $this->meta = $meta;

        return $this;
    }

    public function getStatus(): WebhookStatus
    {
        return $this->status;
    }

    public function setStatus(WebhookStatus $status): static
    {
        $this->status = $status;

        return $this;
    }
}
