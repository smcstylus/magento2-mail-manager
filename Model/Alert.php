<?php
/**
 * SMCstylus_MailManager – Tells the admin that an email could not be sent.
 *
 * An admin notification at once and, when an address is set, an alert email sent by the next cron run (never
 * inside the request that failed, which may already be waiting on an unreachable server). At most one of
 * each every 30 minutes; the next one says how many more failed meanwhile. Never raised for the alert email
 * itself (see Dispatcher::ALERT_TEMPLATE).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Notification\NotifierInterface;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Model\Mail\AlertMailer;

class Alert
{
    public const CACHE_LAST = 'smc_mailmanager_alert_last';
    public const CACHE_SUPPRESSED = 'smc_mailmanager_alert_suppressed';
    public const CACHE_PENDING = 'smc_mailmanager_alert_pending';
    private const WINDOW = 1800;

    /** @var Config */
    private Config $config;
    /** @var NotifierInterface */
    private NotifierInterface $notifier;
    /** @var AlertMailer */
    private AlertMailer $mailer;
    /** @var CacheInterface */
    private CacheInterface $cache;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param Config $config
     * @param NotifierInterface $notifier
     * @param AlertMailer $mailer
     * @param CacheInterface $cache
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Config $config,
        NotifierInterface $notifier,
        AlertMailer $mailer,
        CacheInterface $cache,
        LoggerManager $loggerManager
    ) {
        $this->config = $config;
        $this->notifier = $notifier;
        $this->mailer = $mailer;
        $this->cache = $cache;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @param Email $email
     * @return void
     */
    public function failed(Email $email): void
    {
        $now = time();
        $last = (int)$this->cache->load(self::CACHE_LAST);
        if ($last && $now - $last < self::WINDOW) {
            $this->cache->save((string)((int)$this->cache->load(self::CACHE_SUPPRESSED) + 1), self::CACHE_SUPPRESSED, [], self::WINDOW * 4);
            return;
        }
        $more = (int)$this->cache->load(self::CACHE_SUPPRESSED);
        $this->cache->save((string)$now, self::CACHE_LAST, [], self::WINDOW);
        $this->cache->remove(self::CACHE_SUPPRESSED);

        $title = (string)__('Mail Manager: an email could not be sent');
        $text = (string)__('To %1, subject "%2": %3', (string)$email->getData('recipients'), (string)$email->getData('subject'), (string)$email->getData('last_error'));
        if ($more > 0) {
            $text .= ' ' . (string)__('%1 more emails failed in the last 30 minutes.', $more);
        }
        try {
            $this->notifier->addCritical($title, $text);
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_MailManager')->error('Admin notification failed: ' . $e->getMessage());
        }
        if ($this->config->getAlertEmail() !== '') {
            $this->cache->save((string)json_encode([
                'recipients' => (string)$email->getData('recipients'),
                'subject' => (string)$email->getData('subject'),
                'error' => (string)$email->getData('last_error'),
                'attempts' => (int)$email->getData('attempts'),
                'logged_at' => (string)$email->getData('created_at'),
                'more' => $more,
            ]), self::CACHE_PENDING, [], 86400);
        }
    }

    /**
     * Sends the waiting alert email, if any (cron).
     *
     * @return void
     */
    public function flush(): void
    {
        $pending = (string)$this->cache->load(self::CACHE_PENDING);
        $to = $this->config->getAlertEmail();
        if ($pending === '') {
            return;
        }
        $this->cache->remove(self::CACHE_PENDING);
        $vars = json_decode($pending, true);
        if ($to !== '' && is_array($vars)) {
            $this->mailer->send(Dispatcher::ALERT_TEMPLATE, [$to], $vars);
        }
    }
}
