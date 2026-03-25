=== WPML Avada Button Link Fixer ===
Contributors: aimitsk
Tags: wpml, avada, fusion-builder, translation, button-links, multilingual
Requires at least: 5.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically fixes Avada Fusion Builder button links in WPML-translated pages – resolves correct translated URLs including translated slugs.

== Description ==

When using Avada Fusion Builder with WPML, button links in translated pages often still point to the original (default language) URL. Simply adding a language prefix doesn't work because WPML translates slugs too.

This plugin:

* Scans all translated pages for Fusion Builder button links
* Queries WPML to find the correct translated URL (including translated slugs)
* Replaces incorrect links with the proper translated URLs
* Supports Dry-Run mode to preview changes before applying

Languages are loaded dynamically from your WPML configuration.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Tools > Button Link Fixer

== Frequently Asked Questions ==

= Does it work with other page builders? =

Currently only Avada Fusion Builder `link="..."` attributes are supported.

= Is it reversible? =

The plugin modifies post_content directly. Always create a database backup before running Live mode.

= What languages are supported? =

All languages configured in your WPML installation are supported automatically.

== Screenshots ==

1. Admin page with language selection and Dry-Run/Live buttons
2. Dry-Run results showing detected link changes
3. Live run results with statistics

== Changelog ==

= 2.0.0 =
* Dynamic language detection from WPML
* WPML database lookup for correct translated URLs (including translated slugs)
* Dry-Run preview mode
* Professional admin UI with statistics
* Dependency check for WPML
* CSS extracted to separate file

= 1.0.0 =
* Initial release with basic language prefix replacement
