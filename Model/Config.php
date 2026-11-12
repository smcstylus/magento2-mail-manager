<?php
/**
 * SMCstylus_MailManager – Settings reader.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const SECTION = 'smc_mailmanager';

    /** Categories that always leave at once, whatever the queue settings say */
    public const NEVER_QUEUED = ['security'];

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(): bool
    {
        return $this->flag('general/enabled');
    }

    /**
     * Enabled and a host is set: only then does Mail Manager take over sending.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->isEnabled() && $this->getHost() !== '';
    }

    public function isLogOnly(): bool
    {
        return $this->flag('general/log_only');
    }

    public function getRedirectTo(): string
    {
        return $this->string('general/redirect_to');
    }

    public function getHost(): string
    {
        return $this->string('smtp/host');
    }

    public function getPort(): int
    {
        return (int)$this->string('smtp/port');
    }

    public function getEncryption(): string
    {
        return $this->string('smtp/encryption');
    }

    public function getAuth(): string
    {
        return $this->string('smtp/auth');
    }

    public function getUsername(): string
    {
        return $this->string('smtp/username');
    }

    public function getPassword(): string
    {
        return $this->secret('smtp/password');
    }

    public function getOauthTenant(): string
    {
        return $this->string('smtp/oauth_tenant');
    }

    public function getOauthClientId(): string
    {
        return $this->string('smtp/oauth_client_id');
    }

    public function getOauthClientSecret(): string
    {
        return $this->secret('smtp/oauth_client_secret');
    }

    public function getReturnPath(): string
    {
        return $this->string('smtp/return_path');
    }

    public function isQueueEnabled(): bool
    {
        return $this->flag('queue/enabled');
    }

    /**
     * Category codes sent through the queue; security mails are never among them.
     *
     * @return string[]
     */
    public function getQueueCategories(): array
    {
        $codes = array_filter(array_map('trim', explode(',', $this->string('queue/categories'))));

        return array_values(array_diff($codes, self::NEVER_QUEUED));
    }

    public function getContentDays(): int
    {
        return max(1, (int)$this->string('log/content_days'));
    }

    public function getRowDays(): int
    {
        return max(1, (int)$this->string('log/row_days'));
    }

    /**
     * @return string[] non-empty trimmed lines
     */
    public function getBlacklist(): array
    {
        $lines = preg_split('/\R/', $this->string('filter/blacklist')) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn($l) => $l !== ''));
    }

    public function getAlertEmail(): string
    {
        return $this->string('alert/email');
    }

    public function getTestRecipient(): string
    {
        return $this->string('test/recipient');
    }

    /**
     * Magento's own "Disable Email Communications" (Advanced > System > Mail Sending Settings).
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isNativeDisabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag('system/smtp/disable', ScopeInterface::SCOPE_STORE, $storeId);
    }

    private function flag(string $path): bool
    {
        return $this->scopeConfig->isSetFlag(self::SECTION . '/' . $path);
    }

    private function string(string $path): string
    {
        return trim((string)$this->scopeConfig->getValue(self::SECTION . '/' . $path));
    }

    /**
     * The field is declared with the Encrypted backend model in etc/config.xml, so Magento's config
     * reader already returns the decrypted value.
     */
    private function secret(string $path): string
    {
        return (string)$this->scopeConfig->getValue(self::SECTION . '/' . $path);
    }
}
