define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'Magento_Ui/js/modal/confirm'
], function ($, modal, confirm) {
    'use strict';

    return {
        init(selector, options) {
            $(selector).modal(options);
        },

        open(selector) {
            $(selector).modal('openModal');
        },

        close(selector) {
            $(selector).modal('closeModal');
        },

        confirm(options) {
            confirm(options);
        }
    };
});
