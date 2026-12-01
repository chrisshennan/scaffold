<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260723131211 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Backport auth feature: add email verification, email-change, and password-reset token columns to user.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user
            ADD
              is_verified TINYINT NOT NULL,
            ADD
              verification_token BINARY(16) DEFAULT NULL,
            ADD
              pending_email VARCHAR(255) DEFAULT NULL,
            ADD
              email_change_token BINARY(16) DEFAULT NULL,
            ADD
              email_change_requested_at DATETIME DEFAULT NULL,
            ADD
              reset_password_token BINARY(16) DEFAULT NULL,
            ADD
              reset_password_requested_at DATETIME DEFAULT NULL
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649C1CC006B ON user (verification_token)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D64956F4FA25 ON user (email_change_token)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649452C9EC5 ON user (reset_password_token)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_8D93D649C1CC006B ON user');
        $this->addSql('DROP INDEX UNIQ_8D93D64956F4FA25 ON user');
        $this->addSql('DROP INDEX UNIQ_8D93D649452C9EC5 ON user');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user
            DROP
              is_verified,
            DROP
              verification_token,
            DROP
              pending_email,
            DROP
              email_change_token,
            DROP
              email_change_requested_at,
            DROP
              reset_password_token,
            DROP
              reset_password_requested_at
        SQL);
    }
}
