<?php
/**
 * SMCstylus_MailManager – Email log collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\ResourceModel\Email;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\MailManager\Model\Email;
use SMCstylus\MailManager\Model\ResourceModel\Email as EmailResource;
use SMCstylus\MailManager\Model\Utf8mb4;

class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'email_id';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(Email::class, EmailResource::class);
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
