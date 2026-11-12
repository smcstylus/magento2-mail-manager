<?php
/**
 * SMCstylus_MailManager – Characters outside the Basic Multilingual Plane in a utf8 (3-byte) connection.
 *
 * Magento opens its database connection with SET NAMES utf8 (3 bytes), so emoji and other 4-byte
 * characters would be stored as "?". They are kept as numeric HTML entities in the log and turned back
 * when read. The raw MIME message is ASCII and never needs this.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

class Utf8mb4
{
    public static function encode(string $value): string
    {
        return (string)preg_replace_callback(
            '/[\x{10000}-\x{10FFFF}]/u',
            static fn(array $m) => '&#x' . strtoupper(dechex(mb_ord($m[0], 'UTF-8'))) . ';',
            $value
        );
    }

    public static function decode(string $value): string
    {
        return (string)preg_replace_callback(
            '/&#x([0-9a-f]{5,6});/i',
            static function (array $m): string {
                $cp = hexdec($m[1]);
                return $cp >= 0x10000 && $cp <= 0x10FFFF ? (string)mb_chr((int)$cp, 'UTF-8') : $m[0];
            },
            $value
        );
    }
}
