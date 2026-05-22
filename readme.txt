===  Baza Simple XLSX Importer ===
Contributors:      udaemon, navrocky
Tags:              import, xlsx, csv, posts, meta
Requires at least: 6.0
Tested up to:      6.7
Requires PHP:      8.0
Stable tag:        1.3.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Universal XLSX / CSV importer for any post type and custom meta fields.

== Description ==

**Baza Simple XLSX Importer** lets you bulk-import posts of any public post type from an XLSX or CSV file, mapping spreadsheet columns directly to post fields and custom meta.

= Key features =

* Supports XLSX, XLS and CSV files.
* Works with any registered public post type.
* Map spreadsheet columns to post fields (title, content, excerpt, slug, date, status, author, menu order) or any custom meta key.
* Drag-and-drop meta keys from the sidebar into the field mapping.
* Duplicate detection — match rows to existing posts by a chosen meta key and update instead of insert.
* Offset / Limit / Chunk controls for large imports.
* Test mode — imports a single row so you can verify field mapping before a full run.
* Server-side file cache — the uploaded file is remembered across page loads (3-hour TTL).
* Type casting per field: text, int, float, date, raw.

= Requirements =

* PHP 8.0 or higher
* The **ZipArchive** PHP extension (required for XLSX parsing)

== Installation ==

1. Upload the `xlsx-importer` folder to `/wp-content/plugins/`.
2. Make sure the `vendor/` directory is present (run `composer install --no-dev` inside the plugin folder if needed).
3. Activate the plugin through the **Plugins** menu in WordPress.
4. Navigate to **Baza XLSX Import** in the admin sidebar.

== Frequently Asked Questions ==

= Which file formats are supported? =

XLSX, XLS and CSV. The format is auto-detected from the file extension when you select a file.

= What is "Chunk" mode? =

Chunk lets you import a fixed number of rows per run. After each run the plugin shows the next offset value, so you can paste it into the Offset field and continue from where you left off.

= Will it overwrite existing posts? =

Only if you configure Duplicate Detection. Set the "Excel column" to the column that contains a unique identifier and the "Meta key" to the corresponding meta field. If a match is found the post is updated; otherwise a new post is inserted.

= Where is the import log? =

Logs are written to `wp-content/uploads/xlsx-importer-tmp/import.log`, which is protected from public access by an `.htaccess` rule.

== Screenshots ==

1. Main import form with file picker and field mapping.
2. Right-hand sidebar showing post fields and custom meta keys.

== Changelog ==

= 1.3.0 =
* Added server-side file caching (uploaded file survives page reloads).
* Added Offset / Limit / Chunk / Test import controls.
* Added Default Post Status selector.
* Added drag-and-drop from meta keys sidebar to mapping fields.
* Added post-field mapping (post_title, post_content, post_date, etc.).
* Security: nonce on file-cache clear action; MIME-type validation on upload.
* Log file moved to protected directory.
* Full i18n support (text domain: baza-xlsx-importer).

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.3.0 =
Significant feature update. No database changes; safe to upgrade.
