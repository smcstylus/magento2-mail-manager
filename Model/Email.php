<?php
/**
 * SMCstylus_MailManager – One logged email.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\Model\AbstractModel;

class Email extends AbstractModel
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_BLOCKED = 'blocked';
    public const STATUS_DISABLED = 'disabled';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\Email::class);
    }

    /**
     * Raw MIME is kept and no link was masked, so the email can go out again.
     *
     * @return bool
     */
    public function canResend(): bool
    {
        return (string)$this->getData('raw_message') !== '' && !(int)$this->getData('is_masked');
    }
}
