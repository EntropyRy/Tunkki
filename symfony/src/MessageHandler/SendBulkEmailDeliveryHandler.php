<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\EmailSendDelivery;
use App\Message\SendBulkEmailDelivery;
use App\Service\Email\EmailService;
use App\Time\ClockInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SendBulkEmailDeliveryHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailService $emailService,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(SendBulkEmailDelivery $message): void
    {
        $delivery = $this->claim($message->deliveryId);
        if (!$delivery instanceof EmailSendDelivery) {
            return;
        }

        try {
            $this->emailService->sendDelivery($delivery);
            $this->complete($delivery->getId(), true);
        } catch (\Throwable $exception) {
            // A per-recipient transport failure is part of a bulk result. Do
            // not throw it back to Messenger: retrying can duplicate mail.
            $this->complete($delivery->getId(), false, $exception->getMessage());
        }
    }

    private function claim(int $deliveryId): ?EmailSendDelivery
    {
        $delivery = $this->entityManager->find(EmailSendDelivery::class, $deliveryId);
        if (!$delivery instanceof EmailSendDelivery || !$delivery->claim()) {
            return null;
        }
        $delivery->getJob()->markStarted($this->clock->now());
        $this->entityManager->flush();

        return $delivery;
    }

    private function complete(?int $deliveryId, bool $sent, ?string $failure = null): void
    {
        if (null === $deliveryId) {
            return;
        }
        $delivery = $this->entityManager->find(EmailSendDelivery::class, $deliveryId);
        if (!$delivery instanceof EmailSendDelivery || EmailSendDelivery::STATUS_PROCESSING !== $delivery->getStatus()) {
            return;
        }
        $now = $this->clock->now();
        $delivery->complete($sent, $now, $failure ? mb_substr($failure, 0, 1000) : null);
        $job = $delivery->getJob();
        $job->recordDelivery($sent, $now);
        if (!$job->isActive() && $job->getSentRecipients() > 0) {
            $job->getEmail()->setSentAt($now);
            $job->getEmail()->setSentBy($job->getRequestedBy());
        }
        $this->entityManager->flush();
    }

}
