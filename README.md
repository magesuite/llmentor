# MageSuite LLMentor – Module Summary

## Purpose

The module provides **content for LLMs (Large Language Models)** as a plain-text file served at **`/llms.txt`**. Content is generated from configurable templates built from blocks (paragraphs, product lists, category lists) and can be used for training, context, or crawling by language models.

---

## Main Components

### 1. `llms.txt` Endpoint (Frontend)

- **Router** (`App\Router`) – intercepts the path `llms.txt` and routes to the Index controller. When the module is disabled (`llmentor/general/enabled`) it does not match, so the request falls through to a **404**.
- **Index Controller** – resolves the content through `ViewModel\Content`; returns it as **text/plain**, or an empty **404** response when no content exists for the store.
- **ContentResolver** – resolves content per store: looks up a record in `llmentor_template_content` for the store with status `updated` or `outdated` linked to an active template. Falls back to the default store (store_id 0 or default store view) if none is found.

### 2. Templates and Content Blocks

- **Table `llmentor_template`** – one template per store (unique `store_id`): name, **content** (JSON array of blocks), `is_active`, timestamps.
- **Table `llmentor_template_content`** – generated content per template/store: `content` (text), **status**: `waiting` | `processing` | `updated` | `outdated`.
- Template **content** is a JSON array of blocks, e.g.:
  - `{ "type": "paragraph|product_list|category_list", "data": { ... } }`
