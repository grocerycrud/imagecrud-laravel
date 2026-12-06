# AGENTS.md

Guidance for AI coding agents (and humans) working on this repository.

## What this repository is

`grocerycrud/imagecrud-laravel`: the **standalone** Composer package of Image CRUD for Laravel. It is public on GitHub and Packagist.

Keep it standalone:

- No demo application, example controllers, sample uploads or SQL dumps here.
- No tests in this repository: they live in a separate folder/project outside it.
- Do not commit `vendor/`, `composer.lock` or any Laravel skeleton files.

## Supported versions

- PHP `^8.2` with `ext-gd`
- Laravel `^12.0|^13.0` (the `illuminate/*` components in `composer.json`)

When a new Laravel major comes out, add it to every `illuminate/*` constraint, and drop majors that no longer get security fixes.

## Layout

| Path | What it is |
| --- | --- |
| `src/ImageCrud/Core/ImageCrud.php` | The public API (`set_table()`, `render()`...) and all operations. |
| `src/ImageCrud/ImageCrudServiceProvider.php` | Auto-discovered provider: config, `imagecrud::` views, publish tags. |
| `src/ImageCrud/Library/ImageMoo.php` | Third-party GD image library (resize, crop, save). |
| `Resources/config/imagecrud.php` | Default config, merged as `imagecrud.*`. |
| `Resources/views/list.blade.php` | The gallery page (HTML + JavaScript). |
| `Resources/views/photos.blade.php` | The photos list, also returned alone for `ajax_list`. |
| `Resources/languages/*.php` | Language files (`$lang['key'] = '...'`). |
| `assets/image_crud/` | Vendored JS/CSS, published to `public/assets/image_crud` (`--tag=imagecrud-assets`). |

## How it works

- The gallery lives at a base URI (from `set_base_url()`, else the static part of the current route's URI, else the first two URL segments). Operations are URI segments below it: `ajax_list`, `upload_file`, `delete_file/{id}`, `ordering`, `insert_title`. With a relation field they sit below the relation id: `{base}/{relation}/...`.
- `render()` returns `['output', 'js_files', 'css_files']` for the gallery page. Every other operation throws an `HttpResponseException` carrying its response, so existing controllers need no change. Never use `echo`/`die()`/`exit`.
- The public method names are snake_case and must stay backwards compatible.

## Security rules (do not regress)

- Every state-changing operation is **POST only** (GET returns 405) and relies on Laravel's CSRF middleware; the JS sends `X-CSRF-TOKEN`.
- Every query for an existing photo goes through `scoped_query()`, so changes stay inside the current relation's gallery.
- File names from the database go through `safe_file_name()` (basename) before any filesystem call.
- Uploads: type detected from content with `getimagesize()` (GIF/JPEG/PNG only), extension chosen by the server, size and pixel limits from config, random file name, then re-encoded by ImageMoo (strips EXIF and appended payloads).
- Views: escape everything. `{{ }}` in HTML, `@json` for values in JavaScript, `.text()` not `.html()` in jQuery. ColorBox renders titles as HTML, so its `title` option escapes them.
- Language names are validated (`/^[a-z][a-z\-]*$/` and file must exist) before `include`.
- Authorization of who may manage a gallery is the host application's job (middleware/policies); the README says so.

## Checks before finishing a change

```bash
for f in $(git ls-files '*.php'); do php -l "$f"; done
composer validate --strict
```

For behaviour checks, install the package by path into a throwaway Laravel app **outside this repository** (or in the separate test project).

## Change history

### 1.0.0 (2026-12) — Laravel 12/13 and PHP 8.2+ modernization and security update

Compatibility:
- `composer.json`: PHP `^8.2`, `ext-gd`, `illuminate/*` `^12.0|^13.0`, PSR-4 autoload, Laravel package auto-discovery.
- New `ImageCrudServiceProvider` with publish tags `imagecrud-config`, `imagecrud-assets`, `imagecrud-views`.
- Config moved into the package (`Resources/config/imagecrud.php`) with new options: `assets_path`, `max_file_size`, `max_pixels`, `max_width`, `max_height`, `thumbnail_width`, `thumbnail_height`.
- `ImageCrud` rewritten with typed properties/methods; `echo`/`die()` replaced by Laravel responses; route-based base URI detection and `set_base_url()`; `set_primary_key_field()` now chainable.
- `ImageMoo`: PHP 8 fixes — GD images are `GdImage` objects (the old `is_resource()` checks made every thumbnail/resize fail), removed `ereg_replace`/`dl()`/`log_message`, removed `imagedestroy()` (deprecated in PHP 8.5), integer casts for GD coordinates.
- PHP view replaced by Blade views (`imagecrud::list`, `imagecrud::photos`); the uploader was being created twice (`window.onload` + ready) — fixed; JS handlers are delegated so they survive list reloads.
- Removed helpers `base_url()`, `site_url()`, `form_open()`, `form_close()` in the `ImageCrud\Core` namespace (use Laravel's `asset()`/`url()`).
- New photos get an empty title when a title field is set (NOT NULL title columns made uploads fail under MySQL strict mode); if the insert fails, the uploaded files are removed and the uploader gets a JSON error.

Security fixes:
- Removed `ImageUploadHandler` (old blueprint upload script): `_method=DELETE` let anyone delete any file in the upload folder, its `redirect` parameter was an open redirect, and it accepted raw PUT bodies and client-supplied names/sizes/types via `X-File-*` headers.
- Delete was a GET link (CSRF-able, prefetchable); all changes are now POST with CSRF tokens.
- Stored XSS: photo titles were printed unescaped in the textarea and in ColorBox; language strings and URLs were printed raw in JavaScript.
- Upload type was checked by file name only; now by content, with size/pixel limits (decompression bombs) and re-encoding.
- Delete/ordering/title could touch any row of the table regardless of the gallery's relation; now scoped. Deleting a missing id caused a fatal error; now 404.
- File paths from the database are reduced to a base name before `unlink()`.
- `set_language()` value is validated before being included.

Repository clean-up (standalone package only):
- Removed `development/` (Laravel 4 scaffolding), `Examples/`, `examples_database.sql`, `assets/uploads/` sample photos, `Resources/config/translit_chars.php` (replaced by `Str::slug()`), CodeIgniter-style `index.html`/`.htaccess` guards under `Resources/`.
- New `README.md` (installation, usage, options, security, upgrade notes) and this file.

Known follow-ups (not done):
- The vendored front-end libraries are old: jQuery 1.8.2 and jQuery UI 1.9.0 have published XSS CVEs, ColorBox 1.3.20 depends on `.live()`, Fine Uploader 3.2 is unmaintained. Upgrading them (and the JS that uses them) is the next security step.
- Unused vendored files in `assets/image_crud` (`fileuploader.js`, `jquery.fileupload.js`, `css/file_upload/`, unminified `fineuploader-3.2.js`) could be removed.
- Tests live in the separate test project.
