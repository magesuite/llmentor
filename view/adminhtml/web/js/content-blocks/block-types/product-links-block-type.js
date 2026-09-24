define([
    'MageSuite_Llmentor/js/content-blocks/abstract-block-type',
    'MageSuite_Llmentor/js/content-blocks/dom-utils',
    'MageSuite_Llmentor/js/content-blocks/modal-helper',
    'MageSuite_Llmentor/js/content-blocks/category-tree',
    'MageSuite_Llmentor/js/content-blocks/store-select'
], function (AbstractBlockType, domUtils, modalHelper, categoryTree, storeSelectHelper) {
    'use strict';

    const SELECTORS = {
        app: '#llmentor-content-blocks-app',
        modal: '#llmentor-product-modal',
        header: '#llmentor-product-header',
        type: '#llmentor-product-type',
        templateWrap: '#llmentor-product-template-wrap',
        template: '#llmentor-product-template',
        templateChips: '#llmentor-product-template-chips',
        conditionsList: '#llmentor-product-conditions-list',
        conditionsAdd: '#llmentor-product-conditions-add',
        pickerModal: '#llmentor-product-picker-modal',
        pickerSearch: '#llmentor-product-picker-search',
        pickerList: '#llmentor-product-picker-list',
        store: '#llmentor-product-store'
    };

    const CONDITION_TYPES = [
        { value: 'sku', label: 'SKU is one of' },
        { value: 'category', label: 'Category is one of' }
    ];

    function isConfigured(data) {
        return !!(data && (data.header || (data.conditions && data.conditions.length) || data.type === 'block'));
    }

    return AbstractBlockType.extend({
        getType() {
            return 'product_list';
        },

        getLabel() {
            return 'Product list';
        },

        isPreviewable() {
            return true;
        },

        getEditLabel(data) {
            return data ? 'Edit' : 'Configure';
        },

        autoOpenOnAdd() {
            return true;
        },

        modalOpen: false,
        pickerCallback: null,

        isModalOpen() {
            return this.modalOpen;
        },

        getPreviewText(data, ctx) {
            if (!isConfigured(data)) return '';
            const preview = this.getConditionsPreview(data, ctx.categoryState.nameById, ctx.categoryState.labelsById);
            const typeLabel = data.type === 'block' ? 'Block' : 'Links';
            const parts = [];
            if (data.header) parts.push(data.header);
            parts.push(`(${typeLabel})`);
            if (preview) parts.push(preview);
            return parts.join(' · ');
        },

        getConditionsPreview(data, nameById, labelsById) {
            const conds = (data.conditions || []).filter((c) => c && (c.value || '').toString().trim() !== '');
            const parts = [];
            conds.forEach((c) => {
                if (c.attribute === 'sku' && c.value) {
                    const v = `${c.value}`.trim();
                    parts.push(`SKU: ${v.length > 30 ? `${v.substring(0, 30)}...` : v}`);
                } else if (c.attribute === 'category' && c.value) {
                    const ids = `${c.value}`.split(',').map((id) => parseInt(id.trim(), 10)).filter((id) => !isNaN(id));
                    parts.push(`Cat: ${ids.map((id) => nameById[id] || labelsById[id] || id).join(', ')}`);
                }
            });
            return parts.join(' · ');
        },

        renderCategoryTree(container, nodes, filter, selectedIds, onChange) {
            categoryTree.render(container, nodes, filter, selectedIds, onChange);
        },

        renderConditionRow(index, condition, treeData, productSearchUrl, onRemove, onCategoryChange, categoryLabels) {
            const self = this;
            let type = condition.attribute || 'sku';
            let value = condition.value || '';
            const nameById = (categoryLabels && categoryLabels.nameById) ? categoryLabels.nameById : {};
            const labelsById = (categoryLabels && categoryLabels.labelsById) ? categoryLabels.labelsById : {};
            const row = document.createElement('div');
            row.className = 'llmentor-product-condition-row';
            row.dataset.index = index;

            const select = document.createElement('select');
            select.className = 'llmentor-product-condition-type';
            CONDITION_TYPES.forEach((opt) => {
                const option = document.createElement('option');
                option.value = opt.value;
                option.textContent = opt.label;
                select.appendChild(option);
            });
            select.value = type;

            const valueWrap = document.createElement('div');
            valueWrap.className = 'llmentor-product-condition-value';

            const skuInput = document.createElement('div');
            skuInput.className = 'llmentor-product-condition-sku';
            skuInput.style.display = 'none';
            const skuField = document.createElement('input');
            skuField.type = 'text';
            skuField.className = 'llmentor-category-extra__input llmentor-product-condition-sku-input';
            skuField.placeholder = 'SKU1, SKU2, ...';
            skuField.value = type === 'sku' ? value : '';
            const chooseLabel = document.querySelector(SELECTORS.app).getAttribute('data-choose-products-label') || 'Choose products';
            const chooseBtn = document.createElement('button');
            chooseBtn.type = 'button';
            chooseBtn.className = 'llmentor-config-modal__btn llmentor-config-modal__btn--secondary llmentor-product-choose-btn';
            chooseBtn.textContent = chooseLabel;
            skuInput.appendChild(skuField);
            skuInput.appendChild(chooseBtn);

            const catWrap = document.createElement('div');
            catWrap.className = 'llmentor-product-condition-category';
            catWrap.style.display = 'none';
            const catChips = document.createElement('div');
            catChips.className = 'llmentor-category-select__chips llmentor-product-condition-cat-chips';
            const catSearch = document.createElement('input');
            catSearch.type = 'text';
            catSearch.className = 'llmentor-category-extra__input llmentor-product-condition-cat-search';
            catSearch.placeholder = 'Search categories...';
            const catTree = document.createElement('div');
            catTree.className = 'llmentor-product-condition-cat-tree';
            catWrap.appendChild(catChips);
            catWrap.appendChild(catSearch);
            catWrap.appendChild(catTree);

            row.categorySelectedIds = `${value}`.split(',').map((id) => parseInt(id.trim(), 10)).filter((id) => !isNaN(id));

            function renderProductConditionChips() {
                catChips.innerHTML = '';
                const ids = row.categorySelectedIds || [];
                ids.forEach((id) => {
                    const label = nameById[id] || labelsById[id] || id;
                    const chip = document.createElement('span');
                    chip.className = 'llmentor-category-select__chip';
                    chip.textContent = label;
                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'llmentor-category-select__chip-remove';
                    removeBtn.dataset.id = id;
                    removeBtn.setAttribute('aria-label', 'Remove');
                    removeBtn.innerHTML = '&times;';
                    chip.appendChild(removeBtn);
                    catChips.appendChild(chip);
                });
            }
            domUtils.delegate(catChips, 'click', '.llmentor-category-select__chip-remove', function (e) {
                e.preventDefault();
                const id = parseInt(this.dataset.id, 10);
                const ids = row.categorySelectedIds || [];
                const idx = ids.indexOf(id);
                if (idx >= 0) ids.splice(idx, 1);
                row.categorySelectedIds = ids;
                self.renderCategoryTree(catTree, treeData, catSearch.value, ids, () => {
                    renderProductConditionChips();
                    onCategoryChange();
                });
                renderProductConditionChips();
                onCategoryChange();
            });

            valueWrap.appendChild(skuInput);
            valueWrap.appendChild(catWrap);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'llmentor-product-condition-remove';
            remove.title = 'Remove';
            remove.innerHTML = '&times;';

            row.appendChild(select);
            row.appendChild(valueWrap);
            row.appendChild(remove);

            function toggleValueType() {
                const t = select.value;
                skuInput.style.display = t === 'sku' ? '' : 'none';
                catWrap.style.display = t === 'category' ? '' : 'none';
                if (t === 'category') {
                    const ids = row.categorySelectedIds || [];
                    self.renderCategoryTree(catTree, treeData, catSearch.value, ids, () => {
                        renderProductConditionChips();
                        onCategoryChange();
                    });
                    renderProductConditionChips();
                }
            }

            select.addEventListener('change', (e) => {
                type = e.target.value;
                value = type === 'sku' ? skuField.value : '';
                if (type === 'category' && !row.categorySelectedIds) {
                    row.categorySelectedIds = `${value}`.split(',').map((id) => parseInt(id.trim(), 10)).filter((id) => !isNaN(id));
                }
                toggleValueType();
            });

            skuField.addEventListener('input', onCategoryChange);
            catSearch.addEventListener('input', domUtils.debounce(() => {
                const ids = row.categorySelectedIds || [];
                self.renderCategoryTree(catTree, treeData, catSearch.value, ids, () => {
                    renderProductConditionChips();
                    onCategoryChange();
                });
            }, 300));

            chooseBtn.addEventListener('click', () => {
                self.openProductPicker(productSearchUrl, (skus) => {
                    const current = skuField.value ? skuField.value.split(',').map((s) => s.trim()).filter(Boolean) : [];
                    skus.forEach((s) => {
                        if (current.indexOf(s) < 0) current.push(s);
                    });
                    skuField.value = current.join(', ');
                    onCategoryChange();
                });
            });

            remove.addEventListener('click', onRemove);
            toggleValueType();

            return {
                row,
                skuField,
                catTree,
                getValue() {
                    const t = select.value;
                    if (t === 'sku') return { attribute: 'sku', value: skuField.value.trim() };
                    const ids = row.categorySelectedIds || [];
                    return { attribute: 'category', value: ids.join(',') };
                }
            };
        },

        open(index, blocks, ctx) {
            ctx.editingBlockIndex = index;
            const block = blocks[index];
            const data = block.data || {};
            document.querySelector(SELECTORS.header).value = data.header || '';
            const typeVal = (data.type || 'links');
            document.querySelector(SELECTORS.type).value = typeVal;
            document.querySelector(SELECTORS.template).value = data.template || '';
            document.querySelector(SELECTORS.templateWrap).style.display = typeVal === 'block' ? '' : 'none';
            const templateStoreId = parseInt(ctx.templateStoreId || 0, 10) || 0;
            const storeSelect = document.querySelector(SELECTORS.store);
            const blockStoreId = data.store_id !== undefined ? data.store_id : ctx.defaultBlockStoreId;
            storeSelectHelper.populate(storeSelect, ctx.stores, templateStoreId, blockStoreId);
            const agg = (data.conditions_aggregator || 'all');
            const aggInput = document.querySelector(`input[name="llmentor-product-aggregator"][value="${agg}"]`);
            if (aggInput) aggInput.checked = true;
            let conds = data.conditions || [];
            if (conds.length === 0) conds = [{ attribute: 'sku', value: '' }];

            const list = document.querySelector(SELECTORS.conditionsList);
            list.innerHTML = '';
            const rows = [];

            const syncConditions = () => {
                block.data = block.data || {};
                block.data.conditions = rows.map((r) => r.getValue()).filter((c) => c.value !== '' && c.value !== undefined);
                const checked = document.querySelector('input[name="llmentor-product-aggregator"]:checked');
                block.data.conditions_aggregator = checked ? checked.value : 'all';
            };

            conds.forEach((cond) => {
                const rowData = this.renderConditionRow(
                    rows.length,
                    cond,
                    ctx.categoryState.treeData,
                    ctx.productSearchUrl || '',
                    () => {
                        rows.splice(rows.indexOf(rowData), 1);
                        rowData.row.remove();
                    },
                    syncConditions,
                    { nameById: ctx.categoryState.nameById, labelsById: ctx.categoryState.labelsById }
                );
                rows.push(rowData);
                list.appendChild(rowData.row);
            });

            ctx.productConditionRows = rows;
            ctx.productSyncConditions = syncConditions;
            modalHelper.open(SELECTORS.modal);
        },

        close(ctx) {
            ctx.editingBlockIndex = -1;
            ctx.productConditionRows = null;
            ctx.productSyncConditions = null;
            modalHelper.close(SELECTORS.modal);
            ctx.syncToForm();
        },

        save(blocks, ctx) {
            if (ctx.editingBlockIndex < 0) return;
            const block = blocks[ctx.editingBlockIndex];
            const header = document.querySelector(SELECTORS.header).value || '';
            const aggChecked = document.querySelector('input[name="llmentor-product-aggregator"]:checked');
            const agg = aggChecked ? aggChecked.value : 'all';
            let conds = [];
            if (ctx.productConditionRows) {
                ctx.productConditionRows.forEach((r) => {
                    const v = r.getValue();
                    if (v.value !== '' && v.value !== undefined) conds.push(v);
                });
            }
            conds = conds.filter((c) => c && (c.value || '').toString().trim() !== '');
            const hasConditions = conds.length > 0;
            const typeVal = document.querySelector(SELECTORS.type).value || 'links';
            const template = typeVal === 'block' ? (document.querySelector(SELECTORS.template).value || '') : '';
            const templateStoreId = parseInt(ctx.templateStoreId || 0, 10) || 0;
            const storeId = templateStoreId !== 0
                ? templateStoreId
                : parseInt(document.querySelector(SELECTORS.store).value || (ctx.defaultBlockStoreId || 0), 10) || 0;
            block.data = {
                header,
                type: typeVal,
                conditions_aggregator: agg,
                conditions: hasConditions ? conds : [],
                store_id: storeId
            };
            if (typeVal === 'block') {
                block.data.template = template;
            }
            ctx.userHasMadeChanges = true;
            this.close(ctx);
            ctx.renderBlocks();
            ctx.syncToForm();
        },

        openProductPicker(baseUrl, callback) {
            const self = this;
            this.pickerCallback = callback;
            this.pickerSelectedSkus = [];
            const search = document.querySelector(SELECTORS.pickerSearch);
            const list = document.querySelector(SELECTORS.pickerList);
            search.value = '';
            list.innerHTML = '';

            function doSearch(q) {
                if (!baseUrl) {
                    list.innerHTML = '<p class="llmentor-product-picker-empty">Product search URL not configured.</p>';
                    return;
                }
                const formKeyInput = document.querySelector('input[name="form_key"]');
                const formKey = (formKeyInput && formKeyInput.value) || (window.FORM_KEY || '');
                const sep = baseUrl.indexOf('?') >= 0 ? '&' : '?';
                const url = `${baseUrl}${sep}q=${encodeURIComponent(q || '')}&limit=30${formKey ? `&form_key=${encodeURIComponent(formKey)}` : ''}`;
                fetch(url, { method: 'GET', credentials: 'same-origin' }).then((response) => {
                    if (!response.ok) {
                        const error = new Error('Request failed');
                        error.status = response.status;
                        throw error;
                    }
                    return response.json();
                }).then((res) => {
                    const items = (res && res.items) ? res.items : [];
                    list.innerHTML = '';
                    if (items.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'llmentor-product-picker-empty';
                        empty.textContent = q ? 'No products found.' : 'Type SKU or product name to search...';
                        list.appendChild(empty);
                    } else {
                        items.forEach((item) => {
                            const checked = self.pickerSelectedSkus.indexOf(item.sku) >= 0;
                            const checkbox = document.createElement('input');
                            checkbox.type = 'checkbox';
                            checkbox.dataset.sku = item.sku || '';
                            checkbox.checked = checked;
                            const label = document.createElement('label');
                            label.className = 'llmentor-product-picker-item';
                            label.appendChild(checkbox);
                            label.appendChild(document.createTextNode(` ${item.sku || ''} - ${item.name || ''}`));
                            checkbox.addEventListener('change', function () {
                                if (this.checked) {
                                    if (self.pickerSelectedSkus.indexOf(item.sku) < 0) self.pickerSelectedSkus.push(item.sku);
                                } else {
                                    self.pickerSelectedSkus.splice(self.pickerSelectedSkus.indexOf(item.sku), 1);
                                }
                            });
                            list.appendChild(label);
                        });
                    }
                }).catch((error) => {
                    list.innerHTML = '';
                    const empty = document.createElement('p');
                    empty.className = 'llmentor-product-picker-empty';
                    empty.textContent = `Search failed (${error.status || 'error'}). Type to search products.`;
                    list.appendChild(empty);
                });
            }

            let searchTimeout;
            search.oninput = () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => doSearch(search.value), 300);
            };
            const initial = document.createElement('p');
            initial.className = 'llmentor-product-picker-empty';
            initial.textContent = 'Type SKU or product name to search...';
            list.appendChild(initial);
            doSearch('');

            modalHelper.open(SELECTORS.pickerModal);
        },

        init(ctx) {
            modalHelper.init(SELECTORS.modal, {
                type: 'popup',
                responsive: true,
                innerScroll: true,
                title: 'Product list',
                modalClass: 'llmentor-config-modal--wide',
                opened: () => {
                    this.modalOpen = true;
                },
                closed: () => {
                    this.modalOpen = false;
                },
                buttons: [
                    {
                        text: 'Cancel',
                        class: 'action-secondary',
                        click: () => {
                            this.close(ctx);
                        }
                    },
                    {
                        text: 'Save',
                        class: 'action-primary',
                        click: () => {
                            this.save(ctx.blocks, ctx);
                        }
                    }
                ]
            });

            modalHelper.init(SELECTORS.pickerModal, {
                type: 'popup',
                responsive: true,
                innerScroll: true,
                title: 'Choose products',
                modalClass: 'llmentor-config-modal--wide',
                buttons: [
                    {
                        text: 'Cancel',
                        class: 'action-secondary',
                        click: () => {
                            modalHelper.close(SELECTORS.pickerModal);
                        }
                    },
                    {
                        text: 'Apply',
                        class: 'action-primary',
                        click: () => {
                            const callback = this.pickerCallback;
                            const skus = this.pickerSelectedSkus || [];
                            modalHelper.close(SELECTORS.pickerModal);
                            if (callback) callback(skus);
                        }
                    }
                ]
            });

            document.querySelector(SELECTORS.conditionsAdd).addEventListener('click', () => {
                if (ctx.editingBlockIndex < 0) return;
                const rows = ctx.productConditionRows || [];
                const rowData = this.renderConditionRow(
                    rows.length,
                    { attribute: 'sku', value: '' },
                    ctx.categoryState.treeData,
                    ctx.productSearchUrl || '',
                    () => {
                        rows.splice(rows.indexOf(rowData), 1);
                        rowData.row.remove();
                    },
                    ctx.productSyncConditions || (() => {}),
                    { nameById: ctx.categoryState.nameById, labelsById: ctx.categoryState.labelsById }
                );
                rows.push(rowData);
                ctx.productConditionRows = rows;
                document.querySelector(SELECTORS.conditionsList).appendChild(rowData.row);
            });

            document.querySelector(SELECTORS.type).addEventListener('change', (e) => {
                document.querySelector(SELECTORS.templateWrap).style.display = e.target.value === 'block' ? '' : 'none';
            });

            domUtils.delegate(document.querySelector(SELECTORS.templateChips), 'click', '.llmentor-category-template__chip', function (e) {
                e.preventDefault();
                const token = `{{${this.dataset.param}}}`;
                const ta = document.querySelector(SELECTORS.template);
                const { selectionStart: start, selectionEnd: end, value: text } = ta;
                ta.value = text.substring(0, start) + token + text.substring(end);
                ta.selectionStart = ta.selectionEnd = start + token.length;
                ta.focus();
            });
        }
    });
});
