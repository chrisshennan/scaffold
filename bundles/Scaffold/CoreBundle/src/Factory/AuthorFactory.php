<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Factory;

use InvalidArgumentException;
use ReflectionClass;
use Scaffold\CoreBundle\Entity\AbstractAuthor;

final readonly class AuthorFactory
{
    /**
     * @param class-string<AbstractAuthor> $authorClass
     */
    public function __construct(private string $authorClass)
    {
    }

    public function create(): AbstractAuthor
    {
        if (!is_a($this->authorClass, AbstractAuthor::class, true)) {
            throw new InvalidArgumentException(sprintf('Configured author class "%s" must extend "%s".', $this->authorClass, AbstractAuthor::class));
        }

        $reflection = new ReflectionClass($this->authorClass);
        if (!$reflection->isInstantiable()) {
            throw new InvalidArgumentException(sprintf('Configured author class "%s" must be instantiable.', $this->authorClass));
        }

        return new $this->authorClass();
    }
}
