define([
    'MageSuite_Llmentor/js/content-blocks/dom-utils'
], function (domUtils) {
    'use strict';

    function nodeMatchesFilter(node, filter) {
        if (!filter) return true;
        const f = filter.toLowerCase();
        if ((node.label || '').toLowerCase().indexOf(f) >= 0) return true;
        const children = node.optgroup || [];
        return children.some((c) => nodeMatchesFilter(c, filter));
    }

    function render(container, nodes, filter, selectedIds, onChange, depth = 0) {
        container.innerHTML = '';
        if (!nodes || !Array.isArray(nodes)) return;

        function addNodes(parent, list, d) {
            list.forEach((node) => {
                if (filter && !nodeMatchesFilter(node, filter)) return;
                const children = node.optgroup || [];
                const hasChildren = children.length > 0;
                const checked = selectedIds.indexOf(parseInt(node.value, 10)) >= 0;
                const toggleHtml = hasChildren
                    ? '<button type="button" class="llmentor-category-tree-item__toggle" data-expanded="false">&#9660;</button>'
                    : '<span style="width:18px;display:inline-block"></span>';
                const item = domUtils.createElement(`
                    <div class="llmentor-category-tree-item">
                        ${toggleHtml}
                        <input type="checkbox" ${checked ? 'checked' : ''} data-value="${node.value}">
                        <span></span>
                    </div>
                `);
                item.style.paddingLeft = `${d * 16}px`;
                item.querySelector('span:last-child').textContent = node.label || '';
                parent.appendChild(item);
                item.querySelector('input[type="checkbox"]').addEventListener('change', function () {
                    const v = parseInt(this.dataset.value, 10);
                    if (this.checked) {
                        if (selectedIds.indexOf(v) < 0) selectedIds.push(v);
                    } else {
                        const idx = selectedIds.indexOf(v);
                        if (idx >= 0) selectedIds.splice(idx, 1);
                    }
                    onChange();
                });
                if (hasChildren) {
                    const childContainer = document.createElement('div');
                    childContainer.className = 'llmentor-category-tree-item__children';
                    childContainer.style.marginLeft = `${d * 16 + 18}px`;
                    childContainer.style.display = 'none';
                    parent.appendChild(childContainer);
                    const toggle = item.querySelector('.llmentor-category-tree-item__toggle');
                    toggle.addEventListener('click', () => {
                        const exp = childContainer.style.display !== 'none';
                        childContainer.style.display = exp ? 'none' : 'block';
                        toggle.setAttribute('data-expanded', !exp);
                        toggle.textContent = exp ? '▼' : '▲';
                    });
                    addNodes(childContainer, children, d + 1);
                }
            });
        }
        addNodes(container, nodes, 0);
    }

    return {
        nodeMatchesFilter,
        render
    };
});
