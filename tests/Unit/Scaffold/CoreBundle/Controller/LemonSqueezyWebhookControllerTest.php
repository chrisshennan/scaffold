<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Scaffold\CoreBundle\Controller\LemonSqueezyWebhookController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @internal
 */
#[CoversClass(LemonSqueezyWebhookController::class)]
final class LemonSqueezyWebhookControllerTest extends TestCase
{
    public function testEmptySigningSecretFailsClosedEvenWithMatchingEmptyKeySignature(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(self::never())->method('dispatch');

        $controller = new LemonSqueezyWebhookController($entityManager, $messageBus, new NullLogger(), '');

        $body = '{"meta":{"event_name":"subscription_created"},"data":{}}';
        $request = Request::create('/webhook/lemonsqueezy', 'POST', content: $body);
        // Forged with an empty HMAC key, which would validate if the secret were unchecked.
        $request->headers->set('X-Signature', hash_hmac('sha256', $body, ''));

        $response = $controller($request);

        self::assertSame(503, $response->getStatusCode());
    }
}
