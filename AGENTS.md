# MageSuite_Llmentor

## Overview

- Module: `MageSuite_Llmentor`
- Namespace: `MageSuite\Llmentor`
- Package: `creativestyle/magesuite-llmentor`
- GitLab repo: `magesuite/llmentor`
- Project: reusable MageSuite module, introduced for iPet (IPET-3661)
- Depends on:
  - `Magento_Catalog`: product and category collections, URLs (the only sequenced module)
  - `Magento_Store`, `Magento_Backend`, `Magento_Ui`, `Magento_UrlRewrite` (`addUrlRewrite()` / `joinUrlRewrite()`), not declared
- Admin config: MageSuite tab, section `llmentor` (default scope only); templates under Catalog > LLMentor > Configuration (`llmentor/template/index`)
- ACL: `MageSuite_Llmentor::template` (menu, config section and all admin controllers)
- Config reader: `Helper/Configuration.php`
- README.md: long developer guide (admin JS architecture, how to add a block type); partly outdated, see Known inaccuracies

## Summary

Serves an `llms.txt` file per store view for LLM crawlers, as plain text generated from a per-store template of content blocks (free-text paragraphs, product lists by SKU/category conditions, category lists) configured in a drag-and-drop admin builder. Content is generated asynchronously by cron or CLI into a database table and served from there, never computed on request, so bot traffic does not hit the catalog. Product and category blocks can render as URLs, `SKU - name` / name lines, or custom text with `{{product.*}}` / `{{category.*}}` placeholders.

## Features

### 1. `/llms.txt` endpoint (IPET-3661)

- Entry: `Controller/Router.php` in `RouterList` (`etc/frontend/di.xml`, sortOrder 25) matches path `llms.txt` → `Controller/Index/Index.php`; layout `view/frontend/layout/llmentor_index_index.xml` with page layout `llmentor` (bare `root` container), block `Block/Data.php` + `ViewModel/Content.php`; result page uses the virtual type `llmentorResultPage` with root template `llmentor.phtml` (no HTML shell) (`etc/di.xml`)
- Config: `llmentor/general/enabled` (store scope read), default `0`
- DB: reads `llmentor_template_content.content` joined to an active `llmentor_template` of the same store (`ResourceModel/TemplateContent::getContentForStore()`)
- Logic:
  - disabled module: the router does not match, so the request ends in the normal 404
  - store lookup takes the store's own row, else the row of store 0; `Service/ContentResolver.php` then falls back to the default store view
  - no content: empty 404 with `text/plain`; otherwise the page is served as `text/plain`
  - content is served whatever its status (no status filter), so the previous text stays online while new content is queued or outdated
- Gotchas:
  - the response is a full page and goes through FPC/Varnish; `Block/Data.php` carries the `llmentor_template` tag and saving `TemplateContent` cleans it
  - the standard route `llmentor` (`etc/frontend/routes.xml`) also exposes the same controller at `/llmentor/index/index`; it returns 404 only through the view model's enabled check
  - a physical `pub/llms.txt` would be served by the web server and shadow the module

### 2. Templates and the admin block builder

- Entry: `Controller/Adminhtml/Template/Index.php` (page with store switcher and UI form `view/adminhtml/ui_component/llmentor_template_form.xml`, data from `Model/Template/DataProvider.php`), `Save.php` (POST), `Status.php` (JSON status), `Preview.php` (POST, product/category block preview), `ProductSearch.php` (JSON product picker by `q`/`skus`/`ids`, `Model/Product/SearchProvider.php`)
- DB: `llmentor_template` (one per store, unique `store_id`, FK to `store` with cascade; `content_blocks` JSON; `is_active`)
- Logic:
  - the store switcher selects the template; store 0 = default template used as fallback
  - the builder (`Block/Adminhtml/Template/Edit/ContentBlocksConstructor.php`, `view/adminhtml/web/js/content-blocks-constructor.js` and `content-blocks/**`) writes the block JSON into the hidden `content_blocks` field of the form's data provider
  - Save → `Service/TemplateSaveService.php` saves and marks existing content `outdated`; Generate (`llmentor_action=generate`) additionally sets it to `waiting`
  - each block carries its own `store_id`; the template's store is used only when a block has none
- Gotchas:
  - the constructor markup sits in a UI `htmlContent` that is inserted after page load, so the template calls `require('mage/apply/main').apply()` itself; removing it silently stops the builder
  - the form's registry path is `llmentor_template_form.llmentor_template_form`; the JS writes to the flat `data.content_blocks` path

