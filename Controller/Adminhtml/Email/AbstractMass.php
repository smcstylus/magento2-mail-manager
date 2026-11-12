<?php
/**
 * SMCstylus_MailManager – Base of the grid mass actions.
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
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\MailManager\Model\Email;
use SMCstylus\MailManager\Model\ResourceModel\Email\CollectionFactory;

abstract class AbstractMass extends Action implements HttpPostActionInterface
{
    /** @var Filter */
    private Filter $filter;
    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(Context $context, Filter $filter, CollectionFactory $collectionFactory)
    {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @param Email[] $emails
     * @return void
     */
    abstract protected function apply(array $emails): void;

    /**
     * Most rows one run may take (null: no limit); counted before any row is loaded.
     *
     * @return int|null
     */
    protected function getMaxItems(): ?int
    {
        return null;
    }

    /**
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());
        $max = $this->getMaxItems();
        if ($max !== null && $collection->getSize() > $max) {
            $this->messageManager->addErrorMessage(__('Select at most %1 emails for this action.', $max));
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }
        $this->apply(array_values($collection->getItems()));

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
