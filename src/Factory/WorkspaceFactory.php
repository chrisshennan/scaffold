<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Workspace;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * @extends PersistentProxyObjectFactory<Workspace>
 */
final class WorkspaceFactory extends PersistentProxyObjectFactory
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
