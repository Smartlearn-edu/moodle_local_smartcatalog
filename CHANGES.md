# Changelog

All notable changes to `local_smartcatalog` will be documented in this file.

## v1.0.0 (2026-12-07)

- Initial public release for the Moodle Plugins Directory.
- E-Commerce Storefront mode with instant AJAX search, extended search (descriptions & tags), sorting (Newest, Popular, A-Z, Z-A), hide enrolled toggle, teacher filter, cascading subcategories, and custom course field sidebar filters.
- Guided Wizard mode with step-by-step category navigation, breadcrumbs, and hover category tree popovers.
- Bulk-optimized external API (`\core_external\external_api`) with zero N+1 queries and `readonlysession` support.
- Full access control respecting `local/smartcatalog:view`, `$CFG->forcelogin`, `$CFG->forceloginforprofiles`, and hidden category/course visibility.
- Optional `tool_muprog` programs integration.
- Privacy API (`null_provider`) implementation and translations for 15 languages.
