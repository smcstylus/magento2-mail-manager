<?php
/**
 * SMCstylus_MailManager – Send one queued email at once.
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
use Magento\Framework\Lock\LockManagerInterface;
use SMCstylus\MailManager\Model\QueueProcessor;
use SMCstylus\MailManager\Model\Dispatcher;
use SMCstylus\MailManager\Model\Email;
use SMCstylus\MailManager\Model\EmailRepository;

class SendNow extends Action implements HttpPostActionInterface
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::send_now';


    /** @var EmailRepository */
    private EmailRepository $repository;
    /** @var Dispatcher */
    private Dispatcher $dispatcher;
    /** @var LockManagerInterface */
    private LockManagerInterface $lockManager;

    /**
     * @param Context $context
     * @param EmailRepository $repository
     * @param Dispatcher $dispatcher
     * @param LockManagerInterface $lockManager
     */
    public function __construct(Context $context, EmailRepository $repository, Dispatcher $dispatcher, LockManagerInterface $lockManager)
    {
        parent::__construct($context);
        $this->repository = $repository;
        $this->dispatcher = $dispatcher;
        $this->lockManager = $lockManager;
    }

    /**
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create()->setPath('*/*/');
        // the queue lock: the cron cannot send the same email at the same moment
        if (!$this->lockManager->lock(QueueProcessor::LOCK, 5)) {
            $this->messageManager->addErrorMessage(__('The queue is being sent right now; try again in a minute.'));
            return $redirect;
        }
        try {
            $email = $this->repository->getById((int)$this->getRequest()->getParam('id'));
            if ($email->getData('status') !== Email::STATUS_QUEUED) {
                throw new LocalizedException(__('Only queued emails can be sent now.'));
            }
            $storeId = $email->getData('store_id') !== null ? (int)$email->getData('store_id') : null;
            if ($this->dispatcher->isSendingOff($storeId)) {
                $email->setData('status', Email::STATUS_DISABLED)->setData('next_attempt_at', null);
                $this->repository->save($email);
                throw new LocalizedException(__('Sending is switched off (Log Only or Disable Email Communications): the email was not sent.'));
            }
            $this->dispatcher->sendNow($email, (string)$email->getData('raw_message'));
            $this->messageManager->addSuccessMessage(__('The email was sent.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } finally {
            $this->lockManager->unlock(QueueProcessor::LOCK);
        }

        return $redirect;
    }
}
