<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Factory;

use InvalidArgumentException;
use ReflectionClass;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;

final readonly class WorkspaceFactory
{
    /**
     * @param class-string<AbstractWorkspace> $workspaceClass
     */
    public function __construct(private string $workspaceClass)
    {
    }

    public function create(): AbstractWorkspace
    {
        if (!is_a($this->workspaceClass, AbstractWorkspace::class, true)) {
            throw new InvalidArgumentException(sprintf('Configured workspace class "%s" must extend "%s".', $this->workspaceClass, AbstractWorkspace::class));
        }

        $reflection = new ReflectionClass($this->workspaceClass);
        if (!$reflection->isInstantiable()) {
            throw new InvalidArgumentException(sprintf('Configured workspace class "%s" must be instantiable.', $this->workspaceClass));
        }

        return new $this->workspaceClass();
    }
}
