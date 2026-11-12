<?php
/**
 * SMCstylus_MailManager – Resend one email at once.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Controller\Adminhtml\Email;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\MailManager\Model\EmailRepository;
use SMCstylus\MailManager\Model\Resender;

class Resend extends Action implements HttpPostActionInterface
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::resend';


    /** @var EmailRepository */
    private EmailRepository $repository;
    /** @var Resender */
    private Resender $resender;

    /**
     * @param Context $context
     * @param EmailRepository $repository
     * @param Resender $resender
     */
    public function __construct(Context $context, EmailRepository $repository, Resender $resender)
    {
        parent::__construct($context);
        $this->repository = $repository;
        $this->resender = $resender;
    }

    /**
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create()->setPath('*/*/');
        try {
            $copy = $this->resender->resend($this->repository->getById((int)$this->getRequest()->getParam('id')), true);
            $this->messageManager->addSuccessMessage(__('The email was sent again (log row #%1).', (int)$copy->getId()));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $redirect;
    }
}
