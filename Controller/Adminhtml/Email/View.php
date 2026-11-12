<?php
/**
 * SMCstylus_MailManager – One email: details and preview.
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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use SMCstylus\MailManager\Model\EmailRepository;

class View extends Action implements HttpGetActionInterface
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::view';

    /** @var EmailRepository */
    private EmailRepository $repository;

    /**
     * @param Context $context
     * @param EmailRepository $repository
     */
    public function __construct(Context $context, EmailRepository $repository)
    {
        parent::__construct($context);
        $this->repository = $repository;
    }


    /**
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        try {
            $email = $this->repository->getById((int)$this->getRequest()->getParam('id'));
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }
        /** @var \Magento\Backend\Model\View\Result\Page $page */
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('SMCstylus_MailManager::emails');
        $page->getConfig()->getTitle()->prepend(__('Email #%1', (int)$email->getId()));
        $page->getLayout()->getBlock('smcmailmanager_email_view')->setData('email', $email);

        return $page;
    }
}
