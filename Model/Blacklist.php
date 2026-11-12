<?php
/**
 * SMCstylus_MailManager – Blocked recipients rules.
 *
 * A rule is a full address, @domain (exact domain) or a pattern with * (any characters). Case-insensitive.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

class Blacklist
{
    /**
     * @param string $email
     * @param string[] $rules
     * @return bool
     */
    public function matches(string $email, array $rules): bool
    {
        $email = strtolower(trim($email));
        $domain = (string)substr((string)strrchr($email, '@'), 1);
        foreach ($rules as $rule) {
            $rule = strtolower(trim((string)$rule));
            if ($rule === '') {
                continue;
            }
            if (str_contains($rule, '*')) {
                $regex = '/^' . str_replace('\\*', '.*', preg_quote($rule, '/')) . '$/';
                if (preg_match($regex, $email)) {
                    return true;
                }
            } elseif ($rule[0] === '@') {
                if ($domain === substr($rule, 1)) {
                    return true;
                }
            } elseif (str_contains($rule, '@') && $rule === $email) {
                return true;
            }
        }

        return false;
    }
}
