<?php
/**
 * SMCstylus_MailManager – Where an email template is edited.
 *
 * A template saved in the admin (a number) links to its edit page; a template from a module links to the
 * configuration section where it is chosen, found through the config path (sales_email/order/template is
 * the template sales_email_order_template). Links appear only when the admin may open them.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Backend\Model\UrlInterface;
use Magento\Email\Model\Template\Config as TemplateConfig;
use Magento\Framework\App\Cache\Type\Config as ConfigCache;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Config\Model\Config\Structure;

class TemplateLink
{
    private const CACHE_KEY = 'smc_mailmanager_template_sections';

    /** @var TemplateInfo */
    private TemplateInfo $templateInfo;
    /** @var TemplateConfig */
    private TemplateConfig $templateConfig;
    /** @var Structure */
    private Structure $structure;
    /** @var CacheInterface */
    private CacheInterface $cache;
    /** @var UrlInterface */
    private UrlInterface $url;
    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;
    /** @var array<string, string>|null template id => config section */
    private ?array $sections = null;

    /**
     * @param TemplateInfo $templateInfo
     * @param TemplateConfig $templateConfig
     * @param Structure $structure
     * @param CacheInterface $cache
     * @param UrlInterface $url
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        TemplateInfo $templateInfo,
        TemplateConfig $templateConfig,
        Structure $structure,
        CacheInterface $cache,
        UrlInterface $url,
        AuthorizationInterface $authorization
    ) {
        $this->templateInfo = $templateInfo;
        $this->templateConfig = $templateConfig;
        $this->structure = $structure;
        $this->cache = $cache;
        $this->url = $url;
        $this->authorization = $authorization;
    }

    /**
     * @param string|null $templateId
     * @return array{label:string, url:string, file:?string}|null url is '' when the admin may not open it
     */
    public function resolve(?string $templateId): ?array
    {
        $id = (string)$templateId;
        if ($id === '') {
            return null;
        }
        $label = (string)$this->templateInfo->describe($id)['label'];
        if (ctype_digit($id)) {
            if ($label === '') {
                return null;
            }
            $url = $this->authorization->isAllowed('Magento_Email::template')
                ? $this->url->getUrl('adminhtml/email_template/edit', ['id' => (int)$id]) : '';

            return ['label' => $label, 'url' => $url, 'file' => null];
        }
        if ($label === '') {
            return null;
        }
        $section = $this->sections()[$id] ?? null;
        $url = $section !== null && $this->authorization->isAllowed('Magento_Config::config')
            ? $this->url->getUrl('adminhtml/system_config/edit', ['section' => $section]) : '';
        try {
            $file = $this->templateConfig->getTemplateModule($id) . ' · ' . basename($this->templateConfig->getTemplateFilename($id));
        } catch (\Throwable $e) {
            $file = null;
        }

        return ['label' => $label, 'url' => $url, 'file' => $file];
    }

    /**
     * @return array<string, string>
     */
    private function sections(): array
    {
        if ($this->sections === null) {
            $cached = $this->cache->load(self::CACHE_KEY);
            $this->sections = $cached ? (array)json_decode((string)$cached, true) : [];
            if (!$cached) {
                foreach ($this->structure->getFieldPaths() as $configPath => $structurePaths) {
                    $first = is_array($structurePaths) ? reset($structurePaths) : $structurePaths;
                    $this->sections[str_replace('/', '_', (string)$configPath)] = explode('/', (string)$first)[0];
                }
                $this->cache->save((string)json_encode($this->sections), self::CACHE_KEY, [ConfigCache::CACHE_TAG]);
            }
        }

        return $this->sections;
    }
}
