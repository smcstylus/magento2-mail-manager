<?php
/**
 * SMCstylus_MailManager – Reports an email that ended as failed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use SMCstylus\MailManager\Model\Alert;
use SMCstylus\MailManager\Model\Email;

class EmailFailed implements ObserverInterface
{
    /** @var Alert */
    private Alert $alert;

    /**
     * @param Alert $alert
     */
    public function __construct(Alert $alert)
    {
        $this->alert = $alert;
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $email = $observer->getEvent()->getData('email');
        if ($email instanceof Email) {
            $this->alert->failed($email);
        }
    }
}
