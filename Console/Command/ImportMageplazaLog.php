<?php
/**
 * SMCstylus_MailManager – Imports the Mageplaza SMTP log.
 *
 * One-time move of the old log (mageplaza_smtp_log) into Sent Emails: subject, sender, recipients, date,
 * status and the content with one-time links hidden. Rows already imported are skipped (source_ref), so it
 * can run again. Imported emails cannot be resent: the old log has no MIME message.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Console\Command;

use Magento\Framework\App\ResourceConnection;
use SMCstylus\MailManager\Model\Email;
use SMCstylus\MailManager\Model\EmailFactory;
use SMCstylus\MailManager\Model\EmailRepository;
use SMCstylus\MailManager\Model\Masker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ImportMageplazaLog extends Command
{
    private const SOURCE_TABLE = 'mageplaza_smtp_log';
    private const PREFIX = 'mageplaza:';

    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var EmailFactory */
    private EmailFactory $emailFactory;
    /** @var EmailRepository */
    private EmailRepository $repository;
    /** @var Masker */
    private Masker $masker;

    /**
     * @param ResourceConnection $resource
     * @param EmailFactory $emailFactory
     * @param EmailRepository $repository
     * @param Masker $masker
     */
    public function __construct(
        ResourceConnection $resource,
        EmailFactory $emailFactory,
        EmailRepository $repository,
        Masker $masker
    ) {
        $this->resource = $resource;
        $this->emailFactory = $emailFactory;
        $this->repository = $repository;
        $this->masker = $masker;
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure()
    {
        $this->setName('smcmailmanager:import-mageplaza-log')
            ->setDescription('Copies the Mageplaza SMTP email log into Mail Manager (once per row; links hidden).')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count what would be imported.');
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $db = $this->resource->getConnection();
        $source = $this->resource->getTableName(self::SOURCE_TABLE);
        if (!$db->isTableExists($source)) {
            $output->writeln('No Mageplaza SMTP log table: nothing to import.');
            return Command::SUCCESS;
        }
        $total = (int)$db->fetchOne("SELECT COUNT(*) FROM $source");
        $done = array_flip($db->fetchCol(
            'SELECT source_ref FROM ' . $this->resource->getTableName('smcstylus_mailmanager_email') . ' WHERE source_ref LIKE ?',
            [self::PREFIX . '%']
        ));
        $dry = (bool)$input->getOption('dry-run');
        $imported = $skipped = 0;
        $lastId = 0;
        do {
            $rows = $db->fetchAll(
                "SELECT id, subject, email_content, status, created_at, sender, recipient, cc, bcc FROM $source WHERE id > ? ORDER BY id LIMIT 500",
                [$lastId]
            );
            foreach ($rows as $row) {
                $lastId = (int)$row['id'];
                $ref = self::PREFIX . $lastId;
                if (isset($done[$ref])) {
                    $skipped++;
                    continue;
                }
                $imported++;
                if ($dry) {
                    continue;
                }
                // Mageplaza keeps the body escaped with htmlspecialchars()
                $content = htmlspecialchars_decode((string)$row['email_content'], ENT_QUOTES | ENT_HTML401);
                [$html, $masked] = $this->masker->mask($content);
                $email = $this->emailFactory->create()->setData([
                    'source_ref' => $ref,
                    'created_at' => $row['created_at'],
                    'sent_at' => (int)$row['status'] === 1 ? $row['created_at'] : null,
                    'status' => (int)$row['status'] === 1 ? Email::STATUS_SENT : Email::STATUS_FAILED,
                    'category' => 'other',
                    'subject' => (string)$row['subject'],
                    'sender' => (string)$row['sender'],
                    'recipients' => (string)$row['recipient'],
                    'cc' => $row['cc'] ?: null,
                    'bcc' => $row['bcc'] ?: null,
                    'body_html' => $html,
                    'is_masked' => $masked ? 1 : 0,
                    'raw_message' => null,
                ]);
                $this->repository->save($email);
            }
        } while ($rows);
        $output->writeln(sprintf(
            '%s: %d rows in the Mageplaza log, %d %s, %d already imported.',
            $dry ? 'Dry run' : 'Done',
            $total,
            $imported,
            $dry ? 'would be imported' : 'imported',
            $skipped
        ));

        return Command::SUCCESS;
    }
}
