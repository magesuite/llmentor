define([], function () {
    'use strict';

    const types = {};

    return {
        register(blockType) {
            types[blockType.getType()] = blockType;
        },

        get(type) {
            return types[type];
        },

        getAll() {
            return types;
        }
    };
});
