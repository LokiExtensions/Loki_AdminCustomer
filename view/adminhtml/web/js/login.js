define(['Magento_Ui/js/modal/alert', 'mage/translate'], function (alert, $t) {
    'use strict';

    return function (config, element) {
        element.addEventListener('click', function () {
            if (typeof window.lacConfirmationPopup !== 'function') {
                alert({content: $t('Login as Customer could not be loaded. Please reload this page.')});
                return;
            }
            window.lacConfirmationPopup(element.dataset.loginUrl);
        });
    };
});
