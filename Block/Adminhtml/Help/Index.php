<?php
/**
 * SMCstylus_MailManager – Help page block.
 *
 * The manual of the module.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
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
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_mailmanager']);
    }

    /**
     * @inheritdoc
     */
    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smcmailmanager/about/index');
    }

    /**
     * @inheritdoc
     */
    public function getDocSections(): array
    {
        return [
            [
                'id' => 'overview',
                'title' => (string)__('What it does'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Sends every store email through your SMTP server and keeps a log of each one.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Sign-in with a username and password, or with Microsoft 365 OAuth2 (an app registered in Microsoft Entra ID).'),
                        (string)__('Every email is logged: type, recipients, date, store view, status and the exact error of the mail server.'),
                        (string)__('Emails can be previewed as the customer received them and sent again.'),
                        (string)__('Most emails leave in the background, so customers never wait for the mail server; failures are tried again and reported.'),
                        (string)__('With Enabled set to No, Magento sends emails as if the module were not installed.'),
                    ]],
                ],
            ],
            [
                'id' => 'emails',
                'title' => (string)__('Sent Emails'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('SMCstylus Tools > Mail Manager > Sent Emails lists every email, newest first. Filter by date, category, email type, recipient, subject, store view or status; the search box finds whole words of the recipient or subject.')],
                    ['type' => 'table', 'head' => [(string)__('Status'), (string)__('Meaning')], 'rows' => [
                        [(string)__('Queued'), (string)__('Waiting for the background sending (at most a minute), or for its next attempt after a failure.')],
                        [(string)__('Sent'), (string)__('The mail server accepted it.')],
                        [(string)__('Failed'), (string)__('The mail server refused it four times; the Error column has its last answer.')],
                        [(string)__('Blocked'), (string)__('A recipient is in Never Send To.')],
                        [(string)__('Not sent'), (string)__('Log Only is on, or Magento\'s Disable Email Communications is set.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('Categories: Orders, Customer Account, Password and Security, Newsletter, Contact Form, SMCstylus Modules, Admin Alerts, Other. Email Type links to the template: an admin template opens in Marketing > Email Templates, a default one opens the settings page where it is chosen.')],
                    ['type' => 'p', 'text' => (string)__('View shows the details and the email in a sealed frame: its scripts and forms never run, images and styles show. Resend sends a copy at once as a new log row; the mass action Resend queues the copies. Send Now sends a queued email at once.')],
                    ['type' => 'note', 'text' => (string)__('One-time links (password reset, account and newsletter confirmation) are hidden in the log. Those emails always leave at once, never wait in the queue, and cannot be resent from the log: ask the customer to request a new link.')],
                    ['type' => 'p', 'text' => (string)__('The order page and the customer page have an Emails tab with the emails of that order or customer, with View and Resend.')],
                ],
            ],
            [
                'id' => 'queue',
                'title' => (string)__('Background sending and alerts'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Queued emails are sent by cron every minute, up to 50 per run over one connection. A failed email is tried again after 1, 5 and 15 minutes; after that it is marked Failed.')],
                    ['type' => 'p', 'text' => (string)__('Choose which email types use the queue in Background Sending. Password and security emails, emails with one-time links, the test email and the failure alert always leave at once.')],
                    ['type' => 'p', 'text' => (string)__('When an email fails, Magento\'s admin notifications get a critical message and, if Alert Email is set, an email goes there; at most one of each every 30 minutes, the next one counts the others.')],
                    ['type' => 'warn', 'text' => (string)__('Background sending needs Magento cron. If cron stops, emails stay Queued.')],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('Settings'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Stores > Configuration > SMCstylus > Mail Manager.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('General: Enabled, Log Only (nothing leaves, for test environments), Send Every Email To (test environments: one address receives everything, the subject names the original recipient).'),
                        (string)__('SMTP Server: host, port, encryption, sign-in, Return-Path. Passwords and secrets are stored encrypted.'),
                        (string)__('Background Sending, Blocked Recipients, Log (how long content and rows are kept), Alerts.'),
                        (string)__('Test: Test Connection signs in without sending; Send Test Email sends one email to the Test Email Recipient. Both use the saved settings.'),
                    ]],
                ],
            ],
            [
                'id' => 'oauth',
                'title' => (string)__('Microsoft 365 OAuth2'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Signs in to smtp.office365.com with an app instead of the mailbox password. A Microsoft 365 administrator does steps 1 to 4 once.')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Microsoft Entra admin center > App registrations > New registration (single tenant). Note the Application (client) ID and the Directory (tenant) ID.'),
                        (string)__('Certificates & secrets > New client secret. Copy its Value at once.'),
                        (string)__('API permissions > Add a permission > APIs my organization uses > Office 365 Exchange Online > Application permissions > SMTP.SendAsApp; then Grant admin consent.'),
                        (string)__('Exchange Online PowerShell: New-ServicePrincipal -AppId <client ID> -ObjectId <object ID of the app in Enterprise applications>, then Add-MailboxPermission -Identity <sending mailbox> -User <service principal ID> -AccessRights FullAccess. SMTP AUTH must be allowed for that mailbox.'),
                        (string)__('Here: Authentication = Microsoft 365 OAuth2, Username = the sending mailbox, the tenant ID, client ID and client secret; host smtp.office365.com, port 587, TLS. Save, then Test Connection.'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('The token is kept until two minutes before it expires; a refused token is replaced once automatically.')],
                ],
            ],
            [
                'id' => 'permissions',
                'title' => (string)__('Permissions'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('System > Permissions > User Roles > Role Resources > SMCstylus Modules > Mail Manager. Each page and each action has its own resource; a button or tab the role may not use is not shown.')],
                    ['type' => 'table', 'head' => [(string)__('Resource'), (string)__('Allows')], 'rows' => [
                        [(string)__('View Sent Emails'), (string)__('the Sent Emails page')],
                        [(string)__('View Email Details'), (string)__('the View page of an email')],
                        [(string)__('View Email Content'), (string)__('the email itself in the View page')],
                        [(string)__('Resend Emails'), (string)__('Resend, on a row and as a mass action')],
                        [(string)__('Send Queued Emails Now'), (string)__('Send Now')],
                        [(string)__('Delete Emails'), (string)__('Delete, on a row and as a mass action')],
                        [(string)__('Export Sent Emails'), (string)__('the CSV / XML export of the grid')],
                        [(string)__('Emails Tab on Orders'), (string)__('the Emails tab of the order page')],
                        [(string)__('Emails Tab on Customers'), (string)__('the Emails tab of the customer page')],
                        [(string)__('Test SMTP Connection'), (string)__('the Test Connection button')],
                        [(string)__('Send a Test Email'), (string)__('the Send Test Email button')],
                        [(string)__('Configuration'), (string)__('the settings page')],
                        [(string)__('Help'), (string)__('this page')],
                        [(string)__('About Page'), (string)__('the About page')],
                    ]],
                ],
            ],
            [
                'id' => 'retention',
                'title' => (string)__('Log retention'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every night the content of emails older than Keep Email Content is removed (who, when and the status stay) and rows older than Keep Log Rows are deleted. Queued emails are never touched.')],
                ],
            ],
            [
                'id' => 'migration',
                'title' => (string)__('Coming from Mageplaza SMTP'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('At installation the Mageplaza SMTP settings are copied once (server, sign-in with the encrypted password, Return-Path, blocked recipients, on/off, developer mode as Log Only); nothing already set here is overwritten.')],
                    ['type' => 'p', 'text' => (string)__('bin/magento smcmailmanager:import-mageplaza-log copies the old log (add --dry-run to count first). It can run again: rows already copied are skipped. Imported emails cannot be resent.')],
                    ['type' => 'warn', 'text' => (string)__('Disable Mageplaza_Smtp when you enable Mail Manager.')],
                ],
            ],
        ];
    }
}
