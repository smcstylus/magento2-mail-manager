<?php
/**
 * SMCstylus_MailManager – Cron: applies the log retention.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Cron;

use SMCstylus\MailManager\Model\Retention;

class Cleanup
{
    /** @var Retention */
    private Retention $retention;

    /**
     * @param Retention $retention
     */
    public function __construct(Retention $retention)
    {
        $this->retention = $retention;
    }

    /**
     * @return void
     */
    public function execute(): void
    {
        $this->retention->run(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }
}
