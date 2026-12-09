<?php
/**
 * SMCstylus_MailManager – Categories that may go through the queue.
 *
 * Every category except Password and Security, which always leaves at once.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\Source;

class QueueCategory extends Category
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return array_values(array_filter(
            parent::toOptionArray(),
            static fn(array $o) => $o['value'] !== self::SECURITY
        ));
    }
}
