define([
    'MageSuite_Llmentor/js/content-blocks/abstract-block-type',
    'MageSuite_Llmentor/js/content-blocks/dom-utils',
    'MageSuite_Llmentor/js/content-blocks/modal-helper',
    'MageSuite_Llmentor/js/content-blocks/category-tree',
    'MageSuite_Llmentor/js/content-blocks/store-select'
], function (AbstractBlockType, domUtils, modalHelper, categoryTree, storeSelectHelper) {
    'use strict';

    const SELECTORS = {
        modal: '#llmentor-category-modal',
        selectContainer: '#llmentor-category-select-container',
        chips: '#llmentor-category-chips',
        search: '#llmentor-category-search',
        tree: '#llmentor-category-tree',
        pickerSection: '#llmentor-category-picker-section',
        allView: '#llmentor-category-all-view',
        selectAll: '#llmentor-category-select-all',
        revert: '#llmentor-category-revert',
        header: '#llmentor-category-header',
        type: '#llmentor-category-type',
        templateWrap: '#llmentor-category-template-wrap',
        template: '#llmentor-category-template',
        templateChips: '#llmentor-category-template-chips',
        store: '#llmentor-category-store'
    };

    function isAllCategories(data) {
        return !!(data && (data.all === true || data.all === 'all' || data.all_categories));
    }

    function isConfigured(data) {
        return !!(data && (isAllCategories(data) || (data.category_ids && data.category_ids.length) || data.category_id));
    }

    return AbstractBlockType.extend({
        getType() {
            return 'category_list';
        },

        getLabel() {
            return 'Category list';
        },

        isPreviewable() {
            return true;
        },

        getEditLabel(data) {
            return isConfigured(data) ? 'Edit' : 'Configure';
        },

        autoOpenOnAdd() {
            return true;
        },

        modalOpen: false,

        isModalOpen() {
            return this.modalOpen;
        },

        getPreviewText(data, ctx) {
            if (!isConfigured(data)) return '';
            const { nameById, labelsById } = ctx.categoryState;
            const categoryPreview = isAllCategories(data) ? '' : this.getCategoryNamesPreview(data, nameById, labelsById);
            const namesText = isAllCategories(data) ? (ctx.allCategoriesLabel || 'All categories') : categoryPreview;
            const typeLabel = data.type === 'block' ? 'Block' : 'Links';
            const parts = [];
            if (data.header) parts.push(data.header);
            parts.push(`(${typeLabel})`);
            if (namesText) parts.push(namesText);
            return parts.join(' · ');
        },

        getCategoryNamesPreview(data, nameById, labelsById) {
            const categoryIds = data.category_ids || (data.category_id ? [data.category_id] : []);
            if (!categoryIds.length) return '';
            const arr = Array.isArray(categoryIds) ? categoryIds : [categoryIds];
            return arr.map((id) => nameById[id] || labelsById[id] || id).join(', ');
        },

        buildLabelsMap(nodes, prefix, labelsById, nameById) {
            if (!nodes || !Array.isArray(nodes)) return;
            nodes.forEach((node) => {
                const label = (prefix ? `${prefix} > ` : '') + (node.label || '');
                labelsById[node.value] = label;
                nameById[node.value] = node.label || '';
                if (node.optgroup && node.optgroup.length) {
                    this.buildLabelsMap(node.optgroup, label, labelsById, nameById);
                }
            });
        },

        renderChips(state) {
            const chipsEl = document.querySelector(SELECTORS.chips);
            chipsEl.innerHTML = '';
            state.selectedIds.forEach((id) => {
                const label = state.nameById[id] || state.labelsById[id] || id;
                const chip = document.createElement('span');
                chip.className = 'llmentor-category-select__chip';
                chip.appendChild(document.createTextNode(label));
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'llmentor-category-select__chip-remove';
                removeBtn.dataset.id = id;
                removeBtn.setAttribute('aria-label', 'Remove');
                removeBtn.innerHTML = '&times;';
                removeBtn.addEventListener('click', () => {
                    const removedId = parseInt(removeBtn.dataset.id, 10);
                    state.selectedIds = state.selectedIds.filter((i) => i !== removedId);
                    this.renderChips(state);
                    this.renderTree(state.treeData, document.querySelector(SELECTORS.search).value, state);
                });
                chip.appendChild(removeBtn);
                chipsEl.appendChild(chip);
            });
        },

        renderTree(nodes, filter, state) {
            categoryTree.render(document.querySelector(SELECTORS.tree), nodes, filter, state.selectedIds, () => {
                this.renderChips(state);
            });
        },

        open(index, blocks, ctx) {
            ctx.editingBlockIndex = index;
            const block = blocks[index];
            ctx.categoryState.allSelected = isAllCategories(block.data);
            let ids = (block.data && block.data.category_ids) ? block.data.category_ids : [];
            if (!Array.isArray(ids) && block.data && block.data.category_id) {
                ids = [block.data.category_id];
            }
            ctx.categoryState.selectedIds = (Array.isArray(ids) ? ids : (ids ? [ids] : []))
                .map((id) => parseInt(id, 10))
                .filter((id) => !isNaN(id));

            const selectContainer = document.querySelector(SELECTORS.selectContainer);
            const pickerSection = document.querySelector(SELECTORS.pickerSection);
            const allView = document.querySelector(SELECTORS.allView);
            if (ctx.categoryState.allSelected) {
                selectContainer.classList.add('is-all-selected');
                pickerSection.style.display = 'none';
                allView.style.display = 'flex';
            } else {
                selectContainer.classList.remove('is-all-selected');
                pickerSection.style.display = '';
                allView.style.display = 'none';
                this.renderChips(ctx.categoryState);
                this.renderTree(ctx.categoryState.treeData, document.querySelector(SELECTORS.search).value, ctx.categoryState);
            }
            document.querySelector(SELECTORS.header).value = (block.data && block.data.header) || '';
            const templateStoreId = parseInt(ctx.templateStoreId || 0, 10) || 0;
            const storeSelect = document.querySelector(SELECTORS.store);
            const blockStoreId = block.data && block.data.store_id !== undefined ? block.data.store_id : ctx.defaultBlockStoreId;
            storeSelectHelper.populate(storeSelect, ctx.stores, templateStoreId, blockStoreId);
            const typeVal = (block.data && block.data.type) ? block.data.type : 'links';
            document.querySelector(SELECTORS.type).value = typeVal;
            document.querySelector(SELECTORS.template).value = (block.data && block.data.template) || '';
            document.querySelector(SELECTORS.templateWrap).style.display = typeVal === 'block' ? '' : 'none';
            modalHelper.open(SELECTORS.modal);
            const search = document.querySelector(SELECTORS.search);
            search.value = '';
            search.focus();
        },

        close(ctx) {
            ctx.editingBlockIndex = -1;
            document.querySelector(SELECTORS.selectContainer).classList.remove('is-all-selected');
            modalHelper.close(SELECTORS.modal);
            ctx.syncToForm();
        },

        save(blocks, ctx) {
            if (ctx.editingBlockIndex < 0) return;
            const block = blocks[ctx.editingBlockIndex];
            const state = ctx.categoryState;
            const header = document.querySelector(SELECTORS.header).value || '';
            const typeVal = document.querySelector(SELECTORS.type).value || 'links';
            const template = typeVal === 'block' ? (document.querySelector(SELECTORS.template).value || '') : '';
            let baseData;
            if (state.allSelected) {
                baseData = { all: true };
            } else {
                const ids = [];
                document.querySelectorAll(`${SELECTORS.tree} input[type="checkbox"]:checked`).forEach((input) => {
                    const v = parseInt(input.dataset.value, 10);
                    if (!isNaN(v)) ids.push(v);
                });
                baseData = { category_ids: ids };
            }
            baseData.header = header;
            baseData.type = typeVal;
            const templateStoreId = parseInt(ctx.templateStoreId || 0, 10) || 0;
            if (templateStoreId !== 0) {
                baseData.store_id = templateStoreId;
            } else {
                baseData.store_id = parseInt(document.querySelector(SELECTORS.store).value || (ctx.defaultBlockStoreId || 0), 10) || 0;
            }
            if (typeVal === 'block') baseData.template = template;
            block.data = baseData;
            ctx.userHasMadeChanges = true;
            this.close(ctx);
            ctx.renderBlocks();
            ctx.syncToForm();
        },

        init(ctx) {
            const state = ctx.categoryState;

            modalHelper.init(SELECTORS.modal, {
                type: 'popup',
                responsive: true,
                innerScroll: true,
                title: 'Categories',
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
            document.querySelector(SELECTORS.selectAll).addEventListener('click', () => {
                state.allSelected = true;
                document.querySelector(SELECTORS.selectContainer).classList.add('is-all-selected');
                document.querySelector(SELECTORS.pickerSection).style.display = 'none';
                document.querySelector(SELECTORS.allView).style.display = 'flex';
            });
            document.querySelector(SELECTORS.revert).addEventListener('click', () => {
                state.allSelected = false;
                document.querySelector(SELECTORS.selectContainer).classList.remove('is-all-selected');
                document.querySelector(SELECTORS.pickerSection).style.display = '';
                document.querySelector(SELECTORS.allView).style.display = 'none';
                this.renderChips(state);
                this.renderTree(state.treeData, document.querySelector(SELECTORS.search).value, state);
            });
            document.querySelector(SELECTORS.search).addEventListener('input', domUtils.debounce((e) => {
                this.renderTree(state.treeData, e.target.value, state);
            }, 300));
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