- **ContentBlocksDataBuilder** – parses this JSON into a `ContentBlocksData` object with a list of `BlockData` (type + data + store_id). Each block keeps its **own** `store_id` as configured in the admin form; the template's own store_id is only used as a fallback when a block doesn't carry one at all (e.g. `paragraph` blocks, which have no store concept). `Controller/Adminhtml/Template/Preview.php` (the admin "Preview" button's endpoint) follows the same rule — it only falls back to the request's `store` param when the block's own `data.store_id` isn't set — so a per-block store override is honored identically in both the real generated `/llms.txt` output and its admin preview.

### 3. Block Generators (BlockGeneratorRegistry)

Registered types in `di.xml`:

- **`paragraph`** – returns trimmed `data['content']` (plain text).
- **`product_list`** – product list:
  - Conditions: SKU (comma-separated), category (category IDs), aggregator `any` / `all`.
  - Optional `header`, `type`: `links` (URLs), `block` (template with placeholders), or default (SKU - name).
  - For `block`: `template` field with placeholders replaced via `ProductBlockDataProvider`.
- **`category_list`** – category list:
  - `category_ids` or “all” (`all` / `all_categories`).
  - `type`: `links`, `block` (template), or plain names.
  - For `block`: `CategoryBlockDataProvider`.
- **BlockOutputBuilder** – replaces placeholders in a block template with values from the provider (e.g. `{{name}}`, `{{url}}`).
- **LinksOutputBuilder** – builds product/category URLs via `UrlFinder` and store.
- **DefaultStoreIdResolver** – resolves the smallest non-zero store id (same "pick a real store" convention the admin form uses for `getDefaultBlockStoreId()`). `ProductList` and `CategoryList` fall back to it whenever a block's `store_id` is `0`/missing, so a product or category URL is **never** built under store scope 0 — which is what Magento otherwise resolves to an admin backend URL (`/admin/catalog/product/view/...`) instead of a real storefront link.

### 4. Content Generation

- **ContentGeneratorService** – for a given `TemplateContentData`: builds `ContentBlocksData` from the template JSON, sets status to `processing`, runs each block’s generator from the registry, joins results with `\n\n`, then saves content and sets status to `updated`. Store emulation is only switched when consecutive blocks target different stores.
- **TemplateContentStatusService** – creates/updates `llmentor_template_content` records: `createWaitingRecord`, `markProcessing`, `saveGeneratedContent`, `markOutdated`, `markOutdatedForTemplate`. A failed generation is marked **outdated** (and logged) so the record never stays stuck in `processing`.
- On **template save** (`TemplateSaveService.saveFromFormData`), existing generated content for that template is marked **outdated** (still served until new content is generated).

### 5. Queue and Cron

- **PendingTemplateResolver** – picks the oldest `llmentor_template_content` record with status `waiting` (by `updated_at`) whose template exists and is active. A record pointing to a missing or inactive template is logged and set to **outdated**, so it leaves the queue instead of blocking newer waiting records; up to 20 records are inspected per run.
- **Cron** `llmentor_generate_content` – schedule from config `llmentor/cron/schedule` (default `*/5 * * * *`). When `llmentor/cron/enabled` is true, runs `ContentGeneratorService->execute()` for one pending record per run.
- **Console** – `bin/magento llmentor:content:generate <store_id>`: ensures a waiting record for the store’s template, then generates content immediately (no cron wait).

### 6. Admin Panel (LLMentor → Configuration)

- **Menu**: Catalog → LLMentor → Configuration (`llmentor/template/index`), ACL resource `MageSuite_Llmentor::template`.
- **Config**: Stores → Configuration → MageSuite → LLMentor – enable/disable module (controls 404 for `llms.txt`), enable cron, cron expression.
- **Template form** (UI component): store, is_active, **content blocks** (block constructor – `ContentBlocksConstructor`). Buttons: Back, **Save**, **Generate**.
- **Content blocks constructor** – structure is defined in **layout XML** (`llmentor_template_form.xml`): the main block `llmentor_content_blocks_constructor` has a **ViewModel** argument (`ContentBlocksViewModel`, implementing `ArgumentInterface`) for shared data (e.g. `Escaper`). Child blocks (sidebar, paragraph/category/product modals, product picker, block preview) are declared as `<block name="..." template="...">` without an explicit class (default `Magento\Framework\View\Element\Template`). The main block’s `_prepareLayout()` passes the ViewModel to each child so partials use `view_model->getEscaper()` instead of ObjectManager or ad‑hoc data. The main template uses `getChildHtml('sidebar')`, `getChildHtml('paragraph_modal')`, etc., instead of inline `renderPartial` calls. (The remove-block confirmation is no longer a template/block at all — see below.)
- **Save** – saves template via `TemplateSaveService` and marks existing content as outdated.
- **Generate** – same as Save plus `createWaitingRecord` (queues generation; actual generation happens in cron or via CLI).
- **ProductSearch** (admin and frontend) – JSON endpoint to search products by `q`, `skus`, or `ids` (limit 1–100); used when configuring product blocks (e.g. SKU picker).

### 6a. Content Blocks Constructor — Admin JS/CSS Architecture

The drag-and-drop block builder (`view/adminhtml/web/js/content-blocks-constructor.js` and `view/adminhtml/web/js/content-blocks/**`) is a small, dependency-light, class-based JS app — no jQuery (except where Magento's own modal widget requires it), no build step, plain RequireJS/AMD modules using modern ES syntax (`let`/`const`, arrow functions, template literals, ES6 class-style `.extend({...})` methods).

- **Block type interface** (`content-blocks/abstract-block-type.js`) — a `uiClass`-based base class every block type extends: `getType()`, `getLabel()`, `getPreviewText()`, `getEditLabel()`, `isPreviewable()`, `autoOpenOnAdd()`, `isModalOpen()`, `open()`, `save()`, `close()`, `init()`. All three concrete types (`paragraph`, `category-links`, `product-links`) override `autoOpenOnAdd()` to return `true`, so dragging or clicking any block type into the list opens its edit modal immediately, consistently.
- **Adding a new block type is purely additive** — nothing existing needs to be edited, branched on, or forked. See section 6b below for the full step-by-step.
- **Registry** (`content-blocks/block-registry.js`) — `register(blockType)` / `get(type)` / `getAll()`. `content-blocks-constructor.js` registers the three concrete types at module load and drives everything (rendering the block list, dispatching edit/save/preview) purely through `registry.get(block.type).<method>(...)` — no hardcoded `if (type === 'paragraph') ...` branching anywhere.
- **The constructor itself is a `uiClass`** (`content-blocks-constructor.js`), not a closure of private functions — same pattern as the block types. Every piece of behavior (`renderBlocks`, `addBlock`, `syncToForm`, `fetchContentStatus`, drag/drop wiring split into `bindSidebarEvents`/`bindBlocksContainerEvents`/`bindDropzoneEvents`/`bindGlobalEvents`/`bindDataSource`, …) is a prototype method, so any part of it can be overridden by extending the class through a standard RequireJS mixin (`return function (Target) { return Target.extend({ renderBlocks() { this._super(); /* … */ } }); };`, registered against `MageSuite_Llmentor/js/content-blocks-constructor` in a `requirejs-config.js`) — no need to fork or copy the whole file to change one part of it. The module still initializes via `text/x-magento-init` (see below): `mage/apply/main.js` calls whatever it's given as a plain function, and a `uiClass` constructor works fine called that way (it's the documented "usable without `new`" behavior of `Magento_Ui/js/lib/core/class`) — `initialize(config)` is the actual entry point, resolving the app root itself and calling `start(app)`.
- **Save/Generate wiring touches no Magento core component.** There used to be a `Magento_Ui/js/form/form` mixin and a `Magento_Ui/js/form/provider` mixin whose only job was pushing the JS app's `content_blocks` payload into the form's data before submit, and bridging the Generate button's custom `mage-init` event into a form submit. Both are gone — `content-blocks-constructor.js` resolves the form's own `Provider` and `Form` components via `uiRegistry` (`bindDataSource()`) and talks to their already-public API directly instead. **The `Form` component's registry path is `llmentor_template_form.llmentor_template_form`** (the namespace, doubled) — confirmed empirically via the live page's `data-bind="scope: '...'"` attribute on the form's root `<div>`, not by deriving it from Magento's generic node-naming code, which (plausibly due to this form declaring its own `namespace` explicitly in its `js_config`, matching its own layout `name`) predicts the bare single-segment name instead and is wrong for this specific form. If this mechanism ever needs touching again, verify the path live (`document.querySelector('[data-bind*="scope:"]').getAttribute('data-bind')` on the form's outer `<div>`, or `require(['uiRegistry'], r => r.get('<guess>', console.log))` in the browser console) rather than trusting the generic derivation:
  - `syncToForm()` (called on every block add/edit/remove/reorder, not just at submit time) writes straight into the `Provider`'s own data via `setDataSourceValue('content_blocks', payload)`, which does `dataSource.set('data.' + field, value)` — a **flat** path, matching `Magento_Ui/js/form/form`'s own `setAdditionalData()` and matching the shape `Model/Template/DataProvider.php`'s row actually ends up in on the JS side (`data.content_blocks`, `data.store_id`, … all top-level — there is no `data.<rowKey>.*` nesting to unwrap, despite that being a very easy assumption to make by analogy with other Magento admin grids). Verify with `dataSource.get('data')` in the console if this ever needs re-deriving — an early version of this method nested one level too deep (`data.<firstObjectKey>.content_blocks`), which silently corrupted an unrelated scalar field and left the real `content_blocks` untouched, so Save/Generate stopped persisting edits without any error anywhere.
  - The Generate button (`Block/Adminhtml/Template/Edit/GenerateButton.php`) no longer has any `data-mage-init` at all; a plain click handler (in the same capture-phase listener that already flushes an open block-edit modal before any Save/Generate click — see `bindGlobalEvents()`) calls the `Form` component's own public `save(redirect, data)` method: `this.cachedForm.save(true, { llmentor_action: 'generate' })`. `save(redirect, data)` is Magento core's documented mechanism for validating, setting one extra field, and submitting in one call — it's the same method Magento's own "Save and Duplicate"-style buttons use, just invoked directly instead of routed through a custom event a mixin has to catch.
- **Concrete block types** (`content-blocks/block-types/`):
  - `paragraph-block-type.js` — plain textarea, matches `Block\Generator\Paragraph`'s `data.content` contract.
  - `category-links-block-type.js` — category selection (all-categories toggle or explicit tree picker), matches `Block\Generator\CategoryList`.
  - `product-links-block-type.js` — SKU/category conditions UI (any/all aggregator) plus an inline product picker, matches `Block\Generator\ProductList`. Also owns the "choose products" picker modal.
- **Shared helpers** (used by 2+ block types, extracted to avoid drift):
  - `content-blocks/category-tree.js` — recursive category tree rendering (expand/collapse, checkbox selection, filter) shared by the category-links block and the product-links condition rows.
  - `content-blocks/store-select.js` — populates a block's per-store `<select>` (hidden/locked to the template's store when editing a specific store view; free choice, defaulting to the template's configured default, when editing Default Config).
  - `content-blocks/dom-utils.js` — `createElement(html)` (build a DOM node from an HTML string, replacing jQuery's `$('<div>...</div>')`), `delegate(root, eventType, selector, handler)` (event delegation via native `Element.closest()` + `handler.call(target, e)`, replacing jQuery's `$(el).on('click', selector, fn)`), and `debounce(fn, wait)` (used by the category-tree search inputs — both the category-links block's own search and the per-condition category search in product-links — so typing doesn't trigger a full recursive tree re-render on every keystroke; matches the same 300ms delay already used by the product picker's search).
  - `content-blocks/modal-helper.js` — thin wrapper around `Magento_Ui/js/modal/modal` and `.../confirm`. This is the **only** file in the module that still touches jQuery, since Magento's modal component is itself a jQuery widget with no vanilla alternative; every other file is jQuery-free.
- **Modals** — all six (paragraph, category, product, product picker, block preview, remove-confirmation) use native `Magento_Ui/js/modal`, not a hand-rolled overlay. This gives Escape-to-close, click-outside-to-close, and focus handling for free, and matches the rest of admin visually. The remove-confirmation modal in particular has no dedicated template or JS at all anymore — it's a single `modalHelper.confirm({...})` call.
- **Styling** — `view/adminhtml/web/css/source/_module.less`, auto-included into the admin theme's compiled stylesheet via Magento's `@magento_import 'source/_module.less'` convention (no `<css src>` layout declaration needed). Colors reference the admin theme's own LESS variables (`@color-phoenix`, `@color-brown-darker`, etc. from `theme-adminhtml-backend`) instead of hardcoded hex, so the module's look stays in sync with the rest of admin.
- **Initialization** (`content-blocks-constructor.phtml`, last lines) — the constructor's `text/x-magento-init` block is followed by a second, plain `<script>require('mage/apply/main').apply();</script>` call. This is required, not decorative: `content_blocks_constructor_container` is a UI-component `htmlContent` block, and Magento's own `Magento_Ui/js/form/components/html` renders its markup through a Knockout `html` binding — which (per `ko.utils.setHtml`) delegates to jQuery's `.html()` when jQuery is present, as it always is in admin. That insertion happens well *after* the page's initial `domReady`, i.e. after Magento's one-time `text/x-magento-init` DOM scan has already run — so without the explicit `apply()` call, the constructor's `text/x-magento-init` block would sit in the DOM forever, never processed, and the whole JS app would silently never run (no console error, since nothing ever throws — `init()` just never gets called). `apply()` re-scans the current document and safely reprocesses it (each `text/x-magento-init` node is removed once read, so this never double-inits page-load content). The same pattern already exists elsewhere in this codebase for the identical `htmlContent` timing problem — see `magesuite-file-attachments`'s `assign_file_attachments.phtml` and `magesuite-navigation`'s `assign_featured_products.phtml` — both carry the same `<!-- @todo remove when "UI components" will support such initialization -->` comment, kept here too since it's a known, still-open framework gap rather than a one-off hack.

### 6b. Adding a New Block Type — Step by Step

Every step below is additive — a new file, or one new line copied from an existing example. Nothing existing needs to be edited, branched on, or forked. Using a `knowledge_hub` block type as a running example:

1. **PHP generator** — add `Block/Generator/KnowledgeHub.php` implementing `\MageSuite\Llmentor\Api\BlockGeneratorInterface`'s single method, `execute(array $data): string`. Copy `Block/Generator/Paragraph.php` as a minimal starting point (`CategoryList.php`/`ProductList.php` are better references if the new type needs to query catalog data and build URLs — reuse `LinksOutputBuilder`/`BlockOutputBuilder`/`DefaultStoreIdResolver` rather than duplicating that logic).
2. **Register the generator** — add one `<item>` to `etc/di.xml`'s `BlockGeneratorRegistry` arguments:
   ```xml
   <item name="knowledge_hub" xsi:type="object">MageSuite\Llmentor\Block\Generator\KnowledgeHub</item>
   ```
   The `name` here (`knowledge_hub`) is the block `type` string used everywhere else below — keep it identical in every step.
3. **JS block type class** — add `view/adminhtml/web/js/content-blocks/block-types/knowledge-hub-block-type.js`, a `uiClass` extending `content-blocks/abstract-block-type.js` (copy `paragraph-block-type.js` for the simplest shape; copy `category-links-block-type.js` if it needs a category tree). Implement at minimum: `getType()` (return `'knowledge_hub'`, matching step 2), `getLabel()`, `getPreviewText(data, ctx)`, `getEditLabel(data)`, `open(index, blocks, ctx)`, `save(blocks, ctx)`, `close(ctx)`, `init(ctx)` (wires up `modalHelper.init(...)` for its modal — see `content-blocks/modal-helper.js`). `data` written in `save()` must match exactly what the PHP generator's `execute(array $data)` from step 1 expects.
4. **Register the JS class** — in `content-blocks-constructor.js`, add one import to the `define([...])` list and one line where the existing three are registered:
   ```js
   registry.register(new KnowledgeHubBlockType());
   ```
   This is the only place `content-blocks-constructor.js` itself gets touched, and only by addition — `registry.get(block.type).<method>(...)` already dispatches to it generically, no `if`/`switch` to extend.
5. **Modal markup** (skip if the type needs no configuration UI) — add a `.phtml` for the modal body (copy `paragraph-modal.phtml` for a minimal example), declare it as a child block inside `content_blocks_constructor_container` in `llmentor_template_form.xml`:
   ```xml
   <block name="knowledge_hub_modal" template="MageSuite_Llmentor::template/content-blocks/knowledge-hub-modal.phtml"/>
   ```
   and render it in `content-blocks-constructor.phtml` next to the other `getChildHtml(...)` calls:
   ```php
   <?= $block->getChildHtml('knowledge_hub_modal') ?>
   ```
6. **Sidebar entry** — add one `<div class="llmentor-content-blocks__sidebar-item" data-type="knowledge_hub" data-label="...">` block to `sidebar.phtml`, copied from one of the existing three, so the new type is draggable/clickable from the "Add block" palette.

That's the full surface area. Verify by: adding the new block type in the admin UI, saving, confirming `llmentor_template.content_blocks` contains the expected JSON shape, then running `bin/magento llmentor:content:generate <store_id>` and checking `/llms.txt` for the expected output.

### 7. Cache Invalidation

`TemplateContent` implements `IdentityInterface` and carries the `llmentor_template` cache tag, so saving generated content purges the cached `llms.txt` page (built-in FPC and Varnish).

---

## Data Flow (Summary)

1. Admin defines a template per store: enables it and configures blocks (paragraph, product_list, category_list) in JSON.
2. Saving the template marks existing generated content as **outdated**; new content can be queued via “Generate” or generated immediately via CLI.
3. Cron (or CLI) picks a `waiting` record, generates content block by block, and saves it in `llmentor_template_content` with status `updated`.
4. A request to `GET /llms.txt` uses **ContentResolver** to load content for the current store (or fallback) from a record with status `updated` or `outdated` linked to an active template, and returns it as text/plain.

---

## One-Line Summary

**LLMentor** lets you define templates (paragraph, product list, and category list blocks with conditions and optional block templates), generate plain-text content from them, and serve it at `/llms.txt` for LLMs, with multi-store support, content status lifecycle (waiting / processing / updated / outdated), cron, and CLI command.
