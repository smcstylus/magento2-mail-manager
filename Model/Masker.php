<?php
/**
 * SMCstylus_MailManager – Hides one-time secrets in links.
 *
 * Values of the query parameters token, key, code, hash, confirmation, tfat (2FA) and the same names as
 * path segments (/token/<x>/) become ***, only inside http(s) links. Shipment tracking links are kept.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

class Masker
{
    private const NAMES = 'token|key|code|hash|confirmation|tfat';

    /**
     * @param string $html
     * @return array{0:string,1:bool} masked text, whether anything was hidden
     */
    public function mask(string $html): array
    {
        $changed = false;
        $out = preg_replace_callback(
            '#https?://[^\s"\'<>]+#i',
            function (array $m) use (&$changed): string {
                // the shipment tracking link carries a long-lived view hash, not a one-time secret: kept, so
                // tracking emails can go through the queue and be resent
                if (stripos($m[0], '/shipping/tracking/popup') !== false) {
                    return $m[0];
                }
                $url = preg_replace(
                    ['#(?<=[?&;])(' . self::NAMES . ')=(?!\*\*\*)[^&\#\s"\'<>]+#i', '#/(' . self::NAMES . ')/(?!\*\*\*/)[^/?\#\s"\'<>]+#i'],
                    ['$1=***', '/$1/***'],
                    $m[0]
                );
                if ($url !== $m[0]) {
                    $changed = true;
                }

                return $url;
            },
            $html
        );

        return [(string)$out, $changed];
    }
}
