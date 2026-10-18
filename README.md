# Smart Course Catalog for Moodle (`local_smartcatalog`)

A modern, high-performance, responsive course catalog plugin for Moodle. It replaces the default Moodle course list with a rich, interactive catalog featuring instant AJAX filtering, multi-level cascading subcategories, teacher filtering, custom course fields integration, and dual display modes (E-Commerce Storefront and Guided Wizard).

---

## ✨ Key Features

- **⚡ Instant Real-Time AJAX Filtering:** Fast search, category switching, and custom field filtering without page reloads.
- **🏷️ Multi-Level Cascading Categories:** Interactive category pills that smoothly cascade through parent categories, subcategories, and sub-subcategories.
- **🎨 Dual Display Layout Modes:**
  - **E-Commerce Storefront Mode:** Modern card grid with instant search bar, sorting (Newest, Popular, A-Z), hide enrolled courses option, and sidebar filters.
  - **Guided Wizard Mode:** Step-by-step interactive stage navigator tailored for schools, K-12, or structured multi-level curricula.
- **💡 Rich Course Hover Cards:** Instant preview popup displaying course summary, enrolled students count, activity count, last updated date, and learning objectives ("What you'll learn").
- **🎯 Smart Course Custom Fields Integration:**
  - Auto-extracts learning skills and objectives from custom fields (`skills`, `learning_objectives`).
  - Supports dropdown and checkbox custom fields directly as interactive sidebar filters.
- **👨‍🏫 Teacher Directory & Filtering:** Filter courses by instructor, view teacher avatars, and inspect teacher course portfolios.
- **🎓 Programs Support:** Seamless integration with Moodle programs (`tool_muprog`).
- **🌐 Full Multi-Language Support:** Fully compatible with Moodle multi-language filters (`filter_multilang` and `filter_multilang2` with `{mlang}` syntax), with built-in translations for 15 major languages.
- **🛡️ High Reliability & Defensive Architecture:** Every course and field is isolated with comprehensive error handling to ensure a broken field or malformed input never crashes the catalog.
- **🔒 GDPR / Privacy API Compliant:** Implements Moodle's Privacy Subsystem (`null_provider`).

---

## 📋 Requirements

- **Moodle:** 4.1 or later (compatible with Moodle 4.1, 4.2, 4.3, 4.4, and 5.x)
- **PHP:** 8.1 or later
- **Browser:** Any modern standards-compliant browser (Chrome, Firefox, Safari, Edge)

---

## 🚀 Installation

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

## ⚙️ Configuration

Navigate to **Site administration > Plugins > Local plugins > Course Catalog**:

- **Catalog Layout Mode:** Toggle between `E-Commerce Storefront` and `Guided Wizard`.
- **Initial Catalog Display:** Choose whether first-time visitors see `Featured Courses` or `All Courses`.
- **Featured Courses:** Enter course IDs to highlight on the featured tab.
- **Custom Field Filters:** Select which course custom fields appear in the sidebar filter panel.
- **Catalog Filter Visibility:** Show or hide Teacher, Program, or Course filters.
- **Extended Search Mode:** When enabled, search queries inspect course descriptions and tags in addition to course titles.
- **Category Images Mapping:** Assign custom banner images for category cards in Wizard mode.

---

## 🔒 Privacy (GDPR)

This plugin implements the Moodle Privacy API (`\core_privacy\local\metadata\null_provider`). It reads course and category metadata to render the catalog and does not store or export any personal user data.

---

## 📄 License

This program is free software: you can redistribute it and/or modify it under the terms of the **GNU General Public License (GPL) version 3 or later**.

Copyright (C) 2026 Mohammad Nabil (<mohammad@smartlearn.education>)
SmartLearn Edu (<https://smartlearn.education>)