### 3. Block generators

- Entry: `Model/BlockGeneratorRegistry.php`, generators registered in `etc/di.xml`: `paragraph` (`Block/Generator/Paragraph.php`), `product_list` (`ProductList.php`), `category_list` (`CategoryList.php`), all implementing `Api/BlockGeneratorInterface::execute(array $data): string`
- Logic:
  - `product_list`: conditions `sku` (comma list) and `category` (IDs) joined with `any` (union) or `all` (intersection); only enabled products visible somewhere
  - `category_list`: explicit `category_ids` or `all`/`all_categories`; active categories below the root categories
  - output `type`: `links` (URL per line, label fallback), `block` (template with `{{product.id|name|sku|url|categories|short_description|created_at|updated_at}}` or `{{category.name|url|id|description|updated_at}}`, HTML stripped), otherwise `SKU - name` / category name; optional `header` line
  - store 0 or missing store is replaced by the lowest store ID (`Model/DefaultStoreIdResolver.php`), because URLs built in store 0 become admin URLs
- Gotchas:
  - a new block type needs a generator + `di.xml` item and a JS block type registered in `content-blocks-constructor.js`, plus modal markup and a sidebar entry (README section 6b)
  - unknown block types are skipped silently during generation
  - category IDs from the admin tree (`entity_id`) are filtered against the category link field (`Model/CategoryLinkFieldProvider.php`), which is `row_id` on Adobe Commerce

### 4. Content generation: queue cron, regenerate cron, CLI

- Entry: `Cron/GenerateContent.php` (job `llmentor_generate_content`), `Cron/RegenerateAllContent.php` (job `llmentor_regenerate_all_content`) → `Service/RegenerateContentService.php`; CLI `llmentor:content:generate <store_id>` (`Console/Command/GenerateContent.php`, factories, frontend area emulated); all run `Service/ContentGeneratorService.php`
- Config: `llmentor/cron/enabled` (`1`), `llmentor/cron/schedule` (`*/5 * * * *`); `llmentor/cron_regenerate/enabled` (`1`), `llmentor/cron_regenerate/schedule` (`0 */6 * * *`)
- DB: `llmentor_template_content` (`content`, `status` `waiting|processing|updated|outdated`, FKs with cascade to template and store)
- Logic:
  - queue cron: one `waiting` record per run, oldest `updated_at` first (`Model/TemplateContent/PendingTemplateResolver.php`); records of missing/inactive templates are set `outdated` (up to 20 inspected)
  - regenerate cron and CLI: generate synchronously for every active template / the given store
  - generation: status `processing`, blocks rendered with store emulation switched only when the block store changes, joined by a blank line, then saved as `updated`; on an exception the record becomes `outdated` and the error is logged
- Gotchas:
  - a fatal error or killed process leaves the record in `processing`; nothing picks it up again until the regenerate cron or a new Save/Generate
  - the schedules are read through `config_path`, so changes need no deploy

## Known inaccuracies

- IPET-3661 specifies a different design (one master text template in Stores > Configuration with `{{total_products}}`/`{{total_brands}}`/`{{total_categories}}` counters, per-language paths); the module implements block templates per store instead
- README: names `App\Router` (actual `Controller/Router.php`) and a `ContentBlocksViewModel` that does not exist; claims a frontend ProductSearch endpoint (admin only) and a status filter in `ContentResolver` (none); does not mention the regenerate cron
- `ContentBlocksConstructor::_prepareLayout()` passes a `view_model` to its children, but layout never sets one; the templates use the global `$escaper`
- `TemplateInterface` / `Model/Template.php` expose `name`, but `llmentor_template` has no `name` column
- `view/adminhtml/layout/llmentor_template_status.xml` is empty (the `Status` controller returns JSON)
- `etc/db_schema_whitelist.json` is missing; the db_schema comment on `status` lists only three of the four statuses
- no `i18n/` CSV, although admin strings use `__()`

## Tests

- `Test/Integration/Controller/Index/IndexTest.php`: plain-text output, 404 when disabled, inactive template not served
- `Test/Integration/Controller/Adminhtml/Template/SaveTest.php`: save per store, Generate queues, plain Save does not, existing content marked outdated
- `Test/Integration/Model/TemplateContent/PendingTemplateResolverTest.php`: inactive template skipped
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-llmentor/Test/Integration/` (run as in `mgs-cli`)
- Not covered: block generators, `ContentGeneratorService`, crons, CLI, admin JS
