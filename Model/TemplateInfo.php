<?php
/**
 * SMCstylus_MailManager – Label and origin of an email template.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Email\Model\Template\Config as TemplateConfig;
use Magento\Framework\App\ResourceConnection;

class TemplateInfo
{
    /** @var TemplateConfig */
    private TemplateConfig $templateConfig;

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param TemplateConfig $templateConfig
     * @param ResourceConnection $resource
     */
    public function __construct(TemplateConfig $templateConfig, ResourceConnection $resource)
    {
        $this->templateConfig = $templateConfig;
        $this->resource = $resource;
    }

    /**
     * A number is a template saved in the admin (Marketing > Email Templates); anything else is a template
     * declared by a module in email_templates.xml.
     *
     * @param string|null $templateId
     * @return array{label:?string, orig_code:?string}
     */
    public function describe(?string $templateId): array
    {
        $id = (string)$templateId;
        if ($id === '') {
            return ['label' => null, 'orig_code' => null];
        }
        if (ctype_digit($id)) {
            $db = $this->resource->getConnection();
            $row = $db->fetchRow(
                $db->select()->from($this->resource->getTableName('email_template'), ['template_code', 'orig_template_code'])
                    ->where('template_id = ?', (int)$id)
            );

            return [
                'label' => $row ? (string)$row['template_code'] : null,
                'orig_code' => $row && $row['orig_template_code'] !== null ? (string)$row['orig_template_code'] : null,
            ];
        }
        try {
            $label = (string)$this->templateConfig->getTemplateLabel($id);
        } catch (\Throwable $e) {
            $label = null;
        }

        return ['label' => $label, 'orig_code' => null];
    }
}
