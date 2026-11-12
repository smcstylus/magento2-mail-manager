<?php
/**
 * SMCstylus_MailManager – "Emails" tab of the order page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Block\Adminhtml\Order;

use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Sales\Api\Data\OrderInterface;
use SMCstylus\MailManager\Block\Adminhtml\AbstractEmailsTab;

class EmailsTab extends AbstractEmailsTab implements TabInterface
{
    private function order(): ?OrderInterface
    {
        $order = $this->registry->registry('current_order');

        return $order instanceof OrderInterface ? $order : null;
    }

    /**
     * @return bool
     */
    public function canShowTab()
    {
        return $this->order() !== null && $this->authorization->isAllowed('SMCstylus_MailManager::order_tab');
    }

    /**
     * @inheritdoc
     */
    protected function loadEmails(): array
    {
        return $this->repository->getForOrder((int)$this->order()->getEntityId(), self::LIMIT);
    }
}
