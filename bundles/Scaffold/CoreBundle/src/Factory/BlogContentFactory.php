<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Factory;

use InvalidArgumentException;
use ReflectionClass;
use Scaffold\CoreBundle\Entity\AbstractBlogContent;

final readonly class BlogContentFactory
{
    /**
     * @param class-string<AbstractBlogContent> $blogContentClass
     */
    public function __construct(private string $blogContentClass)
    {
    }

    public function create(): AbstractBlogContent
    {
        if (!is_a($this->blogContentClass, AbstractBlogContent::class, true)) {
            throw new InvalidArgumentException(sprintf('Configured blog content class "%s" must extend "%s".', $this->blogContentClass, AbstractBlogContent::class));
        }

        $reflection = new ReflectionClass($this->blogContentClass);
        if (!$reflection->isInstantiable()) {
            throw new InvalidArgumentException(sprintf('Configured blog content class "%s" must be instantiable.', $this->blogContentClass));
        }

        return new $this->blogContentClass();
    }
}
