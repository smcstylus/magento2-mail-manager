<?php
/**
 * SMCstylus_MailManager – Emails of one order or one customer, for their admin pages.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Registry;
use SMCstylus\MailManager\Model\Email;
use SMCstylus\MailManager\Model\EmailRepository;
use SMCstylus\MailManager\Model\Source\Status;

abstract class AbstractEmailsTab extends Template
{
    public const LIMIT = 50;

    /** @var string */
    protected $_template = 'SMCstylus_MailManager::tab/emails.phtml';

    /** @var EmailRepository */
    protected EmailRepository $repository;
    /** @var Registry */
    protected Registry $registry;
    /** @var AuthorizationInterface */
    protected AuthorizationInterface $authorization;
    /** @var Email[]|null */
    private ?array $emails = null;

    /**
     * @param Context $context
     * @param EmailRepository $repository
     * @param Registry $registry
     * @param AuthorizationInterface $authorization
     * @param array $data
     */
    public function __construct(
        Context $context,
        EmailRepository $repository,
        Registry $registry,
        AuthorizationInterface $authorization,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->repository = $repository;
        $this->registry = $registry;
        $this->authorization = $authorization;
    }

    /**
     * @return Email[]
     */
    abstract protected function loadEmails(): array;

    /**
     * @return Email[]
     */
    public function getEmails(): array
    {
        if ($this->emails === null) {
            $this->emails = $this->loadEmails();
        }

        return $this->emails;
    }

    public function getStatusLabel(Email $email): string
    {
        $status = (string)$email->getData('status');

        return (string)__(Status::LABELS[$status] ?? $status);
    }

    public function getViewUrl(Email $email): ?string
    {
        return $this->authorization->isAllowed('SMCstylus_MailManager::view')
            ? $this->getUrl('smcmailmanager/email/view', ['id' => (int)$email->getId()]) : null;
    }

    public function getResendUrl(Email $email): ?string
    {
        $resendable = in_array((string)$email->getData('status'), [Email::STATUS_SENT, Email::STATUS_FAILED, Email::STATUS_BLOCKED, Email::STATUS_DISABLED], true);

        return $resendable && $email->canResend() && $this->authorization->isAllowed('SMCstylus_MailManager::resend')
            ? $this->getUrl('smcmailmanager/email/resend', ['id' => (int)$email->getId()]) : null;
    }

    public function getAllUrl(): ?string
    {
        return $this->authorization->isAllowed('SMCstylus_MailManager::emails') ? $this->getUrl('smcmailmanager/email/index') : null;
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    public function getTabLabel()
    {
        return __('Emails');
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    public function getTabTitle()
    {
        return __('Emails');
    }

    /**
     * @return bool
     */
    public function isHidden()
    {
        return false;
    }
}
