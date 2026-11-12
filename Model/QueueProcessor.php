<?php
/**
 * SMCstylus_MailManager – Sends the queued emails.
 *
 * Runs under SMCstylus_MainCore's BoundedRun (one run at a time, time budget, run reported to Cron Manager),
 * oldest first, over one SMTP connection. A failure is tried again after 1, 5 and 15 minutes; after that
 * the email is marked failed and the failure is reported.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\Event\ManagerInterface as EventManager;
use SMCstylus\MainCore\Model\Job\BoundedRun;

class QueueProcessor
{
    public const LOCK = 'smc_mailmanager_queue';
    public const JOB_CODE = 'smcstylus_mailmanager_send_queue';
    /** Seconds one run may take; cron starts the next one every minute */
    private const BUDGET = 50;

    /** @var Config */
    private Config $config;
    /** @var EmailRepository */
    private EmailRepository $repository;
    /** @var SmtpSender */
    private SmtpSender $sender;
    /** @var Backoff */
    private Backoff $backoff;
    /** @var BoundedRun */
    private BoundedRun $boundedRun;
    /** @var EventManager */
    private EventManager $eventManager;

    /**
     * @param Config $config
     * @param EmailRepository $repository
     * @param SmtpSender $sender
     * @param Backoff $backoff
     * @param BoundedRun $boundedRun
     * @param EventManager $eventManager
     */
    public function __construct(
        Config $config,
        EmailRepository $repository,
        SmtpSender $sender,
        Backoff $backoff,
        BoundedRun $boundedRun,
        EventManager $eventManager
    ) {
        $this->config = $config;
        $this->repository = $repository;
        $this->sender = $sender;
        $this->backoff = $backoff;
        $this->boundedRun = $boundedRun;
        $this->eventManager = $eventManager;
    }

    /**
     * @param int $limit
     * @return array{sent:int, retried:int, failed:int, disabled:int}
     */
    public function run(int $limit = 50): array
    {
        $result = ['sent' => 0, 'retried' => 0, 'failed' => 0, 'disabled' => 0];
        $seen = [];
        try {
            $this->boundedRun->execute(
                self::LOCK,
                self::BUDGET,
                function () use ($limit, &$seen): array {
                    // an email is handled once per run, even if saving its new status failed
                    $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
                    return array_values(array_filter(
                        $this->repository->getDue($limit, $now),
                        static fn(Email $e) => !isset($seen[(int)$e->getId()])
                    ));
                },
                function (Email $email) use (&$result, &$seen): void {
                    $seen[(int)$email->getId()] = true;
                    $result[$this->sendOne($email, new \DateTimeImmutable('now', new \DateTimeZone('UTC')))]++;
                },
                null,
                null,
                self::JOB_CODE
            );
        } finally {
            $this->sender->close();
        }

        return $result;
    }

    /**
     * @param Email $email
     * @param \DateTimeImmutable $now
     * @return string sent|retried|failed|disabled
     */
    private function sendOne(Email $email, \DateTimeImmutable $now): string
    {
        $storeId = $email->getData('store_id') !== null ? (int)$email->getData('store_id') : null;
        if ($this->config->isLogOnly() || $this->config->isNativeDisabled($storeId)) {
            // switched off after it was queued: it does not leave
            $email->setData('status', Email::STATUS_DISABLED);
            $email->setData('next_attempt_at', null);
            $this->repository->save($email);
            return 'disabled';
        }
        $attempts = (int)$email->getData('attempts') + 1;
        $email->setData('attempts', $attempts);
        $raw = (string)$email->getData('raw_message');
        try {
            if ($raw === '') {
                throw new \RuntimeException((string)__('The content of this email is no longer available.'));
            }
            $this->sender->send($raw);
            $email->setData('status', Email::STATUS_SENT);
            $email->setData('sent_at', $now->format('Y-m-d H:i:s'));
            $email->setData('next_attempt_at', null);
            $email->setData('last_error', null);
            if ((int)$email->getData('is_masked')) {
                $email->setData('raw_message', null);
            }
            $this->repository->save($email);
            return 'sent';
        } catch (\Throwable $e) {
            $email->setData('last_error', $e->getMessage());
            $next = $raw === '' ? null : $this->backoff->next($attempts, $now);
            if ($next !== null) {
                $email->setData('next_attempt_at', $next->format('Y-m-d H:i:s'));
                $this->repository->save($email);
                return 'retried';
            }
            $email->setData('status', Email::STATUS_FAILED);
            $email->setData('next_attempt_at', null);
            $this->repository->save($email);
            $this->eventManager->dispatch(Dispatcher::EVENT_FAILED, ['email' => $email]);
            return 'failed';
        }
    }
}
