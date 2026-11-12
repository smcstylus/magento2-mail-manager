<?php
/**
 * SMCstylus_MailManager – Send test email button.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Controller\Adminhtml\Settings;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\Area;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\Store;
use SMCstylus\MailManager\Model\Config;
use SMCstylus\MailManager\Model\Dispatcher;
use SMCstylus\MailManager\Model\Email;

class TestEmail extends Action implements HttpPostActionInterface
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::test_email';

    /** @var JsonFactory */
    private JsonFactory $jsonFactory;
    /** @var Config */
    private Config $config;
    /** @var TransportBuilder */
    private TransportBuilder $transportBuilder;
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param Config $config
     * @param TransportBuilder $transportBuilder
     * @param ResourceConnection $resource
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        Config $config,
        TransportBuilder $transportBuilder,
        ResourceConnection $resource
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->config = $config;
        $this->transportBuilder = $transportBuilder;
        $this->resource = $resource;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $json = $this->jsonFactory->create();
        $to = $this->config->getTestRecipient();
        if (!$this->config->isActive()) {
            return $json->setData(['success' => false, 'message' => (string)__('Mail Manager is disabled: set Enabled to Yes and save first.')]);
        }
        if ($to === '') {
            return $json->setData(['success' => false, 'message' => (string)__('Set Test Email Recipient and save first.')]);
        }
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('smcstylus_mailmanager_email');
        $before = (int)$db->fetchOne("SELECT COALESCE(MAX(email_id), 0) FROM $table");
        $answer = ['success' => true, 'message' => (string)__('Test email sent to %1.', $to)];
        try {
            $this->transportBuilder->setTemplateIdentifier(Dispatcher::TEST_TEMPLATE)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => Store::DEFAULT_STORE_ID])
                ->setTemplateVars(['sent_at' => gmdate('Y-m-d H:i:s') . ' UTC'])
                ->setFromByScope('general', Store::DEFAULT_STORE_ID)
                ->addTo($to)
                ->getTransport()
                ->sendMessage();
        } catch (\Throwable $e) {
            $answer = ['success' => false, 'message' => $e->getMessage()];
        }
        $row = $db->fetchRow(
            "SELECT email_id, status, last_error FROM $table WHERE email_id > ? AND template_id = ? ORDER BY email_id DESC LIMIT 1",
            [$before, Dispatcher::TEST_TEMPLATE]
        );
        if ($row) {
            $answer['view_url'] = $this->getUrl('smcmailmanager/email/view', ['id' => (int)$row['email_id']]);
            // say what really happened to it
            $notSent = [
                Email::STATUS_DISABLED => __('The test email was logged but not sent: Log Only or Disable Email Communications is on.'),
                Email::STATUS_BLOCKED => __('The test email was not sent: %1 is in Never Send To.', $to),
                Email::STATUS_FAILED => __('The test email was not sent: %1', (string)$row['last_error']),
            ];
            if (isset($notSent[$row['status']])) {
                $answer['success'] = false;
                $answer['message'] = (string)$notSent[$row['status']];
            }
        }

        return $json->setData($answer);
    }
}
