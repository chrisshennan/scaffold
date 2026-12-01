<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Factory;

use InvalidArgumentException;
use ReflectionClass;
use Scaffold\CoreBundle\Entity\AbstractUser;

final readonly class UserFactory
{
    /**
     * @param class-string<AbstractUser> $userClass
     */
    public function __construct(private string $userClass)
    {
    }

    public function create(): AbstractUser
    {
        if (!is_a($this->userClass, AbstractUser::class, true)) {
            throw new InvalidArgumentException(sprintf('Configured user class "%s" must extend "%s".', $this->userClass, AbstractUser::class));
        }

        $reflection = new ReflectionClass($this->userClass);
        if (!$reflection->isInstantiable()) {
            throw new InvalidArgumentException(sprintf('Configured user class "%s" must be instantiable.', $this->userClass));
        }

        $user = new $this->userClass();

        return $user;
    }
}
