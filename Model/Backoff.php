<?php
/**
 * SMCstylus_MailManager – Delays between queue attempts.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

class Backoff
{
    /** attempts already made => minutes until the next one */
    private const DELAYS = [1 => 1, 2 => 5, 3 => 15];

    /**
     * @param int $attempts attempts made so far
     * @param \DateTimeImmutable $now
     * @return \DateTimeImmutable|null null = give up
     */
    public function next(int $attempts, \DateTimeImmutable $now): ?\DateTimeImmutable
    {
        return isset(self::DELAYS[$attempts]) ? $now->modify('+' . self::DELAYS[$attempts] . ' minutes') : null;
    }
}
