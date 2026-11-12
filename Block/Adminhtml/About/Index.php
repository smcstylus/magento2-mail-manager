<?php
/**
 * SMCstylus_MailManager – About page block.
 *
 * What the module does and how to set it up. Everything else comes from SMCstylus_MainCore.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
{
    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_MailManager';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-mail-settings-line';
    }

    /**
     * @return string|null
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_mailmanager']);
    }

    /**
     * @inheritdoc
     */
    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smcmailmanager/help/index');
    }

    /**
     * @inheritdoc
     */
    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('What it does'),
                'items' => [
                    ['icon' => 'ri-send-plane-line', 'title' => (string)__('Your SMTP server'), 'text' => (string)__('Every store email leaves through your mail server, signed in with a password or with Microsoft 365 OAuth2.')],
                    ['icon' => 'ri-file-list-3-line', 'title' => (string)__('Every email logged'), 'text' => (string)__('Type, recipients, date, status and the exact error, with a safe preview and Resend.')],
                    ['icon' => 'ri-time-line', 'title' => (string)__('No waiting'), 'text' => (string)__('Emails leave in the background and are tried again after a failure; you get an alert when one cannot be sent.')],
                    ['icon' => 'ri-shield-keyhole-line', 'title' => (string)__('Safe log'), 'text' => (string)__('One-time links are hidden, the preview runs no script, and every page and action has its own permission.')],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function getSetupSteps(): array
    {
        return [
            ['title' => (string)__('Install'), 'text' => (string)__('Run setup:upgrade, then setup:di:compile in production mode. Mageplaza SMTP settings, if any, are copied once.')],
            ['title' => (string)__('Set the server'), 'text' => (string)__('Stores > Configuration > SMCstylus > Mail Manager: host, port, encryption and sign-in; Enabled = Yes. Save, then Test Connection and Send Test Email.')],
            ['title' => (string)__('Give access'), 'text' => (string)__('System > Permissions > User Roles: choose, for each role, the Mail Manager pages and actions it may use.')],
            ['title' => (string)__('Check'), 'text' => (string)__('Place a test order: its email appears in Sent Emails as Queued, then Sent within a minute.')],
        ];
    }
}
