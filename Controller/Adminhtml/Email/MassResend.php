<?php
/**
 * SMCstylus_MailManager – Queue the selected emails again.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Controller\Adminhtml\Email;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\MailManager\Model\ResourceModel\Email\CollectionFactory;
use SMCstylus\MailManager\Model\Resender;

class MassResend extends AbstractMass
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::resend';

    /** @var Resender */
    private Resender $resender;
    /** @var int */
    private int $maxItems;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param Resender $resender
     * @param int $maxItems most emails one mass Resend may queue
     */
    public function __construct(Context $context, Filter $filter, CollectionFactory $collectionFactory, Resender $resender, int $maxItems = 500)
    {
        parent::__construct($context, $filter, $collectionFactory);
        $this->resender = $resender;
        $this->maxItems = $maxItems;
    }

    /**
     * @inheritdoc
     */
    protected function getMaxItems(): ?int
    {
        return $this->maxItems;
    }

    /**
     * @inheritdoc
     */
    protected function apply(array $emails): void
    {
        $queued = 0;
        $skipped = [];
        foreach ($emails as $email) {
            try {
                $this->resender->resend($email, false);
                $queued++;
            } catch (LocalizedException $e) {
                $skipped[] = '#' . (int)$email->getId() . ': ' . $e->getMessage();
            }
        }
        if ($queued) {
            $this->messageManager->addSuccessMessage(__('%1 email(s) queued again; they leave within a minute.', $queued));
        }
        foreach ($skipped as $line) {
            $this->messageManager->addWarningMessage($line);
        }
    }
}
