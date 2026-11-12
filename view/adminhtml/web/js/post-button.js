/**
 * SMCstylus_MailManager – buttons with data-smc-mm-post='{"url":…,"message":…}' ask, then post (with the form
 * key) through a form built at the end of the page, so they also work inside another form and in tab content
 * inserted after the page loaded (one delegated handler, initialised once per page).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */
define(['jquery', 'Magento_Ui/js/modal/confirm'], function ($, confirm) {
    'use strict';

    var bound = false;

    return function () {
        if (bound) {
            return;
        }
        bound = true;
        $(document).on('click', '[data-smc-mm-post]', function (event) {
            var config = $(this).data('smc-mm-post') || {};

            event.preventDefault();
            confirm({
                content: config.message,
                actions: {
                    confirm: function () {
                        $('<form/>', {method: 'post', action: config.url})
                            .append($('<input/>', {type: 'hidden', name: 'form_key', value: window.FORM_KEY}))
                            .appendTo('body')
                            .trigger('submit');
                    }
                }
            });
        });
    };
});
