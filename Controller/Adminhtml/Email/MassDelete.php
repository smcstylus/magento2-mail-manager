<?php
/**
 * SMCstylus_MailManager – Delete the selected emails from the log.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Controller\Adminhtml\Email;

class MassDelete extends AbstractMass
{
    /** Admin ACL permission required for this action */
    public const ADMIN_RESOURCE = 'SMCstylus_MailManager::delete';

    /**
     * @inheritdoc
     */
    protected function apply(array $emails): void
    {
        foreach ($emails as $email) {
            $email->delete();
        }
        $this->messageManager->addSuccessMessage(__('%1 email(s) deleted from the log.', count($emails)));
    }
}
