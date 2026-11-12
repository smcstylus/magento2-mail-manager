<?php
/**
 * SMCstylus_MailManager – "Enabled" setting: Yes needs an SMTP host.
 *
 * Without a host every email would fail; the module also stands aside at runtime (Config::isActive()), this
 * stops the setting from being saved that way in the first place.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class Enabled extends Value
{
    /**
     * @inheritdoc
     */
    public function beforeSave()
    {
        if ((string)$this->getValue() === '1') {
            $groups = (array)$this->getData('groups');
            $host = $groups['smtp']['fields']['host']['value']
                ?? $this->_config->getValue('smc_mailmanager/smtp/host');
            if (trim((string)$host) === '') {
                throw new LocalizedException(__('Set the SMTP host before enabling Mail Manager.'));
            }
        }

        return parent::beforeSave();
    }
}
