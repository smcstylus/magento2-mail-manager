<?php
/**
 * SMCstylus_MailManager – Email type column: the template label, linked where the admin may edit it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use SMCstylus\MailManager\Model\TemplateLink as TemplateLinkResolver;
use Magento\Ui\Component\Listing\Columns\Column;

class TemplateLink extends Column
{
    /** @var TemplateLinkResolver */
    private TemplateLinkResolver $resolver;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param TemplateLinkResolver $resolver
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        TemplateLinkResolver $resolver,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->resolver = $resolver;
    }

    /**
     * @inheritdoc
     */
    public function prepareDataSource(array $dataSource)
    {
        $name = $this->getData('name');
        $esc = static fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        foreach ($dataSource['data']['items'] as &$item) {
            $label = (string)($item['template_label'] ?? '');
            $link = $item['template_id'] ?? null ? $this->resolver->resolve((string)$item['template_id']) : null;
            if ($link && $link['url'] !== '') {
                $item[$name] = '<a href="' . $esc($link['url']) . '" target="_blank" rel="noopener">' . $esc($label !== '' ? $label : $link['label']) . '</a>';
            } else {
                $item[$name] = $esc($label !== '' ? $label : (string)($item['template_id'] ?? ''));
            }
        }

        return $dataSource;
    }
}
