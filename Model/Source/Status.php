<?php
/**
 * SMCstylus_MailManager – Email statuses.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use SMCstylus\MailManager\Model\Email;

class Status implements OptionSourceInterface
{
    /** status => English label */
    public const LABELS = [
        Email::STATUS_QUEUED => 'Queued',
        Email::STATUS_SENT => 'Sent',
        Email::STATUS_FAILED => 'Failed',
        Email::STATUS_BLOCKED => 'Blocked',
        Email::STATUS_DISABLED => 'Not sent',
    ];

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (self::LABELS as $value => $label) {
            $options[] = ['value' => $value, 'label' => __($label)];
        }

        return $options;
    }
}
