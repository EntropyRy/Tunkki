<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Sonata\SonataMediaMedia;
use App\Enum\EmailPurpose;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'email_send_delivery')]
#[ORM\UniqueConstraint(name: 'uniq_email_send_delivery_recipient', columns: ['job_id', 'recipient_email'])]
class EmailSendDelivery
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $subject;

    #[ORM\Column(type: Types::TEXT)]
    private string $body;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $replyTo;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $addLoginLinksToFooter;

    #[ORM\Column(type: Types::STRING, length: 255, enumType: EmailPurpose::class)]
    private EmailPurpose $purpose;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?SonataMediaMedia $image;

    #[ORM\Column(type: Types::STRING, length: 20)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $failureMessage = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $processedAt = null;

    public function __construct(#[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private EmailSendJob $job, #[ORM\Column(type: Types::STRING, length: 255)]
        private string $recipientEmail, #[ORM\Column(type: Types::STRING, length: 10)]
        private string $locale, Email $email)
    {
        $this->subject = $email->getSubject();
        $this->body = $email->getBody();
        $this->replyTo = $email->getReplyTo();
        $this->addLoginLinksToFooter = (bool) $email->getAddLoginLinksToFooter();
        $this->purpose = $email->getPurpose() ?? throw new \LogicException('Bulk email must have a purpose.');
        $this->image = $email->getEvent()?->getPicture();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getJob(): EmailSendJob
    {
        return $this->job;
    }

    public function getRecipientEmail(): string
    {
        return $this->recipientEmail;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getReplyTo(): ?string
    {
        return $this->replyTo;
    }

    public function getPurpose(): EmailPurpose
    {
        return $this->purpose;
    }

    public function getImage(): ?SonataMediaMedia
    {
        return $this->image;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getAddLoginLinksToFooter(): bool
    {
        return $this->addLoginLinksToFooter;
    }

    public function claim(): bool
    {
        if (self::STATUS_PENDING !== $this->status) {
            return false;
        }
        $this->status = self::STATUS_PROCESSING;

        return true;
    }

    public function complete(bool $sent, \DateTimeImmutable $now, ?string $failureMessage = null): void
    {
        $this->status = $sent ? self::STATUS_SENT : self::STATUS_FAILED;
        $this->failureMessage = $failureMessage;
        $this->processedAt = $now;
    }
}
