<?php
/**
 * SMCstylus_MailManager – SMTP encryption options.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Encryption implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'none', 'label' => __('None')],
            ['value' => 'ssl', 'label' => __('SSL (port 465)')],
            ['value' => 'tls', 'label' => __('TLS / STARTTLS (port 587)')],
        ];
    }
}
