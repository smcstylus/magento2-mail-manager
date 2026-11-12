<?php
/**
 * SMCstylus_MailManager – SMTP sign-in options.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Auth implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'none', 'label' => __('None')],
            ['value' => 'login', 'label' => __('Login (username and password)')],
            ['value' => 'plain', 'label' => __('Plain (username and password)')],
            ['value' => 'crammd5', 'label' => __('CRAM-MD5 (username and password)')],
            ['value' => 'xoauth2_microsoft', 'label' => __('Microsoft 365 OAuth2 (app registration)')],
        ];
    }
}
