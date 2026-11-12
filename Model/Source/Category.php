<?php
/**
 * SMCstylus_MailManager – Email categories.
 *
 * The type of each logged email, decided by Model\Classifier from the template.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Category implements OptionSourceInterface
{
    public const ORDERS = 'orders';
    public const ACCOUNT = 'account';
    public const SECURITY = 'security';
    public const NEWSLETTER = 'newsletter';
    public const CONTACT = 'contact';
    public const SMC = 'smc';
    public const ADMIN_ALERT = 'admin_alert';
    public const OTHER = 'other';

    /** code => English label (translated in toOptionArray) */
    public const LABELS = [
        self::ORDERS => 'Orders',
        self::ACCOUNT => 'Customer Account',
        self::SECURITY => 'Password and Security',
        self::NEWSLETTER => 'Newsletter',
        self::CONTACT => 'Contact Form',
        self::SMC => 'SMCstylus Modules',
        self::ADMIN_ALERT => 'Admin Alerts',
        self::OTHER => 'Other',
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
