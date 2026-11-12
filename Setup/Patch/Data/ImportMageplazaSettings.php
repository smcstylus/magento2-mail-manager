<?php
/**
 * SMCstylus_MailManager – Import of the Mageplaza SMTP settings.
 *
 * When Mageplaza_Smtp settings exist, copies the server, sign-in, Return-Path, blocked recipients (its
 * regular-expression lines are left out) and
 * the on/off switches, once, without overwriting anything already set here. The password is copied as
 * stored (encrypted with the same key of this installation).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class ImportMageplazaSettings implements DataPatchInterface
{
    /** source path => our path */
    private const MAP = [
        'smtp/general/enabled' => 'smc_mailmanager/general/enabled',
        'smtp/developer/developer_mode' => 'smc_mailmanager/general/log_only',
        'smtp/configuration_option/host' => 'smc_mailmanager/smtp/host',
        'smtp/configuration_option/port' => 'smc_mailmanager/smtp/port',
        'smtp/configuration_option/protocol' => 'smc_mailmanager/smtp/encryption',
        'smtp/configuration_option/authentication' => 'smc_mailmanager/smtp/auth',
        'smtp/configuration_option/username' => 'smc_mailmanager/smtp/username',
        'smtp/configuration_option/password' => 'smc_mailmanager/smtp/password',
        'smtp/configuration_option/return_path_email' => 'smc_mailmanager/smtp/return_path',
        'smtp/general/blacklist' => 'smc_mailmanager/filter/blacklist',
    ];

    /** @var ModuleDataSetupInterface */
    private ModuleDataSetupInterface $setup;

    /**
     * @param ModuleDataSetupInterface $setup
     */
    public function __construct(ModuleDataSetupInterface $setup)
    {
        $this->setup = $setup;
    }

    /**
     * @inheritdoc
     */
    public function apply()
    {
        $db = $this->setup->getConnection();
        $table = $this->setup->getTable('core_config_data');
        $rows = $db->fetchAll(
            // Mail Manager settings are global: only the default-scope rows are copied
            $db->select()->from($table, ['scope', 'scope_id', 'path', 'value'])->where('path IN (?)', array_keys(self::MAP))
                ->where('scope = ?', 'default')
        );
        foreach ($rows as $row) {
            $target = self::MAP[$row['path']];
            $exists = $db->fetchOne(
                $db->select()->from($table, ['config_id'])
                    ->where('scope = ?', $row['scope'])
                    ->where('scope_id = ?', (int)$row['scope_id'])
                    ->where('path = ?', $target)
            );
            if ($exists !== false) {
                continue;
            }
            $db->insert($table, [
                'scope' => $row['scope'],
                'scope_id' => (int)$row['scope_id'],
                'path' => $target,
                'value' => $this->convert($target, $row['value']),
            ]);
        }

        return $this;
    }

    /**
     * Mageplaza stores "no encryption" / "no sign-in" as an empty value and CRAM-MD5 as cram-md5.
     *
     * @param string $target
     * @param string|null $value
     * @return string|null
     */
    private function convert(string $target, ?string $value): ?string
    {
        if ($target === 'smc_mailmanager/filter/blacklist') {
            // Mageplaza's lines are regular expressions (/^...$/); they would mean something else here: dropped
            $lines = preg_split('/\R/', (string)$value) ?: [];
            return implode("\n", array_filter(array_map('trim', $lines), static fn($l) => $l !== '' && !preg_match('#^/.*/[a-z]*$#i', $l)));
        }
        if ($target === 'smc_mailmanager/smtp/encryption' || $target === 'smc_mailmanager/smtp/auth') {
            $value = (string)$value;
            // Mageplaza: '' / "smtp" = no encryption / no sign-in, "cram-md5" = CRAM-MD5
            return $value === '' || $value === 'smtp' ? 'none' : str_replace('cram-md5', 'crammd5', $value);
        }

        return $value;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases()
    {
        return [];
    }
}
