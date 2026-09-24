define([], function () {
    'use strict';

    const FIELD_WRAP_SELECTOR = '.llmentor-category-extra__field, .llmentor-product-extra__field';

    function addOption(selectEl, store) {
        const id = parseInt(store.id, 10) || 0;
        const opt = document.createElement('option');
        opt.value = id;
        opt.textContent = `${store.name} [${store.code}]`;
        selectEl.appendChild(opt);
        return id;
    }

    /**
     * Populates a per-block store <select>.
     *
     * When editing a template for a specific store (templateStoreId != 0), the block always
     * operates in that store's context, so the field is hidden and locked to that one store.
     * When editing the Default Config template (templateStoreId == 0), any real store can be
     * picked per block, defaulting to blockStoreId (the block's own saved value, or the
     * template's configured default).
     */
    function populate(selectEl, stores, templateStoreId, blockStoreId) {
        selectEl.innerHTML = '';
        const fieldWrap = selectEl.closest(FIELD_WRAP_SELECTOR);

        if (templateStoreId !== 0) {
            if (fieldWrap) fieldWrap.style.display = 'none';
            (stores || []).forEach((store) => {
                if ((parseInt(store.id, 10) || 0) !== templateStoreId) return;
                addOption(selectEl, store);
            });
            if (selectEl.querySelector(`option[value="${templateStoreId}"]`)) {
                selectEl.value = templateStoreId;
            }
            return;
        }

        if (fieldWrap) fieldWrap.style.display = '';
        (stores || []).forEach((store) => {
            if ((parseInt(store.id, 10) || 0) === 0) return;
            addOption(selectEl, store);
        });
        const storedStoreId = parseInt(blockStoreId || 0, 10) || 0;
        if (storedStoreId && selectEl.querySelector(`option[value="${storedStoreId}"]`)) {
            selectEl.value = storedStoreId;
        }
    }

    return {
        populate
    };
});
