/**
 * SMCstylus_MailManager – asks before a form on the email details page is sent.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */
define(['jquery', 'Magento_Ui/js/modal/confirm'], function ($, confirm) {
    'use strict';

    return function (config, form) {
        $(form).on('submit', function (event) {
            event.preventDefault();
            confirm({
                content: config.message,
                actions: {
                    confirm: function () {
                        form.submit();
                    }
                }
            });
        });
    };
});
