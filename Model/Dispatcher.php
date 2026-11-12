<?php
/**
 * SMCstylus_MailManager – Decides what happens to an email.
 *
 * Logs it, then: not sent (log only or Magento's sending switched off), blocked (a recipient is blocked),
 * queued (its type goes through the background queue and no link carries a secret) or sent at once.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\MailMessageInterface;
use Magento\Framework\Serialize\Serializer\Json;
use SMCstylus\MailManager\Model\Source\Category;

class Dispatcher
{
    /** The failure alert of this module: always sent at once and never alerted about itself */
    public const ALERT_TEMPLATE = 'smc_mailmanager_failure_alert';

    /** The settings page test email: always sent at once */
    public const TEST_TEMPLATE = 'smc_mailmanager_test_email';

    /** Event raised when an email ends as failed: ['email' => Email] */
    public const EVENT_FAILED = 'smc_mailmanager_email_failed';

    /** @var Config */
    private Config $config;
    /** @var EmailFactory */
    private EmailFactory $emailFactory;
    /** @var EmailRepository */
    private EmailRepository $repository;
    /** @var MessageParser */
    private MessageParser $parser;
    /** @var Classifier */
    private Classifier $classifier;
    /** @var Masker */
    private Masker $masker;
    /** @var Blacklist */
    private Blacklist $blacklist;
    /** @var TemplateInfo */
    private TemplateInfo $templateInfo;
    /** @var SmtpSender */
    private SmtpSender $sender;
    /** @var EventManager */
    private EventManager $eventManager;
    /** @var Json */
    private Json $json;

    /**
     * @param Config $config
     * @param EmailFactory $emailFactory
     * @param EmailRepository $repository
     * @param MessageParser $parser
     * @param Classifier $classifier
     * @param Masker $masker
     * @param Blacklist $blacklist
     * @param TemplateInfo $templateInfo
     * @param SmtpSender $sender
     * @param EventManager $eventManager
     * @param Json $json
     */
    public function __construct(
        Config $config,
        EmailFactory $emailFactory,
        EmailRepository $repository,
        MessageParser $parser,
        Classifier $classifier,
        Masker $masker,
        Blacklist $blacklist,
        TemplateInfo $templateInfo,
        SmtpSender $sender,
        EventManager $eventManager,
        Json $json
    ) {
        $this->config = $config;
        $this->emailFactory = $emailFactory;
        $this->repository = $repository;
        $this->parser = $parser;
        $this->classifier = $classifier;
        $this->masker = $masker;
        $this->blacklist = $blacklist;
        $this->templateInfo = $templateInfo;
        $this->sender = $sender;
        $this->eventManager = $eventManager;
        $this->json = $json;
    }

    /**
     * @param MailMessageInterface $message
     * @param array $context from MailContext::take()
     * @return Email
     * @throws MailException when an email sent at once fails, as Magento's own transport does
     */
    public function handle(MailMessageInterface $message, array $context): Email
    {
        $raw = (string)$message->getRawMessage();
        $templateId = isset($context['template_id']) ? (string)$context['template_id'] : null;
        $storeId = isset($context['store_id']) ? (int)$context['store_id'] : null;
        try {
            $parsed = $this->parser->parse($raw);
            $info = $this->templateInfo->describe($templateId);
            $category = $this->classifier->classify($templateId, $info['orig_code']);
            [$html, $masked] = $this->masker->mask($parsed['html']);
        } catch (\Throwable $e) {
            // logging must never stop an email: keep a minimal row and send it (raw not kept, nothing to inspect)
            $parsed = ['subject' => method_exists($message, 'getSubject') ? (string)$message->getSubject() : '', 'from' => '',
                'to' => $this->addressesOf($message, 'getTo'), 'cc' => $this->addressesOf($message, 'getCc'),
                'bcc' => $this->addressesOf($message, 'getBcc'), 'html' => '', 'attachments' => [], 'unreadable' => true];
            $info = ['label' => null, 'orig_code' => null];
            $category = $this->classifier->classify($templateId, null);
            $html = '';
            $masked = true;
        }
        // password and security emails never keep their MIME message, even without a link to hide
        $keepRaw = !$masked && $category !== Category::SECURITY;

        $email = $this->emailFactory->create();
        $email->setData([
            'category' => $category,
            'template_id' => $templateId,
            'template_label' => $info['label'],
            'store_id' => $storeId,
            'subject' => $parsed['subject'],
            'sender' => $parsed['from'],
            'recipients' => implode(', ', $parsed['to']),
            'cc' => $parsed['cc'] ? implode(', ', $parsed['cc']) : null,
            'bcc' => $parsed['bcc'] ? implode(', ', $parsed['bcc']) : null,
            'body_html' => $html,
            'attachments' => $parsed['attachments'] ? $this->json->serialize($parsed['attachments']) : null,
            'is_masked' => $masked ? 1 : 0,
            'order_id' => $context['order_id'] ?? null,
            'customer_id' => $context['customer_id'] ?? null,
            'raw_message' => $keepRaw ? $raw : null,
        ]);

        if ($this->isSendingOff($storeId)) {
            $email->setData('status', Email::STATUS_DISABLED);
            return $this->repository->save($email);
        }
        $rules = $this->config->getBlacklist();
        if ($rules && !empty($parsed['unreadable']) && !$parsed['to'] && !$parsed['cc'] && !$parsed['bcc']) {
            // recipients unknown and Never Send To is set: fail closed
            $email->setData('status', Email::STATUS_BLOCKED);
            $email->setData('last_error', (string)__('The recipients could not be read, and Never Send To is set: not sent.'));
            return $this->repository->save($email);
        }
        foreach (array_merge($parsed['to'], $parsed['cc'], $parsed['bcc']) as $address) {
            if ($rules && $this->blacklist->matches($address, $rules)) {
                $email->setData('status', Email::STATUS_BLOCKED);
                return $this->repository->save($email);
            }
        }
        $redirect = $this->config->getRedirectTo();
        if ($redirect !== '') {
            $email->setData('redirected_to', $redirect);
        }
        // Never queued: the failure alert, the test email, password/security mails and any email whose links carry a
        // one-time secret (the raw message would otherwise wait in the database with the secret in clear).
        if (!in_array($templateId, [self::ALERT_TEMPLATE, self::TEST_TEMPLATE], true) && $keepRaw && $this->config->isQueueEnabled()
            && $category !== Category::SECURITY && in_array($category, $this->config->getQueueCategories(), true)) {
            $email->setData('status', Email::STATUS_QUEUED);
            return $this->repository->save($email);
        }
        $this->sendNow($email, $raw);

        return $email;
    }

    /**
     * Addresses straight from Magento's message object, when the raw message could not be parsed.
     *
     * @param MailMessageInterface $message
     * @param string $method getTo|getCc|getBcc
     * @return string[]
     */
    private function addressesOf(MailMessageInterface $message, string $method): array
    {
        try {
            $list = method_exists($message, $method) ? (array)$message->{$method}() : [];
        } catch (\Throwable $e) {
            return [];
        }
        $out = [];
        foreach ($list as $address) {
            $email = is_object($address) && method_exists($address, 'getEmail') ? (string)$address->getEmail() : (string)$address;
            if ($email !== '') {
                $out[] = $email;
            }
        }

        return $out;
    }

    /**
     * Log Only, or Magento's "Disable Email Communications" for this store view.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isSendingOff(?int $storeId): bool
    {
        return $this->config->isLogOnly() || $this->config->isNativeDisabled($storeId);
    }

    /**
     * Sends at once and records the result; on failure raises the failed event and throws.
     *
     * @param Email $email
     * @param string $raw
     * @return void
     * @throws MailException
     */
    public function sendNow(Email $email, string $raw): void
    {
        $email->setData('attempts', (int)$email->getData('attempts') + 1);
        try {
            $this->sender->send($raw);
            $email->setData('status', Email::STATUS_SENT);
            $email->setData('sent_at', gmdate('Y-m-d H:i:s'));
            $email->setData('last_error', null);
            $email->setData('next_attempt_at', null);
            if ((int)$email->getData('is_masked') || $email->getData('category') === Category::SECURITY) {
                $email->setData('raw_message', null);
            }
            $this->repository->save($email);
        } catch (\Throwable $e) {
            $email->setData('status', Email::STATUS_FAILED);
            $email->setData('last_error', $e->getMessage());
            $email->setData('next_attempt_at', null);
            $this->repository->save($email);
            if ($email->getData('template_id') !== self::ALERT_TEMPLATE) {
                $this->eventManager->dispatch(self::EVENT_FAILED, ['email' => $email]);
            }
            throw new MailException(__('The email could not be sent: %1', $e->getMessage()), $e instanceof \Exception ? $e : null);
        } finally {
            $this->sender->close();
        }
    }
}
