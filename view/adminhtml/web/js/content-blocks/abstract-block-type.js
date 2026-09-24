define([
    'uiClass'
], function (Class) {
    'use strict';

    return Class.extend({
        getType() {
            return '';
        },

        getLabel() {
            return this.getType();
        },

        createData() {
            return {};
        },

        getPreviewText() {
            return '';
        },

        getEditLabel() {
            return 'Configure';
        },

        isPreviewable() {
            return false;
        },

        autoOpenOnAdd() {
            return false;
        },

        isModalOpen() {
            return false;
        },

        open() {},

        save() {},

        close() {},

        init() {}
    });
});
