<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Email;
use App\Entity\EmailSendDelivery;
use App\Entity\EmailSendJob;
use App\Entity\Event;
use App\Entity\User;
use App\Enum\EmailPurpose;
use App\Message\SendBulkEmailDelivery;
use App\Repository\EmailSendJobRepository;
use App\Service\Email\RecipientResolver;
use App\Service\QrService;
use App\Time\ClockInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @extends CRUDController<Email>
 */
final class EmailAdminController extends CRUDController
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly QrService $qr,
    ) {
    }

    #[\Override]
    public function editAction(Request $request): Response
    {
        // If editing from standalone admin and email has an event, redirect to child admin
        if (!$this->admin->isChild()) {
            $email = $this->admin->getSubject();

            if ($email->getEvent() instanceof Event) {
                // Redirect to the event child admin edit route
                $eventId = $email->getEvent()->getId();
                $emailId = $email->getId();

                return $this->redirectToRoute('admin_app_event_email_edit', [
                    'id' => $eventId,
                    'childId' => $emailId,
                ]);
            }
        }

        // Otherwise, proceed with normal edit action
        return parent::editAction($request);
    }

    public function sendProgressAction(EmailSendJobRepository $jobRepository): JsonResponse
    {
        $email = $this->admin->getSubject();
        \assert($email instanceof Email);
        $job = $jobRepository->findLatestForEmail($email);

        $progress = $job instanceof EmailSendJob ? $this->jobPayload($job) : [
            'status' => 'idle',
            'current' => 0,
            'total' => 0,
            'completed' => false,
        ];

        // Make sure to return fresh data, not cached
        return new JsonResponse($progress, 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function previewAction(): Response
    {
        $email = $this->admin->getSubject();
        $event = $email->getEvent();
        $img = null;
        $qr = null;
        if (null !== $event) {
            $img = $event->getPicture();
            if (EmailPurpose::TICKET_QR === $email->getPurpose()) {
                $qrGenerator = $this->qr;
                $qr = $qrGenerator->getQrBase64('test');
            }
        }
        $admin = $this->admin;

        return $this->render('emails/admin_preview.html.twig', [
            'body' => $email->getBody(),
            'qr' => $qr,
            'email' => $email,
            'admin' => $admin,
            'img' => $img,
        ]);
    }

    public function sendAction(
        RecipientResolver $recipientResolver,
        EmailSendJobRepository $jobRepository,
        EntityManagerInterface $entityManager,
        MessageBusInterface $messageBus,
        ClockInterface $clock,
    ): RedirectResponse|JsonResponse {
        $email = $this->admin->getSubject();
        \assert($email instanceof Email);
        $purpose = $email->getPurpose();

        if (!$purpose instanceof EmailPurpose) {
            $this->addFlash('sonata_flash_error', 'Email purpose not set.');

            return new RedirectResponse(
                $this->admin->generateUrl(
                    'list',
                    $this->admin->getFilterParameters()
                )
            );
        }

        if ($this->requestStack->getCurrentRequest()->isXmlHttpRequest()) {
            try {
                $user = $this->getUser();
                \assert($user instanceof User);
                $member = $user->getMember();
                $existing = $jobRepository->findLatestForEmail($email);
                if ($existing instanceof EmailSendJob && $existing->isActive()) {
                    return new JsonResponse($this->jobPayload($existing), Response::HTTP_ACCEPTED);
                }

                $purposes = [$purpose, ...$email->getRecipientGroups()];
                $recipients = 1 === \count($purposes)
                    ? $recipientResolver->resolve($purpose, $email->getEvent())
                    : $recipientResolver->resolveMultiple($purposes, $email->getEvent());
                $now = $clock->now();
                $job = new EmailSendJob($email, $member, \count($recipients), $now);
                $entityManager->persist($job);
                foreach ($recipients as $recipient) {
                    $entityManager->persist(new EmailSendDelivery($job, $recipient->email, $recipient->locale, $email));
                }
                if ([] === $recipients) {
                    $job->completeWithoutRecipients($now);
                }
                $entityManager->flush();

                if ([] !== $recipients) {
                    $deliveries = $entityManager->getRepository(EmailSendDelivery::class)->findBy(['job' => $job]);
                    foreach ($deliveries as $delivery) {
                        $deliveryId = $delivery->getId();
                        \assert(null !== $deliveryId);
                        $messageBus->dispatch(new SendBulkEmailDelivery($deliveryId));
                    }
                }

                return new JsonResponse($this->jobPayload($job), Response::HTTP_ACCEPTED);
            } catch (\Exception $e) {
                return new JsonResponse([
                    'success' => false,
                    'error' => $e->getMessage(),
                    'redirectUrl' => $this->admin->generateUrl('list', $this->admin->getFilterParameters()),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        return new RedirectResponse(
            $this->admin->generateUrl(
                'list',
                $this->admin->getFilterParameters()
            )
        );
    }

    private function jobPayload(EmailSendJob $job): array
    {
        return [
            'success' => true,
            'jobId' => $job->getId(),
            'status' => $job->getStatus(),
            'current' => $job->getProcessedRecipients(),
            'total' => $job->getTotalRecipients(),
            'sent' => $job->getSentRecipients(),
            'count' => $job->getSentRecipients(),
            'failed' => $job->getFailedRecipients(),
            'completed' => !$job->isActive(),
            'progressUrl' => $this->admin->generateObjectUrl('send_progress', $job->getEmail()),
            'listUrl' => $this->admin->generateUrl('list', $this->admin->getFilterParameters()),
            'redirectUrl' => $this->admin->generateUrl('list', $this->admin->getFilterParameters()),
        ];
    }
}
