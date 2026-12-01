<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Workspace;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Workspace>
 */
final class WorkspaceFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Workspace::class;
    }

    /**
     * @return array{
     *   name: string
     * }
     */
    protected function defaults(): array
    {
        return [
            'name' => self::faker()->text(255),
        ];
    }
}
