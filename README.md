# Smart Course Catalog for Moodle (`local_smartcatalog`)

A modern, high-performance, responsive course catalog plugin for Moodle. It replaces the default Moodle course list with a rich, interactive catalog featuring instant AJAX filtering, multi-level cascading subcategories, teacher filtering, custom course fields integration, and dual display modes (E-Commerce Storefront and Guided Wizard).

---

## Key Features

- **Instant Real-Time AJAX Filtering:** Fast search, category switching, and custom field filtering without page reloads.
- **Multi-Level Cascading Categories:** Interactive category pills that smoothly cascade through parent categories, subcategories, and sub-subcategories.
- **Dual Display Layout Modes:**
  - **E-Commerce Storefront Mode:** Modern card grid with instant search bar, sorting (Newest, Popular, A-Z, Z-A), hide enrolled courses option, sidebar filters, Load More pagination, live results count, removable active filter chips with Clear All, and skeleton loading placeholders.
  - **Guided Wizard Mode:** Step-by-step interactive stage navigator tailored for schools, K-12, or structured multi-level curricula, with hover category tree previews.
- **Adaptive Light & Dark Mode UI:** Automatically integrates with Moodle Boost/theme light and dark color schemes with responsive mobile layouts.
- **Course Pricing & Enrolment Method Icons:** Displays clear price pills (e.g., `25 $`) for paid enrolment methods (`enrol_fee`, `enrol_paypal`, `enrol_wallet`, etc.) and renders crisp enrolment method icons with instant hover tooltips for Self enrolment, Guest access, Trophy enrolment, and other interactive enrolment plugins.
- **Rich Course Hover Cards:** Instant preview popup displaying course summary, enrolled students count, activity count, last updated date, and learning objectives ("What you'll learn").
- **Smart Course Custom Fields Integration:**
  - Auto-extracts learning skills and objectives from custom fields matching `skill`, `learn`, or `objective` in their shortname.
  - Supports dropdown (`select`), `multivalue`, and `checkbox` custom fields as interactive sidebar filters.
- **Teacher Directory & Filtering:** Filter courses by instructor, view teacher avatars, and inspect teacher profiles.
- **Optional Programs Support:** Automatically integrates with `tool_muprog` when installed, and hides the Programs tab cleanly when it is not present.
- **Full Multi-Language Support:** Compatible with Moodle multi-language filters (`filter_multilang` and `filter_multilang2` with `{mlang}` syntax), with built-in translations for 15 languages.
- **Bulk-Optimized & Defensive Architecture:** Bulk pre-fetches course images, enrolments, activity counts, custom fields, and teachers without N+1 queries.
- **GDPR / Privacy API Compliant:** Implements Moodle's Privacy Subsystem (`null_provider`).

---

## Requirements

- **Moodle:** 4.2 or later (supported on Moodle 4.2–4.5 LTS and 5.0–5.2)
- **PHP:** 8.1 or later
- **Browser:** Any modern standards-compliant browser (Chrome, Firefox, Safari, Edge)

---

## Installation

### Option 1: Via Moodle Plugins Directory (Recommended)
1. Log in as an administrator on your Moodle site.
2. Navigate to **Site administration > Plugins > Install plugins**.
3. Search for **Smart Catalog** (`local_smartcatalog`) and click **Install**.

### Option 2: Via Git
Run the following command inside your Moodle root directory:
```bash
git clone https://github.com/SmartLearn-edu/moodle_local_smartcatalog.git local/smartcatalog
```

### Option 3: Via ZIP Upload
1. Download the latest release `.zip` package.
2. Unpack the directory as `local/smartcatalog` in your Moodle codebase.
3. Visit **Site administration > Notifications** to complete the database upgrade.

---

## Configuration

Navigate to **Site administration > Plugins > Local plugins > Course Catalog**:

- **Catalog Layout Mode:** Toggle between `E-Commerce Storefront` and `Guided Wizard`.
- **Initial Catalog Display:** Choose whether first-time visitors see `Featured Courses` or `All Courses`.
- **Featured Courses:** Multi-select the courses you want to highlight on the Featured tab.
- **Custom Field Filters:** Select which course custom fields appear in the sidebar filter panel.
- **Catalog Filter Visibility:** Show or hide Teacher, Program (when `tool_muprog` is installed), or Course tabs/filters.
- **Category Images Mapping:** Assign custom banner images for category cards in Wizard mode (`category_id=image_url`). You can also upload images into the category description or use category custom fields.
- **Extended Search Mode (Frontend Toggle):** Users can toggle extended search directly in the catalog search bar to inspect course descriptions and tags in addition to course titles.

---

## Capabilities & Security

- **`local/smartcatalog:view`**: Controls who can view the catalog page and query its web services (allowed for guests, authenticated users, students, teachers, editing teachers, and managers by default).
- **Site Policy Compliance:**
  - Respects `$CFG->forcelogin`: when enabled, unauthenticated visitors are redirected to log in.
  - Respects `$CFG->forceloginforprofiles`: when enabled, the Teacher directory and teacher filters are hidden from guests and unauthenticated visitors.
  - Hidden courses and courses nested inside hidden categories are never exposed to users without `moodle/course:viewhiddencourses` / `moodle/category:viewhiddencategories`.

---

## Privacy (GDPR)

This plugin implements the Moodle Privacy API (`\core_privacy\local\metadata\null_provider`). It reads course and category metadata to render the catalog and does not store or export any personal user data.

---

## License

This program is free software: you can redistribute it and/or modify it under the terms of the **GNU General Public License (GPL) version 3 or later**.

Copyright (C) 2026 Mohammad Nabil (<mohammad@smartlearn.education>)
SmartLearn Edu (<https://smartlearn.education>)
