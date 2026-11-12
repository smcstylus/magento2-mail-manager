<?php
/**
 * SMCstylus_MailManager – Sent emails grid collection.
 *
 * Leaves out the raw message and the preview HTML, and decodes 4-byte characters like the model does.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\ResourceModel\Email\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use SMCstylus\MailManager\Model\ResourceModel\Email as EmailResource;
use SMCstylus\MailManager\Model\Utf8mb4;

class Collection extends SearchResult
{
    /** Columns the grid shows or filters on */
    private const COLUMNS = [
        'email_id', 'created_at', 'sent_at', 'status', 'category', 'template_id', 'template_label', 'store_id',
        'subject', 'sender', 'recipients', 'cc', 'bcc', 'redirected_to', 'is_masked', 'attempts', 'last_error',
        'resent_from', 'order_id', 'customer_id',
    ];

    /**
     * @inheritdoc
     */
    protected function _initSelect()
    {
        $this->getSelect()->from(['main_table' => $this->getMainTable()], self::COLUMNS);

        return $this;
    }

    /**
     * @inheritdoc
     */
    protected function _afterLoad()
    {
        foreach ($this->_items as $item) {
            foreach (EmailResource::TEXT_FIELDS as $field) {
                $value = $item->getData($field);
                if (is_string($value) && $value !== '') {
                    $item->setData($field, Utf8mb4::decode($value));
                }
            }
        }

        return parent::_afterLoad();
    }
}
