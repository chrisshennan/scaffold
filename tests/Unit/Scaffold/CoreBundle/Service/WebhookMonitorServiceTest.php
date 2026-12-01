<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Message\WebhookMessage;
use Scaffold\CoreBundle\Service\WebhookMonitorService;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @internal
 */
#[CoversClass(WebhookMonitorService::class)]
final class WebhookMonitorServiceTest extends TestCase
{
    private const string WORKSPACE_CLASS = 'App\Entity\Workspace';

    private MockObject&EntityManagerInterface $entityManager;
    private MockObject&MessageBusInterface $bus;
    private MockObject&ContainerBagInterface $params;
    private MockObject&LoggerInterface $logger;
    /** @var MockObject&EntityRepository<AbstractWorkspace> */
    private MockObject&EntityRepository $workspaceRepository;

    /** @var MockObject&EntityRepository<Subscription> */
    private MockObject&EntityRepository $subscriptionRepository;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->bus = $this->createMock(MessageBusInterface::class);
        $this->params = $this->createMock(ContainerBagInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->workspaceRepository = $this->createMock(EntityRepository::class);
        $this->subscriptionRepository = $this->createMock(EntityRepository::class);

        $this->params->method('get')->willReturn(self::WORKSPACE_CLASS);

        $this->entityManager->method('getRepository')
            ->willReturnCallback(function (string $class): EntityRepository {
                return match ($class) {
                    self::WORKSPACE_CLASS => $this->workspaceRepository,
                    Subscription::class => $this->subscriptionRepository,
                    default => throw new RuntimeException("Unexpected repository class: {$class}"),
                };
            });
    }

    public function testLogsErrorAndAbortsWhenSystemWorkspaceNotFound(): void
    {
        $this->workspaceRepository->method('findOneBy')->willReturn(null);

        $this->logger->expects(self::once())->method('error');
        $this->entityManager->expects(self::never())->method('persist');
        $this->entityManager->expects(self::never())->method('flush');
        $this->bus->expects(self::never())->method('dispatch');

        $this->makeService()->trigger();
    }

    public function testCreatesSubscriptionOnFirstRun(): void
    {
        $workspace = $this->createStub(AbstractWorkspace::class);

        $this->workspaceRepository->method('findOneBy')->willReturn($workspace);
        $this->subscriptionRepository->method('findOneBy')->willReturn(null);

        $persisted = [];
        $this->entityManager->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$persisted): void {
                $persisted[] = $entity;
            });
        $this->entityManager->expects(self::once())->method('flush');

        $this->bus->expects(self::once())->method('dispatch')
            ->with(self::isInstanceOf(WebhookMessage::class))
            ->willReturnCallback(static fn (object $m) => new Envelope($m));

        $this->logger->expects(self::once())->method('info');

        $this->makeService()->trigger();

        $subscriptionsPersisted = array_filter($persisted, static fn ($e) => $e instanceof Subscription);
        $webhooksPersisted = array_filter($persisted, static fn ($e) => $e instanceof Webhook);

        self::assertCount(1, $subscriptionsPersisted);
        self::assertCount(1, $webhooksPersisted);
    }

    public function testReusesExistingSubscriptionOnSubsequentRuns(): void
    {
        $workspace = $this->createStub(AbstractWorkspace::class);
        $existingSubscription = new Subscription();
        $existingSubscription->setProvider('test-monitor');

        $this->workspaceRepository->method('findOneBy')->willReturn($workspace);
        $this->subscriptionRepository->method('findOneBy')->willReturn($existingSubscription);

        $persisted = [];
        $this->entityManager->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$persisted): void {
                $persisted[] = $entity;
            });
        $this->entityManager->expects(self::once())->method('flush');

        $this->bus->expects(self::once())->method('dispatch')
            ->willReturnCallback(static fn (object $m) => new Envelope($m));

        $this->makeService()->trigger();

        self::assertNotContains($existingSubscription, $persisted);

        $webhooksPersisted = array_filter($persisted, static fn ($e) => $e instanceof Webhook);
        self::assertCount(1, $webhooksPersisted);
    }

    public function testWebhookMetaContainsSubscriptionId(): void
    {
        $workspace = $this->createStub(AbstractWorkspace::class);
        $existingSubscription = new Subscription();
        $existingSubscription->setProvider('test-monitor');

        $this->workspaceRepository->method('findOneBy')->willReturn($workspace);
        $this->subscriptionRepository->method('findOneBy')->willReturn($existingSubscription);

        $persisted = [];
        $this->entityManager->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$persisted): void {
                $persisted[] = $entity;
            });
        $this->entityManager->method('flush');
        $this->bus->method('dispatch')
            ->willReturnCallback(static fn (object $m) => new Envelope($m));

        $this->makeService()->trigger();

        /** @var Webhook $webhook */
        $webhook = array_values(array_filter($persisted, static fn ($e) => $e instanceof Webhook))[0];

        self::assertSame(
            $existingSubscription->getId()->toRfc4122(),
            $webhook->getMeta()['subscription_id'],
        );
    }

    private function makeService(): WebhookMonitorService
    {
        return new WebhookMonitorService(
            $this->entityManager,
            $this->bus,
            $this->params,
            $this->logger,
        );
    }
}
