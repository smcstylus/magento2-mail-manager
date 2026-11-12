<?php
/**
 * SMCstylus_MailManager – Email log resource model.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use SMCstylus\MailManager\Model\Utf8mb4;

class Email extends AbstractDb
{
    public const TABLE = 'smcstylus_mailmanager_email';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(self::TABLE, 'email_id');
    }

    /** Text columns that may hold 4-byte characters (see Model\Utf8mb4) */
    public const TEXT_FIELDS = [
        'subject', 'sender', 'recipients', 'cc', 'bcc', 'redirected_to', 'template_label', 'body_html', 'attachments', 'last_error',
    ];

    /**
     * @inheritdoc
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $this->convert($object, [Utf8mb4::class, 'encode']);

        return parent::_beforeSave($object);
    }

    /**
     * @inheritdoc
     */
    protected function _afterSave(AbstractModel $object)
    {
        $this->convert($object, [Utf8mb4::class, 'decode']);

        return parent::_afterSave($object);
    }

    /**
     * @inheritdoc
     */
    protected function _afterLoad(AbstractModel $object)
    {
        $this->convert($object, [Utf8mb4::class, 'decode']);

        return parent::_afterLoad($object);
    }

    private function convert(AbstractModel $object, callable $fn): void
    {
        foreach (self::TEXT_FIELDS as $field) {
            $value = $object->getData($field);
            if (is_string($value) && $value !== '') {
                $object->setData($field, $fn($value));
            }
        }
    }
}
