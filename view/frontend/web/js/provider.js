/**
 * Copyright © Magepow. All rights reserved.
 * See LICENSE for license details.
 */
define(
    [
        'jquery',
        'Magento_Customer/js/customer-data'
    ],
    function ($, customerData) {
        'use strict';

        /**
         * Refresh the customer section and continue in the opener window.
         *
         * @param {String} url
         * @param {Window} popup
         */
        window.socialCallback = function (url, popup) {
            customerData.invalidate(['customer']);
            customerData.reload(['customer'], true);

            if (url) {
                window.location.href = url;
            } else {
                window.location.reload();
            }

            if (popup && typeof popup.close === 'function' && !popup.closed) {
                popup.close();
            }
        };

        return function (config, element) {
            var width = 600,
                height = 700;

            /**
             * Open the provider authorization page in a centered popup.
             */
            function openPopup() {
                var screenLeft = typeof window.screenX !== 'undefined' ? window.screenX : window.screenLeft,
                    screenTop = typeof window.screenY !== 'undefined' ? window.screenY : window.screenTop,
                    outerWidth = typeof window.outerWidth !== 'undefined' ? window.outerWidth : document.body.clientWidth,
                    outerHeight = typeof window.outerHeight !== 'undefined' ? window.outerHeight : document.body.clientHeight,
                    left = Math.max(0, Math.round(screenLeft + (outerWidth - width) / 2)),
                    top = Math.max(0, Math.round(screenTop + (outerHeight - height) / 2)),
                    features = 'width=' + width
                        + ',height=' + height
                        + ',left=' + left
                        + ',top=' + top
                        + ',resizable=yes,scrollbars=yes',
                    popup = window.open(config.url, config.label || 'socialLogin', features);

                if (!popup || popup.closed || typeof popup.closed === 'undefined') {
                    window.location.href = config.url;

                    return;
                }

                popup.focus();
            }

            $(element).on('click', function (event) {
                event.preventDefault();
                openPopup();
            });
        };
    }
);
