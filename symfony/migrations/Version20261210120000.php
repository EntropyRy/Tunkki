<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add persistent bulk email delivery jobs and Doctrine Messenger transport';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE email_send_job (id INT AUTO_INCREMENT NOT NULL, email_id INT NOT NULL, requested_by_id INT NOT NULL, status VARCHAR(20) NOT NULL, total_recipients INT NOT NULL, processed_recipients INT NOT NULL, sent_recipients INT NOT NULL, failed_recipients INT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', started_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', finished_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_EMAIL_SEND_JOB_EMAIL (email_id), INDEX IDX_EMAIL_SEND_JOB_REQUESTED_BY (requested_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE email_send_job ADD CONSTRAINT FK_EMAIL_SEND_JOB_EMAIL FOREIGN KEY (email_id) REFERENCES email (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE email_send_job ADD CONSTRAINT FK_EMAIL_SEND_JOB_REQUESTED_BY FOREIGN KEY (requested_by_id) REFERENCES member (id)');
        $this->addSql('CREATE TABLE email_send_delivery (id INT AUTO_INCREMENT NOT NULL, job_id INT NOT NULL, image_id INT DEFAULT NULL, recipient_email VARCHAR(255) NOT NULL, locale VARCHAR(10) NOT NULL, subject VARCHAR(255) NOT NULL, body LONGTEXT NOT NULL, reply_to VARCHAR(255) DEFAULT NULL, add_login_links_to_footer TINYINT(1) NOT NULL, purpose VARCHAR(255) NOT NULL, status VARCHAR(20) NOT NULL, failure_message LONGTEXT DEFAULT NULL, processed_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_EMAIL_SEND_DELIVERY_JOB_STATUS (job_id, status), INDEX IDX_EMAIL_SEND_DELIVERY_IMAGE (image_id), UNIQUE INDEX UNIQ_EMAIL_SEND_DELIVERY_RECIPIENT (job_id, recipient_email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE email_send_delivery ADD CONSTRAINT FK_EMAIL_SEND_DELIVERY_JOB FOREIGN KEY (job_id) REFERENCES email_send_job (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE email_send_delivery ADD CONSTRAINT FK_EMAIL_SEND_DELIVERY_IMAGE FOREIGN KEY (image_id) REFERENCES media__media (id) ON DELETE SET NULL');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE email_send_delivery');
        $this->addSql('DROP TABLE email_send_job');
        $this->addSql('DROP TABLE messenger_messages');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
