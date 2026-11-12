<?php
/**
 * SMCstylus_MailManager – Error column: first 90 characters, the rest on click.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Ui\Component\Listing\Column;

use Magento\Ui\Component\Listing\Columns\Column;

class ErrorText extends Column
{
    private const SHORT = 90;

    /**
     * @inheritdoc
     */
    public function prepareDataSource(array $dataSource)
    {
        $name = $this->getData('name');
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        foreach ($dataSource['data']['items'] as &$item) {
            $text = trim((string)($item[$name] ?? ''));
            if ($text === '') {
                $item[$name] = '';
                continue;
            }
            $safe = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if (mb_strlen($text) <= self::SHORT) {
                $item[$name] = $safe;
                continue;
            }
            $short = htmlspecialchars(mb_substr($text, 0, self::SHORT) . '…', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $item[$name] = '<details><summary>' . $short . '</summary>' . $safe . '</details>';
        }

        return $dataSource;
    }
}
