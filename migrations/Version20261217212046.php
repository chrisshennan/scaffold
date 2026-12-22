<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Scaffold core-bundle: blog post slugs are unique (AbstractBlogContent::$slug, unique: true), so the public
 * /blog/{slug} lookup can never match two posts. Fails if scaffold_blog already holds duplicate slugs: rename them first.
 */
final class Version20261217212046 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Unique index on scaffold_blog.slug (blog post slugs are unique).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B8F6225E989D9B62 ON scaffold_blog (slug)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_B8F6225E989D9B62 ON scaffold_blog');
    }
}
