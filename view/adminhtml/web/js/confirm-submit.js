/**
 * SMCstylus_MailManager – asks before a form on the email details page is sent.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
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
