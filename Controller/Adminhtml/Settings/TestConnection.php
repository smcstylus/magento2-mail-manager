<?php
/**
 * SMCstylus_MailManager – Test connection button: sign in to the SMTP server with the saved settings.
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
use SMCstylus\MailManager\Model\SmtpSender;

class TestConnection extends Action implements HttpPostActionInterface
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::test_connection';

    /** @var JsonFactory */
    private JsonFactory $jsonFactory;
    /** @var SmtpSender */
    private SmtpSender $sender;

    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param SmtpSender $sender
     */
    public function __construct(Context $context, JsonFactory $jsonFactory, SmtpSender $sender)
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->sender = $sender;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        try {
            $answer = ['success' => true, 'message' => $this->sender->testConnection()];
        } catch (\RuntimeException $e) {
            $answer = ['success' => false, 'message' => (string)__('Connection failed: %1', $e->getMessage())];
        }

        return $this->jsonFactory->create()->setData($answer);
    }
}
