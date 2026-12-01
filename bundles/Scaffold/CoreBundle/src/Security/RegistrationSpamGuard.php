<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Security;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final class RegistrationSpamGuard
{
    private const int MIN_FORM_SECONDS = 3;
    private const int MAX_FORM_SECONDS = 3600;
    private const float SFS_CONFIDENCE_THRESHOLD = 75.0;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire(param: 'kernel.secret')]
        private readonly string $kernelSecret,
    ) {
    }

    public function createFormToken(): string
    {
        $timestamp = (string) time();

        return sprintf('%s.%s', $timestamp, hash_hmac('sha256', $timestamp, $this->kernelSecret));
    }

    public function isSpam(?string $honeypot, ?string $formToken, string $email): bool
    {
        if ($honeypot !== null && $honeypot !== '') {
            $this->logger->info('Registration blocked: honeypot field filled', ['email' => $email]);

            return true;
        }

        if (!$this->isValidFormToken($formToken)) {
            $this->logger->info('Registration blocked: invalid form timing token', ['email' => $email]);

            return true;
        }

        if ($this->isListedByStopForumSpam($email)) {
            $this->logger->info('Registration blocked: StopForumSpam match', ['email' => $email]);

            return true;
        }

        return false;
    }

    private function isValidFormToken(?string $formToken): bool
    {
        if ($formToken === null || !str_contains($formToken, '.')) {
            return false;
        }

        [$timestamp, $signature] = explode('.', $formToken, 2);

        if (!hash_equals(hash_hmac('sha256', $timestamp, $this->kernelSecret), $signature)) {
            return false;
        }

        $age = time() - (int) $timestamp;

        return $age >= self::MIN_FORM_SECONDS && $age <= self::MAX_FORM_SECONDS;
    }

    private function isListedByStopForumSpam(string $email): bool
    {
        try {
            $response = $this->httpClient->request('GET', 'https://api.stopforumspam.org/api', [
                'query' => [
                    'email' => $email,
                    'json' => 1,
                    'confidence' => 1,
                ],
                'timeout' => 2.0,
            ]);

            $data = $response->toArray();
        } catch (Throwable $exception) {
            $this->logger->warning('StopForumSpam lookup failed, failing open', [
                'email' => $email,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }

        $emailResult = $data['email'] ?? null;
        if (!is_array($emailResult)) {
            return false;
        }

        return ($emailResult['appears'] ?? 0) === 1 && (float) ($emailResult['confidence'] ?? 0) >= self::SFS_CONFIDENCE_THRESHOLD;
    }
}
