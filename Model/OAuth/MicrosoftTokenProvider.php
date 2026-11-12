<?php
/**
 * SMCstylus_MailManager – Microsoft 365 access token for SMTP (OAuth2 client credentials).
 *
 * Asks the Microsoft identity platform for a token with the app registered in Microsoft Entra ID
 * (tenant, client ID, client secret) and keeps it in the Magento cache until two minutes before it expires.
 * HTTP goes through SMCstylus_MainCore's Http helper.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model\OAuth;

use Magento\Framework\App\CacheInterface;
use SMCstylus\MailManager\Model\Config;
use SMCstylus\MainCore\Helper\Http;

class MicrosoftTokenProvider
{
    private const SCOPE = 'https://outlook.office365.com/.default';
    private const CACHE_PREFIX = 'smc_mailmanager_oauth_';

    /** @var Config */
    private Config $config;
    /** @var Http */
    private Http $http;
    /** @var CacheInterface */
    private CacheInterface $cache;
    /** @var string */
    private string $authority;

    /**
     * @param Config $config
     * @param Http $http
     * @param CacheInterface $cache
     * @param string $authority
     */
    public function __construct(
        Config $config,
        Http $http,
        CacheInterface $cache,
        string $authority = 'https://login.microsoftonline.com'
    ) {
        $this->config = $config;
        $this->http = $http;
        $this->cache = $cache;
        $this->authority = rtrim($authority, '/');
    }

    /**
     * @return string
     * @throws \RuntimeException with Microsoft's error description
     */
    public function getToken(): string
    {
        $cached = (string)$this->cache->load($this->cacheKey());
        if ($cached !== '') {
            return $cached;
        }
        $tenant = $this->config->getOauthTenant();
        $clientId = $this->config->getOauthClientId();
        if ($tenant === '' || $clientId === '' || $this->config->getOauthClientSecret() === '') {
            throw new \RuntimeException((string)__('Microsoft 365 OAuth2 needs the tenant ID, the client ID and the client secret.'));
        }
        $response = $this->http->request(
            'POST',
            $this->authority . '/' . rawurlencode($tenant) . '/oauth2/v2.0/token',
            http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $this->config->getOauthClientSecret(),
                'scope' => self::SCOPE,
            ]),
            ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json'],
            15,
            0
        );
        $data = json_decode((string)$response['body'], true);
        $token = is_array($data) ? (string)($data['access_token'] ?? '') : '';
        if ($response['status'] !== 200 || $token === '') {
            $reason = is_array($data) ? (string)($data['error_description'] ?? $data['error'] ?? '') : '';
            throw new \RuntimeException((string)__(
                'Microsoft did not give a sign-in token (HTTP %1): %2',
                $response['status'],
                $reason !== '' ? $reason : substr((string)$response['body'], 0, 300)
            ));
        }
        $lifetime = max(60, (int)($data['expires_in'] ?? 3600) - 120);
        $this->cache->save($token, $this->cacheKey(), [], $lifetime);

        return $token;
    }

    /**
     * Forgets the cached token (after the server refused it).
     *
     * @return void
     */
    public function clear(): void
    {
        $this->cache->remove($this->cacheKey());
    }

    private function cacheKey(): string
    {
        return self::CACHE_PREFIX . sha1($this->config->getOauthTenant() . '|' . $this->config->getOauthClientId());
    }
}
