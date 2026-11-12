<?php
/**
 * SMCstylus_MailManager – Sends a logged email again.
 *
 * Always as a new log row linked to the original (resent_from), so the history stays. At once from a row
 * button, through the queue from the mass action. Refused when the content is gone or its links were
 * masked, when sending is switched off, or when a recipient is now blocked.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\Exception\LocalizedException;

class Resender
{
    private const COPIED = [
        'category', 'template_id', 'template_label', 'store_id', 'subject', 'sender', 'recipients', 'cc', 'bcc',
        'body_html', 'attachments', 'order_id', 'customer_id', 'raw_message',
    ];

    /** @var Config */
    private Config $config;
    /** @var EmailFactory */
    private EmailFactory $emailFactory;
    /** @var EmailRepository */
    private EmailRepository $repository;
    /** @var Dispatcher */
    private Dispatcher $dispatcher;
    /** @var Blacklist */
    private Blacklist $blacklist;

    /**
     * @param Config $config
     * @param EmailFactory $emailFactory
     * @param EmailRepository $repository
     * @param Dispatcher $dispatcher
     * @param Blacklist $blacklist
     */
    public function __construct(
        Config $config,
        EmailFactory $emailFactory,
        EmailRepository $repository,
        Dispatcher $dispatcher,
        Blacklist $blacklist
    ) {
        $this->config = $config;
        $this->emailFactory = $emailFactory;
        $this->repository = $repository;
        $this->dispatcher = $dispatcher;
        $this->blacklist = $blacklist;
    }

    /**
     * @param Email $original
     * @param bool $now true: send at once (row button); false: queue it (mass action)
     * @return Email the new row
     * @throws LocalizedException when it may not be resent; MailException when sending at once fails
     */
    public function resend(Email $original, bool $now): Email
    {
        if ($original->getData('status') === Email::STATUS_QUEUED) {
            throw new LocalizedException(__('This email is already waiting in the queue; use Send Now.'));
        }
        if (!$original->canResend()) {
            throw new LocalizedException(__('This email cannot be resent: its links were hidden or its content was removed.'));
        }
        $storeId = $original->getData('store_id') !== null ? (int)$original->getData('store_id') : null;
        if (!$this->config->isActive() || $this->config->isLogOnly() || $this->config->isNativeDisabled($storeId)) {
            throw new LocalizedException(__('Sending is switched off (Mail Manager disabled, Log Only, or Disable Email Communications).'));
        }
        $rules = $this->config->getBlacklist();
        $addresses = array_filter(array_map('trim', explode(',', implode(',', [
            (string)$original->getData('recipients'), (string)$original->getData('cc'), (string)$original->getData('bcc'),
        ]))));
        foreach ($addresses as $address) {
            if ($rules && $this->blacklist->matches($address, $rules)) {
                throw new LocalizedException(__('%1 is in Never Send To.', $address));
            }
        }
        $copy = $this->emailFactory->create();
        foreach (self::COPIED as $field) {
            $copy->setData($field, $original->getData($field));
        }
        $copy->setData('resent_from', (int)$original->getId());
        $copy->setData('is_masked', 0);
        $redirect = $this->config->getRedirectTo();
        $copy->setData('redirected_to', $redirect !== '' ? $redirect : null);
        if (!$now) {
            $copy->setData('status', Email::STATUS_QUEUED);
            return $this->repository->save($copy);
        }
        $this->dispatcher->sendNow($copy, (string)$original->getData('raw_message'));

        return $copy;
    }
}
