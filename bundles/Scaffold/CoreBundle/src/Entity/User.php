<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Scaffold\CoreBundle\Repository\UserRepository;

#[ORM\Entity(repositoryClass: UserRepository::class)]
class User extends AbstractUser
{
}
