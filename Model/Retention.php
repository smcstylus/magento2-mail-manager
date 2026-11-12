<?php
/**
 * SMCstylus_MailManager – How long the log keeps things.
 *
 * After Keep Email Content the raw message, the preview and the attachment list go (who, when and the status
 * stay); after Keep Log Rows the row goes. An email still queued after a day is marked failed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\App\ResourceConnection;

class Retention
{
    /** @var Config */
    private Config $config;
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param Config $config
     * @param ResourceConnection $resource
     */
    public function __construct(Config $config, ResourceConnection $resource)
    {
        $this->config = $config;
        $this->resource = $resource;
    }

    /**
     * @param \DateTimeImmutable $now
     * @return array{content:int, rows:int}
     */
    public function run(\DateTimeImmutable $now): array
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName(ResourceModel\Email::TABLE);
        $utc = $now->setTimezone(new \DateTimeZone('UTC'));
        // the queue gives up after about 20 minutes; a day means cron is not running
        $db->update(
            $table,
            ['status' => Email::STATUS_FAILED, 'next_attempt_at' => null,
                'last_error' => (string)__('Still queued after a day: is Magento cron running?')],
            ['status = ?' => Email::STATUS_QUEUED, 'created_at < ?' => $utc->modify('-1 day')->format('Y-m-d H:i:s')]
        );
        $content = $db->update(
            $table,
            ['raw_message' => null, 'body_html' => null, 'attachments' => null],
            [
                'created_at < ?' => $utc->modify('-' . $this->config->getContentDays() . ' days')->format('Y-m-d H:i:s'),
                'status <> ?' => Email::STATUS_QUEUED,
                '(raw_message IS NOT NULL OR body_html IS NOT NULL OR attachments IS NOT NULL)',
            ]
        );
        $rows = $db->delete($table, [
            'created_at < ?' => $utc->modify('-' . $this->config->getRowDays() . ' days')->format('Y-m-d H:i:s'),
            'status <> ?' => Email::STATUS_QUEUED,
        ]);

        return ['content' => (int)$content, 'rows' => (int)$rows];
    }
}
