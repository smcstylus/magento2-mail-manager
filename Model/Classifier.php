<?php
/**
 * SMCstylus_MailManager – Email category from the template identifier.
 *
 * Rules run in order; the first one that matches wins. Template ids saved in the admin (numbers) are
 * classified by the template they were created from (orig_template_code).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use SMCstylus\MailManager\Model\Source\Category;

class Classifier
{
    /**
     * @param string|null $templateId
     * @param string|null $origCode the orig_template_code of an admin template
     * @return string category code
     */
    public function classify(?string $templateId, ?string $origCode = null): string
    {
        $id = (string)$templateId;
        if (ctype_digit($id)) {
            $id = (string)$origCode;
        }
        $id = strtolower(trim($id));
        if ($id === '') {
            return Category::OTHER;
        }
        if (str_contains($id, 'password') || str_starts_with($id, 'admin_emails_')
            || str_starts_with($id, 'customer_account_information_change_email') || str_starts_with($id, 'twofactorauth')
            || str_starts_with($id, 'tfa_')) {
            return Category::SECURITY;
        }
        if (str_starts_with($id, 'sales_email_')) {
            return Category::ORDERS;
        }
        if (str_starts_with($id, 'customer_create_account_') || str_starts_with($id, 'customer_account_information_')) {
            return Category::ACCOUNT;
        }
        if (str_starts_with($id, 'newsletter_')) {
            return Category::NEWSLETTER;
        }
        if (str_starts_with($id, 'contact_email_')) {
            return Category::CONTACT;
        }
        if ((str_starts_with($id, 'smc') && (str_contains($id, 'alert') || str_contains($id, 'digest')))
            || $id === 'checkout_payment_failed_template'
            || str_starts_with($id, 'catalog_productalert_cron_error') || str_starts_with($id, 'sitemap_generate_error')) {
            return Category::ADMIN_ALERT;
        }
        if (str_starts_with($id, 'smc')) {
            return Category::SMC;
        }

        return Category::OTHER;
    }
}
