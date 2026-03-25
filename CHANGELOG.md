# Changelog

All notable changes to this project will be documented in this file.

## [2.0.0] - 2026-03-25

### Added
- Dynamic language detection via WPML `wpml_active_languages` filter
- WPML database lookup for correct translated URLs (including translated slugs)
- Dry-Run preview mode before applying changes
- Professional admin UI with statistics and detail view
- Dependency check: admin notice when WPML is not active
- Uninstall handler (`uninstall.php`)
- GPL-2.0-or-later license
- GitHub README, WordPress readme.txt, and changelog

### Changed
- Replaced hardcoded language array with dynamic WPML lookup
- Replaced hardcoded language codes in regex with dynamic pattern
- CSS moved from inline to external file (`assets/css/admin.css`)

### Fixed
- Plugin now works on any WPML site regardless of configured languages

## [1.0.0] - 2025-01-01

### Added
- Initial release with basic language prefix replacement
