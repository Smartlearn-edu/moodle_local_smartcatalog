# Changelog

All notable changes to `local_smartcatalog` will be documented in this file.

## v1.0.0 (2026-12-27)

- Initial public release for the Moodle Plugins Directory.
- E-Commerce Storefront mode with instant AJAX search, extended search (descriptions & tags), sorting (Newest, Popular, A-Z, Z-A), hide enrolled toggle, teacher filter, cascading subcategories, and custom course field sidebar filters.
- Storefront UX enhancements: Load More pagination, live results count, removable active filter chips with Clear All, skeleton loading placeholders, and singular/plural student & activity labels.
- Guided Wizard mode with step-by-step category navigation, breadcrumbs, and hover category tree popovers.
- Automatic Light/Dark mode support and responsive layout polish across Moodle 4.2–5.x themes.
- Bulk-optimized external API (`\core_external\external_api`) with zero N+1 queries and `readonlysession` support.
- Full access control respecting `local/smartcatalog:view`, `$CFG->forcelogin`, `$CFG->forceloginforprofiles`, and hidden category/course visibility.
- Optional `tool_muprog` programs integration.
- Privacy API (`null_provider`) implementation, expanded PHPUnit test coverage, and translations for 15 languages.
