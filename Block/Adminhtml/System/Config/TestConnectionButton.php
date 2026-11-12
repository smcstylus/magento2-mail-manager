<?php
/**
 * SMCstylus_MailManager – Test connection button.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class TestConnectionButton extends Field
{
    /** @var string */
    protected $_template = 'SMCstylus_MailManager::system/config/button.phtml';

    /**
     * Hidden, with its row, for admins without the permission.
     *
     * @inheritdoc
     */
    public function render(AbstractElement $element)
    {
        if (!$this->_authorization->isAllowed('SMCstylus_MailManager::test_connection')) {
            return '';
        }
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();

        return parent::render($element);
    }

    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $this->setData('button_id', $element->getHtmlId());
        $this->setData('button_label', (string)__('Test Connection'));
        $this->setData('button_url', $this->getUrl('smcmailmanager/settings/testConnection'));
        $this->setData('dirty_message', (string)__('Save the settings first: the test uses the saved ones.'));

        return $this->_toHtml();
    }
}
