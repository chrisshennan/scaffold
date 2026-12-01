<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Scaffold\CoreBundle\Repository\BlogContentRepository;

#[ORM\Entity(repositoryClass: BlogContentRepository::class)]
#[ORM\Table(name: 'scaffold_blog')]
class BlogContent extends AbstractBlogContent
{
}
