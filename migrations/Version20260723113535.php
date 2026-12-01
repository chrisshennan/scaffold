<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260723113535 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Backport entity refactor: make scaffold_author job_title/website non-nullable (matches noticeboards.info AbstractAuthor).';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql("UPDATE scaffold_author SET job_title = '' WHERE job_title IS NULL");
        $this->addSql("UPDATE scaffold_author SET website = '' WHERE website IS NULL");
        $this->addSql(<<<'SQL'
            ALTER TABLE
              scaffold_author
            CHANGE
              id id BINARY(16) NOT NULL,
            CHANGE
              job_title job_title VARCHAR(255) NOT NULL,
            CHANGE
              website website VARCHAR(255) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              scaffold_blog
            CHANGE
              id id BINARY(16) NOT NULL,
            CHANGE
              published_at published_at DATETIME DEFAULT NULL,
            CHANGE
              created_at created_at DATETIME NOT NULL,
            CHANGE
              updated_at updated_at DATETIME NOT NULL,
            CHANGE
              author_id author_id BINARY(16) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user
            CHANGE
              id id BINARY(16) NOT NULL,
            CHANGE
              created_at created_at DATETIME NOT NULL,
            CHANGE
              updated_at updated_at DATETIME NOT NULL
        SQL);
        $this->addSql('ALTER TABLE user_workspace DROP FOREIGN KEY `FK_8D748DFD82D40A1F`');
        $this->addSql('ALTER TABLE user_workspace DROP FOREIGN KEY `FK_8D748DFDA76ED395`');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user_workspace
            CHANGE
              user_id user_id BINARY(16) NOT NULL,
            CHANGE
              workspace_id workspace_id BINARY(16) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user_workspace
            ADD
              CONSTRAINT FK_8D748DFD82D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user_workspace
            ADD
              CONSTRAINT FK_8D748DFDA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              waitlist_entry
            CHANGE
              id id BINARY(16) NOT NULL,
            CHANGE
              created_at created_at DATETIME NOT NULL,
            CHANGE
              updated_at updated_at DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              workspace
            CHANGE
              id id BINARY(16) NOT NULL,
            CHANGE
              created_at created_at DATETIME NOT NULL,
            CHANGE
              updated_at updated_at DATETIME NOT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE
              scaffold_author
            CHANGE
              id id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)',
            CHANGE
              job_title job_title VARCHAR(255) DEFAULT NULL,
            CHANGE
              website website VARCHAR(255) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              scaffold_blog
            CHANGE
              id id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)',
            CHANGE
              published_at published_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)',
            CHANGE
              created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            CHANGE
              updated_at updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)',
            CHANGE
              author_id author_id BINARY(16) DEFAULT NULL COMMENT '(DC2Type:uuid)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user
            CHANGE
              id id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)',
            CHANGE
              created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            CHANGE
              updated_at updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql('ALTER TABLE user_workspace DROP FOREIGN KEY FK_8D748DFDA76ED395');
        $this->addSql('ALTER TABLE user_workspace DROP FOREIGN KEY FK_8D748DFD82D40A1F');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user_workspace
            CHANGE
              user_id user_id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)',
            CHANGE
              workspace_id workspace_id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user_workspace
            ADD
              CONSTRAINT `FK_8D748DFDA76ED395` FOREIGN KEY (user_id) REFERENCES user (id) ON
            UPDATE
              NO ACTION ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              user_workspace
            ADD
              CONSTRAINT `FK_8D748DFD82D40A1F` FOREIGN KEY (workspace_id) REFERENCES workspace (id) ON
            UPDATE
              NO ACTION ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              waitlist_entry
            CHANGE
              id id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)',
            CHANGE
              created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            CHANGE
              updated_at updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              workspace
            CHANGE
              id id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)',
            CHANGE
              created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            CHANGE
              updated_at updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
    }
}
