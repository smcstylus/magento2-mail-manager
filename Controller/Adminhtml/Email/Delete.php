<?php
/**
 * SMCstylus_MailManager – Delete one email from the log.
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

class Delete extends Action implements HttpPostActionInterface
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::delete';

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
            $this->repository->delete($this->repository->getById((int)$this->getRequest()->getParam('id')));
            $this->messageManager->addSuccessMessage(__('The email was deleted from the log.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
