<?php
/**
 * SMCstylus_MailManager – Cron: sends the queued emails, then the waiting failure alert.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Cron;

use SMCstylus\MailManager\Model\Alert;
use SMCstylus\MailManager\Model\QueueProcessor;

class SendQueue
{
    /** @var QueueProcessor */
    private QueueProcessor $processor;
    /** @var Alert */
    private Alert $alert;

    /**
     * @param QueueProcessor $processor
     * @param Alert $alert
     */
    public function __construct(QueueProcessor $processor, Alert $alert)
    {
        $this->processor = $processor;
        $this->alert = $alert;
    }

    /**
     * @return void
     */
    public function execute(): void
    {
        // also while Mail Manager is switched off: emails queued before must not be stranded
        $this->processor->run();
        $this->alert->flush();
    }
}
