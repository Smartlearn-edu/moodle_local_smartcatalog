# Summary: Integrating Programs (tool_muprog) into Smart Catalog

This document consolidates all research and design decisions for adding "Programs" support to the `local_smartcatalog` plugin.

## 1. Database Schema (tool_muprog)

Programs are managed by the `tool_muprog` plugin. The key tables are:

*   **`{tool_muprog_program}`**: Main record.
    *   `id`, `fullname`, `description`, `presentationjson` (contains image filename), `publicaccess` (1=everyone), `archived` (0=active), `itemscount`.
*   **`{tool_muprog_item}`**: Links programs to courses.
    *   `type='course'` contains `courseid`.
*   **`{tool_muprog_allocation}`**: User enrollment/progress.
    *   `userid`, `programid`, `timecompleted` (null = in progress), `itemscompleted`.
*   **`{tool_muprog_cohort}`**: Visibility for non-public programs via cohort.

## 2. Visibility Logic (SQL)

To fetch programs the current user is allowed to see (matches native muprog behavior):

```sql
SELECT p.*
  FROM {tool_muprog_program} p
LEFT JOIN {tool_muprog_allocation} pa ON pa.programid = p.id AND pa.userid = :userid1 AND pa.archived = 0
 WHERE p.archived = 0
   AND (p.publicaccess = 1 OR pa.id IS NOT NULL OR EXISTS (
        SELECT cm.id FROM {cohort_members} cm
        JOIN {tool_muprog_cohort} pc ON pc.cohortid = cm.cohortid
        WHERE cm.userid = :userid2 AND pc.programid = p.id))
ORDER BY p.fullname ASC
```

## 3. UI/UX Design Requirements

The user requested a premium, consistent look following these rules:

*   **Tabs**: A separate "Programs" tab in the catalog (alongside Courses and Teachers).
*   **Layout**: Unlike courses (grid), **Programs must be one per row (full-width)**.
*   **Card Style**: Reuse the Course Card aesthetic:
    *   **Main Card**: Image, Title, Basic Info, and a "View Program" button.
    *   **Hover Popup**: Smart popup on the side (same as courses) showing "What you'll learn" or description fallback.
*   **Data Points**:
    *   Program Name & Image.
    *   Description (formatted HTML).
    *   Number of courses (from `itemscount`).
    *   Progress bar/status if the user is already enrolled (`allocation`).

## 4. Implementation Plan

### Backend (PHP)
1.  **`classes/external.php`**: Update `get_items` to handle `type='program'`.
2.  **`index.php`**: Ensure the UI initializes with the necessary context for the new tab.

### Frontend (Mustache/JS/CSS)
1.  **`templates/catalog.mustache`**: Add the "Programs" button to the tab switcher.
2.  **`templates/program_card.mustache`** (New): Create a row-based card template that supports the hover popup.
3.  **`amd/src/main.js`**: Update tab switching logic and ensure `loadData` handles the program type.
4.  **`styles.css`**: Add styles for `.sc-program-row` to ensure they span 100% width and look premium.

## 5. Current Data (Reference)
*   **ID 1**: "web devlopment" (4 courses: html, css, js, sql) - has image.
*   **ID 2**: "secoundry school" (3 courses: Physics, test 2, ttt) - no image.
