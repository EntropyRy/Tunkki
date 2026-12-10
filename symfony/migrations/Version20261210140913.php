<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261210140913 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX IDX_EMAIL_SEND_DELIVERY_JOB_STATUS ON email_send_delivery');
        $this->addSql('ALTER TABLE email_send_delivery CHANGE processed_at processed_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE email_send_delivery RENAME INDEX idx_email_send_delivery_image TO IDX_6F6AFA923DA5256D');
        $this->addSql('ALTER TABLE email_send_job CHANGE created_at created_at DATETIME NOT NULL, CHANGE started_at started_at DATETIME DEFAULT NULL, CHANGE finished_at finished_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE email_send_job RENAME INDEX idx_email_send_job_email TO IDX_5CAEACA8A832C1C9');
        $this->addSql('ALTER TABLE email_send_job RENAME INDEX idx_email_send_job_requested_by TO IDX_5CAEACA84DA1E751');
        $this->addSql('DROP INDEX IDX_75EA56E016BA31DB ON messenger_messages');
        $this->addSql('DROP INDEX IDX_75EA56E0E3BD61CE ON messenger_messages');
        $this->addSql('DROP INDEX IDX_75EA56E0FB7336F0 ON messenger_messages');
        $this->addSql('ALTER TABLE messenger_messages CHANGE created_at created_at DATETIME NOT NULL, CHANGE available_at available_at DATETIME NOT NULL, CHANGE delivered_at delivered_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE email_send_delivery CHANGE processed_at processed_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE INDEX IDX_EMAIL_SEND_DELIVERY_JOB_STATUS ON email_send_delivery (job_id, status)');
        $this->addSql('ALTER TABLE email_send_delivery RENAME INDEX idx_6f6afa923da5256d TO IDX_EMAIL_SEND_DELIVERY_IMAGE');
        $this->addSql('ALTER TABLE email_send_job CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE started_at started_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE finished_at finished_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE email_send_job RENAME INDEX idx_5caeaca8a832c1c9 TO IDX_EMAIL_SEND_JOB_EMAIL');
        $this->addSql('ALTER TABLE email_send_job RENAME INDEX idx_5caeaca84da1e751 TO IDX_EMAIL_SEND_JOB_REQUESTED_BY');
        $this->addSql('DROP INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages');
        $this->addSql('ALTER TABLE messenger_messages CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE available_at available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE delivered_at delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE INDEX IDX_75EA56E016BA31DB ON messenger_messages (delivered_at)');
        $this->addSql('CREATE INDEX IDX_75EA56E0E3BD61CE ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0 ON messenger_messages (queue_name)');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
