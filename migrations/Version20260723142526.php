<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260723142526 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Backport subscription billing: create scaffold_subscription and scaffold_webhook tables.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE scaffold_subscription (
              id BINARY(16) NOT NULL,
              provider VARCHAR(64) NOT NULL,
              subscription_status VARCHAR(255) NOT NULL,
              subscription_identifier VARCHAR(255) DEFAULT NULL,
              metadata JSON NOT NULL,
              expires_at DATETIME DEFAULT NULL,
              activated_at DATETIME DEFAULT NULL,
              cancellation_reason LONGTEXT NOT NULL,
              cancelled_at DATETIME DEFAULT NULL,
              created_at DATETIME NOT NULL,
              updated_at DATETIME NOT NULL,
              workspace_id BINARY(16) NOT NULL,
              INDEX IDX_C08A48BD82D40A1F (workspace_id),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE scaffold_webhook (
              id BINARY(16) NOT NULL,
              provider VARCHAR(64) NOT NULL,
              event VARCHAR(128) NOT NULL,
              payload JSON NOT NULL,
              meta JSON NOT NULL,
              status VARCHAR(255) NOT NULL,
              created_at DATETIME NOT NULL,
              updated_at DATETIME NOT NULL,
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              scaffold_subscription
            ADD
              CONSTRAINT FK_C08A48BD82D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE scaffold_subscription DROP FOREIGN KEY FK_C08A48BD82D40A1F');
        $this->addSql('DROP TABLE scaffold_subscription');
        $this->addSql('DROP TABLE scaffold_webhook');
    }
}
