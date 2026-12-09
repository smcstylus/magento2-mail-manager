<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Mail Manager

**An SMTP and email log module for the Magento 2 store: every email goes through your mail server (password or Microsoft 365 OAuth2), is logged with its type, recipient, status and exact error, can be previewed and resent, and leaves in the background with retries so customers never wait for the mail server.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15%20tested-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.2-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Configuration](#configuration)

<br>

<a href="media/readme/emails.png"><img src="media/readme/emails.png" alt="The Sent Emails grid with demo emails: date, category, email type linked to its template, recipient, subject, status (sent, queued, not sent, failed with the server's error, blocked) and the row actions" width="900"></a>

<sub>Sent Emails: every email of the store with its type, recipient, status and the exact reply of the mail server (demo store).</sub>

</div>

---

## What it does

| | |
| --- | --- |
| 📤 **Your mail server** | Every store email leaves through your SMTP server, signed in with a password (login, plain, CRAM-MD5) or with Microsoft 365 OAuth2. |
| 🗂️ **Every email logged** | Category, template, recipients, store view, status and the exact error, with filters, search and export. |
| 👁️ **Safe preview and resend** | The email shows as the customer got it, in a frame where nothing of it can run; resend it as a new log row. |
| ⏱️ **No waiting** | Most emails leave in the background within a minute, are tried again after a failure, and you get an alert when one cannot be sent. |
| 🔒 **Safe log** | One-time links (password reset, confirmations) are hidden; such emails never wait in the queue. Every page and action has its own permission. |
| 🔁 **From Mageplaza SMTP** | Its settings are imported at installation; one command copies its old log. |

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15)
- PHP 8.1 – 8.2
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.27.0 or later
- Magento cron (background sending, retries, alerts and log retention)

## Install

Prerequisites: a working Magento 2.4.6 or later store, Composer 2, shell access to the store and Magento cron running.

```bash
composer require smcstylus/module-mail-manager
bin/magento module:enable SMCstylus_MailManager
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento setup:static-content:deploy <your admin locales>   # production mode
bin/magento cache:flush
```

This also installs SMCstylus Main Core, which the module needs. If the store used Mageplaza SMTP, its settings are copied
at this step; disable `Mageplaza_Smtp` at the same time (`bin/magento module:disable Mageplaza_Smtp`).

First run:

1. **Stores → Configuration → SMCstylus → Mail Manager**: host, port, encryption and sign-in; **Enabled** = Yes; Save.
2. **Test → Test Connection** (signs in, sends nothing), then **Send Test Email** to the Test Email Recipient.
3. **System → Permissions → User Roles**: give each role the Mail Manager pages and actions it may use.
4. Optional: `bin/magento smcmailmanager:import-mageplaza-log` copies the old Mageplaza log (`--dry-run` counts first).

Update: replace the module files (or `composer update smcstylus/module-mail-manager`), then the same `setup:upgrade`,
`setup:di:compile`, static deploy and `cache:flush`.

## Features

**Sent Emails**

The grid lists every email, newest first. Filter by date, category (Orders, Customer Account, Password and Security,
Newsletter, Contact Form, SMCstylus Modules, Admin Alerts, Other), email type, recipient, subject, store view or status;
the keyword search finds whole words of the recipient and subject. Email Type links to the template: an admin template
opens in Marketing › Email Templates, a default one opens the settings page where it is chosen.

| Status | Meaning |
| --- | --- |
| Queued | Waiting for the background sending, or for its next attempt after a failure |
| Sent | The mail server accepted it |
| Failed | Could not be sent (queued emails after four tries); Error holds the server's last reply |
| Blocked | A recipient is in Never Send To |
| Not sent | Log Only is on, or Magento's Disable Email Communications is set |

**Email details and preview**

<a href="media/readme/email-view.png"><img src="media/readme/email-view.png" alt="The details page of a demo order email: date, status, category, sender, recipient, subject, the email type linked to its template with the default template file, and the email itself below" width="900"></a>

<sub>View: the details, the template it came from, and the email as the customer received it.</sub>

The email shows in a sealed frame: its scripts, forms and frames never run, images and styles show. **Resend** sends a
copy at once as a new log row; the mass action Resend queues the copies (at most 500 at a time). **Send Now** sends a
queued email at once. One-time links are hidden in the log, so those emails cannot be resent from it. The order page
and the customer page have an **Emails** tab with the emails of that order or customer.

**Background sending and alerts**

Queued emails are sent by cron every minute in their own cron group (`smc_mailmanager`, separate process), up to 50
per run over one connection. A failed email is tried again after 1, 5 and 15 minutes, then marked Failed. Password and
security emails, emails with one-time links, the test email and the failure alert always leave at once. A failure adds
an admin notification at once and, if Alert Email is set, an email from the next cron run; at most one of each every
30 minutes. An email still queued after a day is marked Failed (cron is probably not running).

**Microsoft 365 OAuth2**

Signs in to `smtp.office365.com` with an app registered in Microsoft Entra ID (application permission
`SMTP.SendAsApp`, a service principal in Exchange Online with access to the sending mailbox) instead of the mailbox
password. The Help page in the admin lists every step. The token is cached until two minutes before it expires; a
refused token is replaced once automatically.

## Configuration

<a href="media/readme/settings.png"><img src="media/readme/settings.png" alt="The settings page: General (Enabled, Log Only, Send Every Email To), SMTP Server (host, port, encryption, authentication, username, password, Return-Path) and Background Sending" width="640"></a>

<sub>Stores › Configuration › SMCstylus › Mail Manager (demo values).</sub>

| Setting | Default |
| --- | --- |
| Enabled | No (Yes can be saved only with a host) |
| Log Only, Do Not Send | No (for test environments) |
| Send Every Email To | empty (for test environments: one address receives everything) |
| Host / Port / Encryption / Authentication | empty / 587 / TLS / Login |
| Send in the Background | Yes |
| Email Types Sent in the Background | all except Password and Security |
| Never Send To | empty (addresses, `@domain.com`, patterns with `*`) |
| Keep Email Content / Keep Log Rows (days) | 30 / 180 |
| Alert Email | empty (admin notification only) |
| Test Email Recipient | empty |

With Enabled = No, or without a host, Magento sends emails as if the module were not installed.

## Uninstall

```bash
bin/magento module:disable SMCstylus_MailManager
composer remove smcstylus/module-mail-manager
bin/magento setup:upgrade
```

Left behind: the table `smcstylus_mailmanager_email`, the settings under `smc_mailmanager/*` and the role rules of its
resources. Emails still Queued in the table are not sent by Magento.

## Where things are

- **SMCstylus Tools → Mail Manager** — Sent Emails, Settings, Help, About (Sent Emails can also be shown under
  Marketing → Communications: Main Core setting "Show in Magento's menus")
- **Stores → Configuration → SMCstylus → Mail Manager**
- Order page and customer page: **Emails** tab
- Command line: `bin/magento smcmailmanager:import-mageplaza-log [--dry-run]`
- Log: `var/log/smcstylus_mailmanager.log`

## Links

- Repository: <https://github.com/smcstylus/magento2-mail-manager>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-mail-manager/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-mail-manager>

## License

MIT. See [LICENSE](LICENSE).

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
