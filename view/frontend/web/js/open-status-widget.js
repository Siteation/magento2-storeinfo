/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

define([
    'Siteation_StoreInfo/js/open-status'
], function (openStatus) {
    'use strict';

    return function (config, element) {
        var status = openStatus(config),
            message = element.querySelector('[data-role="message"]'),
            timer = null;

        function evaluate() {
            var result;

            clearTimeout(timer);
            try {
                result = status.compute();
            } catch (error) {
                element.style.display = 'none';
                return;
            }

            element.setAttribute('data-status', result.state);
            message.textContent = result.message;
            element.style.display = result.message !== '' ? '' : 'none';
            element.style.visibility = '';

            timer = setTimeout(evaluate, status.delay(result));
        }

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                evaluate();
            }
        });

        evaluate();
    };
});
