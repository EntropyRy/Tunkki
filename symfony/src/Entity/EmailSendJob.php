<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EmailSendJobRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmailSendJobRepository::class)]
#[ORM\Table(name: 'email_send_job')]
class EmailSendJob
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_COMPLETED = 'completed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Email $email;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Member $requestedBy;

    #[ORM\Column(type: Types::STRING, length: 20)]
    private string $status = self::STATUS_QUEUED;

    #[ORM\Column(type: Types::INTEGER)]
    private int $totalRecipients = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $processedRecipients = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $sentRecipients = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $failedRecipients = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    public function __construct(Email $email, Member $requestedBy, int $totalRecipients, \DateTimeImmutable $createdAt)
    {
        $this->email = $email;
        $this->requestedBy = $requestedBy;
        $this->totalRecipients = $totalRecipients;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getEmail(): Email { return $this->email; }
    public function getRequestedBy(): Member { return $this->requestedBy; }
    public function getStatus(): string { return $this->status; }
    public function getTotalRecipients(): int { return $this->totalRecipients; }
    public function getProcessedRecipients(): int { return $this->processedRecipients; }
    public function getSentRecipients(): int { return $this->sentRecipients; }
    public function getFailedRecipients(): int { return $this->failedRecipients; }
    public function isActive(): bool { return self::STATUS_COMPLETED !== $this->status; }

    public function markStarted(\DateTimeImmutable $now): void
    {
        if (self::STATUS_QUEUED === $this->status) {
            $this->status = self::STATUS_SENDING;
            $this->startedAt = $now;
        }
    }

    public function recordDelivery(bool $sent, \DateTimeImmutable $now): void
    {
        ++$this->processedRecipients;
        if ($sent) {
            ++$this->sentRecipients;
        } else {
            ++$this->failedRecipients;
        }
        if ($this->processedRecipients >= $this->totalRecipients) {
            $this->status = self::STATUS_COMPLETED;
            $this->finishedAt = $now;
        }
    }

    public function completeWithoutRecipients(\DateTimeImmutable $now): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->finishedAt = $now;
    }
}
