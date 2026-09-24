define([
    'uiRegistry',
    'uiClass',
    'domReady!',
    'MageSuite_Llmentor/js/content-blocks/dom-utils',
    'MageSuite_Llmentor/js/content-blocks/modal-helper',
    'MageSuite_Llmentor/js/content-blocks/block-registry',
    'MageSuite_Llmentor/js/content-blocks/block-types/paragraph-block-type',
    'MageSuite_Llmentor/js/content-blocks/block-types/category-links-block-type',
    'MageSuite_Llmentor/js/content-blocks/block-types/product-links-block-type'
], function (uiRegistry, Class, domReady, domUtils, modalHelper, registry, ParagraphBlockType, CategoryLinksBlockType, ProductLinksBlockType) {
    'use strict';

    registry.register(new ParagraphBlockType());
    registry.register(new CategoryLinksBlockType());
    registry.register(new ProductLinksBlockType());

    const SELECTORS = {
        app: '#llmentor-content-blocks-app',
        statusBar: '#llmentor-status-bar',
        dropzone: '#llmentor-dropzone',
        placeholder: '#llmentor-dropzone-placeholder',
        blocksContainer: '#llmentor-blocks-container'
    };

    /**
     * A uiClass-based component (not a closure of private functions) so any part of it -
     * rendering, drag/drop, status polling, save wiring - can be overridden by extending
     * this class via a RequireJS mixin, the same way block types extend AbstractBlockType.
     */
    return Class.extend({
        statusLabels: {
            waiting: 'Waiting for update',
            processing: 'Updating',
            updated: 'Generated',
            outdated: 'Generated but outdated'
        },

        app: null,
        dropzone: null,
        placeholder: null,
        blocksContainer: null,
        blocks: null,
        blockIdCounter: 1,
        ctx: null,
        cachedDataSource: null,
        cachedForm: null,
        dataSourceApplied: false,

        /**
         * Entry point invoked via text/x-magento-init. Ignores the (config, el) arguments
         * mage/apply/main.js passes and resolves the app root itself, since this component
         * isn't tied to the element the init script happens to live under.
         */
        initialize(config) {
            this._super(config);

            const app = document.querySelector(SELECTORS.app);

            if (app) {
                this.start(app);
            }

            return this;
        },

        start(app) {
            this.app = app;
            this.dropzone = document.querySelector(SELECTORS.dropzone);
            this.placeholder = document.querySelector(SELECTORS.placeholder);
            this.blocksContainer = document.querySelector(SELECTORS.blocksContainer);
            this.blocks = [];
            this.blockIdCounter = 1;
            this.dataSourceApplied = false;

            let stores = [];

            try {
                stores = JSON.parse(app.getAttribute('data-stores') || '[]');
                if (!Array.isArray(stores)) {
                    stores = [];
                }
            } catch (e) {
                stores = [];
            }

            this.ctx = {
                blocks: this.blocks,
                editingBlockIndex: -1,
                userHasMadeChanges: false,
                categoryState: {
                    treeData: [],
                    labelsById: {},
                    nameById: {},
                    selectedIds: [],
                    allSelected: false
                },
                stores,
                defaultBlockStoreId: parseInt(app.getAttribute('data-default-block-store-id') || '0', 10) || 0,
                templateStoreId: parseInt(app.getAttribute('data-template-store-id') || '0', 10) || 0,
                productSearchUrl: app.getAttribute('data-product-search-url') || '',
                blockPreviewUrl: app.getAttribute('data-block-preview-url') || '',
                allCategoriesLabel: app.getAttribute('data-all-categories-label') || 'All categories',
                renderBlocks: () => this.renderBlocks(),
                syncToForm: () => this.syncToForm()
            };

            this.fetchContentStatus();
            setInterval(() => this.fetchContentStatus(), 10000);

            Object.keys(registry.getAll()).forEach((type) => {
                registry.get(type).init(this.ctx);
            });

            modalHelper.init('#llmentor-block-preview-modal', {
                type: 'popup',
                responsive: true,
                innerScroll: true,
                title: 'Block preview',
                buttons: [
                    {
                        text: 'Close',
                        class: 'action-secondary',
                        click: () => this.closeBlockPreviewModal()
                    }
                ]
            });

            this.bindSidebarEvents();
            this.bindBlocksContainerEvents();
            this.bindDropzoneEvents();
            this.bindGlobalEvents();
            this.bindDataSource();

            this.initBlocks();

            return this;
        },

        fetchContentStatus() {
            const bar = document.querySelector(SELECTORS.statusBar);

            if (!bar) return;

            const baseUrl = bar.dataset.statusUrl;

            if (!baseUrl) return;

            const formKeyInput = document.querySelector('input[name="form_key"]');
            const formKey = (formKeyInput && formKeyInput.value) || (window.FORM_KEY || '');
            const sep = baseUrl.indexOf('?') >= 0 ? '&' : '?';
            const url = baseUrl + sep + (formKey ? `form_key=${encodeURIComponent(formKey)}` : '');
            const valueEl = bar.querySelector('.llmentor-status-bar__value');
            const statusLabels = this.statusLabels;

            fetch(url, { method: 'GET', credentials: 'same-origin' }).then((response) => {
                if (!response.ok) throw new Error('Request failed');
                return response.json();
            }).then((res) => {
                const status = (res && res.status) ? res.status : null;
                const label = status && statusLabels[status] ? statusLabels[status] : 'Not generated';
                const statusClass = status ? `llmentor-status-bar--${status}` : 'llmentor-status-bar--none';
                bar.classList.remove(
                    'llmentor-status-bar--loading',
                    'llmentor-status-bar--waiting',
                    'llmentor-status-bar--processing',
                    'llmentor-status-bar--updated',
                    'llmentor-status-bar--outdated',
                    'llmentor-status-bar--none'
                );
                bar.classList.add(statusClass);
                valueEl.textContent = label;
            }).catch(() => {
                bar.classList.remove('llmentor-status-bar--loading');
                bar.classList.add('llmentor-status-bar--none');
                valueEl.textContent = 'Not generated';
            });
        },

        getBlockLabel(type) {
            const blockType = registry.get(type);
            return blockType ? blockType.getLabel() : type;
        },

        loadBlocksFromJson(jsonStr) {
            try {
                let initial = typeof jsonStr === 'string' ? JSON.parse(jsonStr || '[]') : [];

                if (!Array.isArray(initial)) initial = [];

                this.blocks = initial.map((b) => ({
                    id: b.id || `block-${this.blockIdCounter++}`,
                    type: b.type,
                    label: this.getBlockLabel(b.type),
                    data: b.data || {}
                }));
                this.ctx.blocks = this.blocks;

                return true;
            } catch (e) {
                this.blocks = [];
                this.ctx.blocks = this.blocks;

                return false;
            }
        },

        syncToForm() {
            const payload = JSON.stringify(this.blocks.map((b) => {
                let { data } = b;

                // Old data could be an array with extra properties attached to it
                // (e.g. data = [] + data.content). JSON.stringify ignores such
                // properties, so they need to be flattened into a plain object.
                if (Array.isArray(data)) {
                    const fixed = {};

                    for (const key in data) {
                        if (Object.prototype.hasOwnProperty.call(data, key) && isNaN(parseInt(key, 10))) {
                            fixed[key] = data[key];
                        }
                    }
                    data = fixed;
                }

                if (!data || typeof data !== 'object') {
                    data = {};
                }

                return { id: b.id, type: b.type, data };
            }));

            this.setDataSourceValue('content_blocks', payload);
        },

        /**
         * Writes a value into the UI-component form's own data source, the same way
         * Magento_Ui/js/form/form's own setAdditionalData() does internally - so the native,
         * unmodified Save/Generate flow picks it up with no need to extend Form or Provider.
         */
        setDataSourceValue(field, value) {
            const dataSource = this.cachedDataSource;

            if (!dataSource) return;

            dataSource.set(`data.${field}`, value);
        },

        getBlockPreviewHtml(block) {
            const blockType = registry.get(block.type);

            if (!blockType) return '';

            const previewText = blockType.getPreviewText(block.data, this.ctx);

            if (!previewText) return '';

            const wrapper = document.createElement('div');
            wrapper.className = 'llmentor-content-blocks__block-preview';
            wrapper.textContent = previewText;

            return wrapper.outerHTML;
        },

        openBlockPreviewModal(block) {
            const url = this.ctx.blockPreviewUrl;

            if (!url) return;

            const content = document.querySelector('#llmentor-block-preview-content');
            const error = document.querySelector('#llmentor-block-preview-error');
            content.innerHTML = '<p class="llmentor-block-preview__loading">Loading...</p>';
            error.style.display = 'none';
            error.textContent = '';
            modalHelper.open('#llmentor-block-preview-modal');

            const storeId = this.ctx.templateStoreId || 0;
            const formKeyInput = document.querySelector('input[name="form_key"]');
            const formKey = (formKeyInput && formKeyInput.value) || (window.FORM_KEY || '');
            const body = new URLSearchParams();
            body.set('type', block.type);
            body.set('data', JSON.stringify(block.data || {}));
            body.set('store_id', storeId);
            body.set('form_key', formKey);

            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            }).then((response) => response.json().then((res) => ({ res, ok: response.ok })))
                .then(({ res, ok }) => {
                    if (!ok || (res && res.error)) {
                        content.innerHTML = '';
                        error.textContent = (res && res.error) ? res.error : 'Request failed.';
                        error.style.display = '';
                    } else {
                        const text = (res && res.content !== undefined) ? String(res.content) : '';
                        const pre = document.createElement('pre');
                        pre.className = 'llmentor-block-preview__text';
                        pre.style.whiteSpace = 'pre-wrap';
                        pre.textContent = text;
                        content.innerHTML = '';
                        content.appendChild(pre);
                        error.style.display = 'none';
                    }
                }).catch(() => {
                    content.innerHTML = '';
                    error.textContent = 'Request failed.';
                    error.style.display = '';
                });
        },

        closeBlockPreviewModal() {
            modalHelper.close('#llmentor-block-preview-modal');
        },

        openRemoveBlockModal(index) {
            const msg = this.app.getAttribute('data-remove-block-confirm') || 'Are you sure you want to remove this block?';

            modalHelper.confirm({
                title: 'Remove block',
                content: msg,
                actions: {
                    confirm: () => {
                        if (index >= 0 && index < this.blocks.length) {
                            this.blocks.splice(index, 1);
                            this.ctx.userHasMadeChanges = true;
                            this.renderBlocks();
                            this.syncToForm();
                        }
                    }
                }
            });
        },

        renderBlocks() {
            const blocksContainer = this.blocksContainer;
            blocksContainer.innerHTML = '';
            this.placeholder.style.display = this.blocks.length === 0 ? '' : 'none';

            this.blocks.forEach((block, index) => {
                const blockType = registry.get(block.type);
                const previewHtml = this.getBlockPreviewHtml(block);
                const editLabel = blockType ? blockType.getEditLabel(block.data) : 'Configure';
                const isPreviewable = blockType ? blockType.isPreviewable() : false;
                const previewActionHtml = isPreviewable ? `
                    <div class="llmentor-content-blocks__block-action-wrap llmentor-content-blocks__block-action-wrap--preview">
                        <button type="button" class="llmentor-content-blocks__block-action llmentor-content-blocks__block-action--preview" title="Preview">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                        <span class="llmentor-content-blocks__block-action-label">Preview</span>
                    </div>
                ` : '';
                const blockHtml = `
                    <span class="llmentor-content-blocks__block-drag-handle" title="Drag to reorder">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h12M8 12h12M8 18h12M4 6v.01M4 12v.01M4 18v.01"/></svg>
                    </span>
                    <div class="llmentor-content-blocks__block-content">
                        <span class="llmentor-content-blocks__block-type"></span>
                        ${previewHtml}
                    </div>
                    <div class="llmentor-content-blocks__block-actions">
                        <div class="llmentor-content-blocks__block-actions-inner">
                            ${previewActionHtml}
                            <div class="llmentor-content-blocks__block-action-wrap llmentor-content-blocks__block-action-wrap--delete">
                                <button type="button" class="llmentor-content-blocks__block-action llmentor-content-blocks__block-action--delete" title="Remove">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M21 6v14H3V6M8 6V4h8v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                </button>
                                <span class="llmentor-content-blocks__block-action-label">Remove</span>
                            </div>
                            <a href="#" class="llmentor-content-blocks__block-action llmentor-content-blocks__block-action--edit"></a>
                        </div>
                    </div>
                `;

                const blockEl = domUtils.createElement('<div class="llmentor-content-blocks__block"></div>');
                blockEl.dataset.index = index;
                blockEl.innerHTML = blockHtml;
                blockEl.querySelector('.llmentor-content-blocks__block-type').textContent = block.label;
                blockEl.querySelector('.llmentor-content-blocks__block-action--edit').textContent = editLabel;

                blockEl.querySelector('.llmentor-content-blocks__block-action-wrap--delete').addEventListener('click', () => {
                    this.openRemoveBlockModal(index);
                });
                blockEl.querySelector('.llmentor-content-blocks__block-action--edit').addEventListener('click', (e) => {
                    e.preventDefault();
                    if (blockType) {
                        blockType.open(index, this.blocks, this.ctx);
                    }
                });
                if (isPreviewable) {
                    blockEl.querySelector('.llmentor-content-blocks__block-action-wrap--preview').addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        this.openBlockPreviewModal(block);
                    });
                }

                blockEl.setAttribute('draggable', 'true');
                blockEl.addEventListener('dragstart', (e) => {
                    e.dataTransfer.setData('text/plain', JSON.stringify({ type: 'reorder', index }));
                    e.dataTransfer.effectAllowed = 'move';
                    blockEl.classList.add('is-dragging');
                });
                blockEl.addEventListener('dragend', () => {
                    blockEl.classList.remove('is-dragging');
                    const dragOver = blocksContainer.querySelector('.llmentor-content-blocks__block.is-drag-over');
                    if (dragOver) dragOver.classList.remove('is-drag-over');
                });

                blocksContainer.appendChild(blockEl);
            });
        },

        addBlock(type, label) {
            this.blocks.push({
                id: `block-${this.blockIdCounter++}`,
                type,
                label: label || this.getBlockLabel(type),
                data: {}
            });
            this.ctx.userHasMadeChanges = true;
            this.renderBlocks();
            this.syncToForm();

            const blockType = registry.get(type);

            if (blockType && blockType.autoOpenOnAdd()) {
                blockType.open(this.blocks.length - 1, this.blocks, this.ctx);
            }
        },

        initBlocks() {
            const jsonFromAttr = this.app.getAttribute('data-initial-blocks') || '[]';
            this.loadBlocksFromJson(jsonFromAttr);

            try {
                this.ctx.categoryState.treeData = JSON.parse(this.app.getAttribute('data-category-options') || '[]');
            } catch (e) {
                this.ctx.categoryState.treeData = [];
            }

            registry.get('category_list').buildLabelsMap(
                this.ctx.categoryState.treeData,
                '',
                this.ctx.categoryState.labelsById,
                this.ctx.categoryState.nameById
            );
            this.renderBlocks();
            this.syncToForm();
        },

        saveOpenModal() {
            const all = registry.getAll();

            Object.keys(all).forEach((type) => {
                const blockType = all[type];

                if (blockType.isModalOpen()) {
                    blockType.save(this.blocks, this.ctx);
                }
            });
        },

        bindSidebarEvents() {
            const self = this;

            domUtils.delegate(this.app, 'click', '.llmentor-content-blocks__sidebar-item', function () {
                self.addBlock(this.dataset.type, this.dataset.label);
            });

            domUtils.delegate(this.app, 'dragstart', '.llmentor-content-blocks__sidebar-item', function (e) {
                e.dataTransfer.setData('text/plain', JSON.stringify({
                    type: this.dataset.type,
                    label: this.dataset.label
                }));
                e.dataTransfer.effectAllowed = 'copy';
                self.dropzone.classList.add('llmentor-content-blocks__dropzone--active');
            });

            domUtils.delegate(this.app, 'dragend', '.llmentor-content-blocks__sidebar-item', () => {
                this.dropzone.classList.remove('llmentor-content-blocks__dropzone--active');
            });
        },

        bindBlocksContainerEvents() {
            const blocksContainer = this.blocksContainer;

            blocksContainer.addEventListener('dragover', (e) => {
                const blockEl = e.target.closest('.llmentor-content-blocks__block');

                if (blockEl && !blockEl.classList.contains('is-dragging')) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.dataTransfer.dropEffect = (e.dataTransfer.effectAllowed === 'copy') ? 'copy' : 'move';
                    const dragOver = blocksContainer.querySelector('.llmentor-content-blocks__block.is-drag-over');
                    if (dragOver) dragOver.classList.remove('is-drag-over');
                    blockEl.classList.add('is-drag-over');
                }
            });

            blocksContainer.addEventListener('drop', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.dropzone.classList.remove('llmentor-content-blocks__dropzone--active');
                const dragOver = blocksContainer.querySelector('.llmentor-content-blocks__block.is-drag-over');
                if (dragOver) dragOver.classList.remove('is-drag-over');

                try {
                    const data = JSON.parse(e.dataTransfer.getData('text/plain'));
                    let blockEl = e.target.closest('.llmentor-content-blocks__block');

                    if (blockEl && blockEl.classList.contains('is-dragging')) {
                        const dragging = blockEl;
                        dragging.style.visibility = 'hidden';
                        const underCursor = document.elementFromPoint(e.clientX, e.clientY);
                        dragging.style.visibility = '';
                        blockEl = underCursor ? underCursor.closest('.llmentor-content-blocks__block') : null;
                    }

                    let toIndex = blockEl ? parseInt(blockEl.dataset.index, 10) : this.blocks.length;

                    if (data.type === 'reorder') {
                        const fromIndex = data.index;

                        if (fromIndex !== toIndex) {
                            const toMove = this.blocks.splice(fromIndex, 1)[0];
                            if (fromIndex < toIndex) toIndex--;
                            this.blocks.splice(toIndex, 0, toMove);
                            this.ctx.userHasMadeChanges = true;
                            this.renderBlocks();
                            this.syncToForm();
                        }
                    } else if (data.type && data.label) {
                        const newBlock = { id: `block-${this.blockIdCounter++}`, type: data.type, label: data.label, data: {} };
                        this.blocks.splice(toIndex, 0, newBlock);
                        this.ctx.userHasMadeChanges = true;
                        this.renderBlocks();
                        this.syncToForm();

                        const blockType = registry.get(data.type);

                        if (blockType && blockType.autoOpenOnAdd()) {
                            blockType.open(toIndex, this.blocks, this.ctx);
                        }
                    }
                } catch (err) {}
            });
        },

        bindDropzoneEvents() {
            const dropzone = this.dropzone;

            dropzone.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
            });

            dropzone.addEventListener('dragleave', (e) => {
                if (!dropzone.contains(e.relatedTarget)) {
                    dropzone.classList.remove('llmentor-content-blocks__dropzone--active');
                }
            });

            dropzone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropzone.classList.remove('llmentor-content-blocks__dropzone--active');

                try {
                    const data = JSON.parse(e.dataTransfer.getData('text/plain'));

                    if (data.type === 'reorder') {
                        const fromIndex = data.index;
                        let toIndex = this.blocks.length;
                        if (fromIndex < toIndex) toIndex--;
                        const toMove = this.blocks.splice(fromIndex, 1)[0];
                        this.blocks.splice(toIndex, 0, toMove);
                        this.ctx.userHasMadeChanges = true;
                        this.renderBlocks();
                        this.syncToForm();
                    } else if (data.type && data.label) {
                        this.addBlock(data.type, data.label);
                    }
                } catch (err) {}
            });
        },

        /**
         * The toolbar Save/Generate buttons live outside this component's DOM (Magento
         * renders them into a separate page-actions toolbar), so `document` is the only
         * common ancestor available to intercept their clicks - see README section 6a.
         *
         * Generate reuses Magento_Ui/js/form/form's own public save(redirect, data) method
         * (its documented mechanism for setting one extra field before submit - the exact
         * same thing Magento core's own "Save and Duplicate"-style buttons do) instead of
         * extending Form or Provider to bridge a custom button event.
         */
        bindGlobalEvents() {
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('button.save.primary, button[data-form-role="save"]');

                if (!btn || !this.app || e.target.closest('.modal-popup')) {
                    return;
                }

                this.saveOpenModal();
                this.syncToForm();

                if (btn.classList.contains('llmentor-generate-btn') && this.cachedForm) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.cachedForm.save(true, { llmentor_action: 'generate' });
                }
            }, true);
        },

        bindDataSource() {
            uiRegistry.get('llmentor_template_form.llmentor_template_form', (form) => {
                this.cachedForm = form;
            });

            uiRegistry.get('llmentor_template_form.llmentor_template_form_data_source', (dataSource) => {
                if (!dataSource) return;

                this.cachedDataSource = dataSource;

                const applyBlocksFromDataSource = () => {
                    if (this.dataSourceApplied || this.ctx.userHasMadeChanges) return;

                    this.dataSourceApplied = true;

                    const data = dataSource.get('data');

                    if (data && typeof data.content_blocks === 'string' && data.content_blocks) {
                        this.loadBlocksFromJson(data.content_blocks);
                        this.renderBlocks();
                    }
                };

                applyBlocksFromDataSource();
                // Re-sync now that the data source is cached, so the freshly loaded (or
                // still-empty) blocks are reflected in its data, not just in this component.
                this.syncToForm();
            });
        }
    });
});
