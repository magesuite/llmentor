define([
    'MageSuite_Llmentor/js/content-blocks/abstract-block-type',
    'MageSuite_Llmentor/js/content-blocks/modal-helper'
], function (AbstractBlockType, modalHelper) {
    'use strict';

    const SELECTORS = {
        modal: '#llmentor-paragraph-modal',
        textarea: '#llmentor-paragraph-textarea'
    };

    return AbstractBlockType.extend({
        modalOpen: false,

        getType() {
            return 'paragraph';
        },

        getLabel() {
            return 'Paragraph';
        },

        getPreviewText(data) {
            const content = data && data.content;
            if (!content || typeof content !== 'string') return '';
            const text = content.replace(/\s+/g, ' ').trim();
            const maxLength = 80;
            return text.length > maxLength ? `${text.substring(0, maxLength)}...` : text;
        },

        getEditLabel(data) {
            return (data && data.content) ? 'Edit' : 'Configure';
        },

        autoOpenOnAdd() {
            return true;
        },

        isModalOpen() {
            return this.modalOpen;
        },

        open(index, blocks, ctx) {
            ctx.editingBlockIndex = index;
            const block = blocks[index];
            document.querySelector(SELECTORS.textarea).value = (block.data && block.data.content) || '';
            modalHelper.open(SELECTORS.modal);
            document.querySelector(SELECTORS.textarea).focus();
        },

        close(ctx) {
            ctx.editingBlockIndex = -1;
            modalHelper.close(SELECTORS.modal);
        },

        save(blocks, ctx) {
            if (ctx.editingBlockIndex < 0) return;
            const content = document.querySelector(SELECTORS.textarea).value.trim();
            if (!blocks[ctx.editingBlockIndex].data) {
                blocks[ctx.editingBlockIndex].data = {};
            }
            blocks[ctx.editingBlockIndex].data.content = content;
            ctx.userHasMadeChanges = true;
            this.close(ctx);
            ctx.renderBlocks();
            ctx.syncToForm();
        },

        init(ctx) {
            modalHelper.init(SELECTORS.modal, {
                type: 'popup',
                responsive: true,
                innerScroll: true,
                title: 'Edit paragraph',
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
        }
    });
});
