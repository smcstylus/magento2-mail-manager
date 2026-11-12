/**
 * SMCstylus_MailManager – settings page buttons (test connection, test email): posts to the server and shows
 * the answer under the button. The test uses the saved settings, so it asks to save first when the form changed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */
define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    var dirty = false;

    $(document).on('change', '#config-edit-form :input', function () {
        dirty = true;
    });

    return function (config, element) {
        var $root = $(element),
            $result = $root.find('.smc-mm-button-result'),
            show = function (ok, text, link) {
                $result.empty().append(
                    $('<div/>').addClass('message ' + (ok ? 'message-success success' : 'message-error error'))
                        .append($('<div/>').text(text))
                );
                if (link) {
                    $result.find('.message > div').append(' ').append($('<a/>').attr('href', link).text($t('View')));
                }
            };

        $root.find('button').on('click', function () {
            if (dirty) {
                show(false, config.dirtyMessage);
                return;
            }
            $result.empty().text($t('Working...'));
            $.ajax({
                url: config.url,
                type: 'POST',
                dataType: 'json',
                data: {form_key: window.FORM_KEY}
            }).done(function (answer) {
                show(!!answer.success, answer.message || '', answer.view_url);
            }).fail(function (xhr) {
                show(false, xhr.status + ' ' + xhr.statusText);
            });
        });
    };
});
