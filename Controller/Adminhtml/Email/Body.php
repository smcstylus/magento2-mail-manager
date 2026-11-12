<?php
/**
 * SMCstylus_MailManager – Email content for the preview frame.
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

class Body extends Action implements HttpGetActionInterface
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::view_content';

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


    /** Scripts, forms, plugins and frames of the email never run; images and inline styles show. */
    public const CSP = "sandbox; default-src 'none'; img-src * data:; style-src 'unsafe-inline'";

    /**
     * @return \Magento\Framework\Controller\Result\Raw
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Raw $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $result->setHeader('Content-Type', 'text/html; charset=utf-8', true)
            ->setHeader('Content-Security-Policy', self::CSP, true)
            ->setHeader('X-Frame-Options', 'SAMEORIGIN', true)
            ->setHeader('X-Content-Type-Options', 'nosniff', true)
            ->setHeader('Cache-Control', 'no-store, private', true)
            ->setHeader('Referrer-Policy', 'no-referrer', true);
        try {
            $html = (string)$this->repository->getById((int)$this->getRequest()->getParam('id'))->getData('body_html');
        } catch (NoSuchEntityException $e) {
            $html = '';
        }

        return $result->setContents($html);
    }
}
