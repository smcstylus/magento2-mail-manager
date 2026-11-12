<?php
/**
 * SMCstylus_MailManager – Row actions, each shown only when the admin is allowed and it applies.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Ui\Component\Listing\Column;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use SMCstylus\MailManager\Model\Email;
use Magento\Ui\Component\Listing\Columns\Column;

class Actions extends Column
{
    private const RESENDABLE = [Email::STATUS_SENT, Email::STATUS_FAILED, Email::STATUS_BLOCKED, Email::STATUS_DISABLED];

    /** @var UrlInterface */
    private UrlInterface $urlBuilder;
    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param AuthorizationInterface $authorization
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        AuthorizationInterface $authorization,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->urlBuilder = $urlBuilder;
        $this->authorization = $authorization;
    }

    /**
     * @inheritdoc
     */
    public function prepareDataSource(array $dataSource)
    {
        $name = $this->getData('name');
        $can = [
            'view' => $this->authorization->isAllowed('SMCstylus_MailManager::view'),
            'resend' => $this->authorization->isAllowed('SMCstylus_MailManager::resend'),
            'send_now' => $this->authorization->isAllowed('SMCstylus_MailManager::send_now'),
            'delete' => $this->authorization->isAllowed('SMCstylus_MailManager::delete'),
        ];
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        foreach ($dataSource['data']['items'] as &$item) {
            $id = (int)$item['email_id'];
            $status = (string)$item['status'];
            $actions = [];
            if ($can['view']) {
                $actions['view'] = ['href' => $this->urlBuilder->getUrl('smcmailmanager/email/view', ['id' => $id]), 'label' => __('View')];
            }
            if ($can['resend'] && in_array($status, self::RESENDABLE, true) && !(int)($item['is_masked'] ?? 0)) {
                $actions['resend'] = [
                    'href' => $this->urlBuilder->getUrl('smcmailmanager/email/resend', ['id' => $id]),
                    'label' => __('Resend'),
                    'post' => true,
                    'confirm' => ['title' => __('Resend'), 'message' => __('Send this email again now?')],
                ];
            }
            if ($can['send_now'] && $status === Email::STATUS_QUEUED) {
                $actions['send_now'] = [
                    'href' => $this->urlBuilder->getUrl('smcmailmanager/email/sendNow', ['id' => $id]),
                    'label' => __('Send Now'),
                    'post' => true,
                ];
            }
            if ($can['delete']) {
                $actions['delete'] = [
                    'href' => $this->urlBuilder->getUrl('smcmailmanager/email/delete', ['id' => $id]),
                    'label' => __('Delete'),
                    'post' => true,
                    'confirm' => ['title' => __('Delete'), 'message' => __('Delete this email from the log?')],
                ];
            }
            $item[$name] = $actions;
        }

        return $dataSource;
    }
}
