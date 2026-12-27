# Changelog

All notable changes to `local_smartcatalog` will be documented in this file.

## v1.0.0 (2026-12-27)

- Initial public release for the Moodle Plugins Directory.
- E-Commerce Storefront mode with instant AJAX search, extended search (descriptions & tags), sorting (Newest, Popular, A-Z, Z-A), hide enrolled toggle, teacher filter, cascading subcategories, and custom course field sidebar filters.
- Storefront UX enhancements: Load More pagination, live results count, removable active filter chips with Clear All, skeleton loading placeholders, compact "View Course" button, and singular/plural student & activity labels.
- Clear course price pills for paid enrolment methods (`enrol_fee`, `enrol_paypal`, `enrol_wallet`, etc.) and interactive enrolment method icons with instant hover tooltips (including Trophy enrolment and native Moodle plugin icons).
- Guided Wizard mode with step-by-step category navigation, breadcrumbs, and hover category tree popovers.
- Automatic Light/Dark mode support with high-contrast badges and responsive layout polish across Moodle 4.2–5.2 themes.
- Bulk-optimized external API (`\core_external\external_api`) with zero N+1 queries, `readonlysession` support, and explicit `filelib.php` loading for Moodle 5.2 compatibility.
- Fixed cascading subcategory AJAX race conditions when rapidly switching or clearing categories.
- Full access control respecting `local/smartcatalog:view`, `$CFG->forcelogin`, `$CFG->forceloginforprofiles`, and hidden category/course visibility.
- Optional `tool_muprog` programs integration.
- Privacy API (`null_provider`) implementation, expanded PHPUnit test coverage, and translations for 15 languages.
