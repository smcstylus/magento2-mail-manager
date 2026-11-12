<?php
/**
 * SMCstylus_MailManager – Email details page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Block\Adminhtml\Email;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MailManager\Model\Config;
use SMCstylus\MailManager\Model\Email;
use SMCstylus\MailManager\Model\Source\Category;
use SMCstylus\MailManager\Model\Source\Status;
use SMCstylus\MailManager\Model\TemplateLink;

class View extends Template
{
    /** @var TemplateLink */
    private TemplateLink $templateLink;
    /** @var Config */
    private Config $config;
    /** @var Json */
    private Json $json;
    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * @param Context $context
     * @param TemplateLink $templateLink
     * @param Config $config
     * @param Json $json
     * @param StoreManagerInterface $storeManager
     * @param array $data
     */
    public function __construct(
        Context $context,
        TemplateLink $templateLink,
        Config $config,
        Json $json,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->templateLink = $templateLink;
        $this->config = $config;
        $this->json = $json;
        $this->storeManager = $storeManager;
    }

    public function getEmail(): ?Email
    {
        $email = $this->getData('email');

        return $email instanceof Email ? $email : null;
    }

    public function getStatusLabel(): string
    {
        return (string)__(Status::LABELS[(string)$this->getEmail()->getData('status')] ?? (string)$this->getEmail()->getData('status'));
    }

    public function getCategoryLabel(): string
    {
        return (string)__(Category::LABELS[(string)$this->getEmail()->getData('category')] ?? (string)$this->getEmail()->getData('category'));
    }

    /**
     * @return array{label:string, url:string, file:?string}|null
     */
    public function getEmailTemplateLink(): ?array
    {
        return $this->templateLink->resolve((string)$this->getEmail()->getData('template_id') ?: null);
    }

    public function getStoreName(): string
    {
        $id = $this->getEmail()->getData('store_id');
        if ($id === null) {
            return '';
        }
        try {
            return (string)$this->storeManager->getStore((int)$id)->getName();
        } catch (\Throwable $e) {
            return '#' . (int)$id;
        }
    }

    /**
     * @return array<int, array{name:string, size:int, type:string}>
     */
    public function getAttachments(): array
    {
        $raw = (string)$this->getEmail()->getData('attachments');

        return $raw === '' ? [] : (array)$this->json->unserialize($raw);
    }

    public function canViewContent(): bool
    {
        return $this->_authorization->isAllowed('SMCstylus_MailManager::view_content');
    }

    public function hasContent(): bool
    {
        return (string)$this->getEmail()->getData('body_html') !== '';
    }

    public function getContentDays(): int
    {
        return $this->config->getContentDays();
    }

    public function getBodyUrl(): string
    {
        return $this->getUrl('smcmailmanager/email/body', ['id' => (int)$this->getEmail()->getId()]);
    }

    /**
     * Buttons under the same rules as the grid's row actions.
     *
     * @return array<int, array{label:string, url:string, confirm:?string}>
     */
    public function getButtons(): array
    {
        $email = $this->getEmail();
        $id = (int)$email->getId();
        $status = (string)$email->getData('status');
        $buttons = [];
        if ($status !== Email::STATUS_QUEUED && $email->canResend() && $this->_authorization->isAllowed('SMCstylus_MailManager::resend')) {
            $buttons[] = ['label' => (string)__('Resend'), 'url' => $this->getUrl('smcmailmanager/email/resend', ['id' => $id]), 'confirm' => (string)__('Send this email again now?')];
        }
        if ($status === Email::STATUS_QUEUED && $this->_authorization->isAllowed('SMCstylus_MailManager::send_now')) {
            $buttons[] = ['label' => (string)__('Send Now'), 'url' => $this->getUrl('smcmailmanager/email/sendNow', ['id' => $id]), 'confirm' => null];
        }
        if ($this->_authorization->isAllowed('SMCstylus_MailManager::delete')) {
            $buttons[] = ['label' => (string)__('Delete'), 'url' => $this->getUrl('smcmailmanager/email/delete', ['id' => $id]), 'confirm' => (string)__('Delete this email from the log?')];
        }

        return $buttons;
    }

    public function getBackUrl(): string
    {
        return $this->getUrl('smcmailmanager/email/index');
    }

    public function getResentFromUrl(): ?string
    {
        $from = (int)$this->getEmail()->getData('resent_from');

        return $from ? $this->getUrl('smcmailmanager/email/view', ['id' => $from]) : null;
    }
}
