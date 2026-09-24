define([], function () {
    'use strict';

    return {
        createElement(html) {
            const template = document.createElement('template');
            template.innerHTML = html.trim();
            return template.content.firstElementChild;
        },

        delegate(root, eventType, selector, handler) {
            root.addEventListener(eventType, (e) => {
                const target = e.target.closest(selector);
                if (target && root.contains(target)) {
                    handler.call(target, e);
                }
            });
        },

        debounce(fn, wait) {
            let timeout;
            return (...args) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => fn(...args), wait);
            };
        }
    };
});
