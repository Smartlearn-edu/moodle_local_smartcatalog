# Smart Catalog Plugin - Development Plan

## Original User Request
> iwant to create a moodle plugin that enable users to search for courses , teachers by by simple filetering and search text 
> so that the main filter is :By Teacher /  By Course 
> if select
> 1- teacher  : a next filter appear that filter by 
>    -subject ( biology , chem , math , ..... ) 
>    - category .....
>    - no of student 
>    - ...... ( we will use a set of user fields to use in filter 
> 2 - if select course ,another filter appear that show:
>    -subject ( biology , chem , math , ..... ) 
>    - category .....
>    - teacher 
>    - Level . has certifiacte .... and other course fields 
> 
> we have 2 options : 
> local : a completly new page 
> block :as provided image 
> which you recommend ?
---


## Completed So Far
1. **Scaffolded Local Plugin**: Created the structural files (`version.php`, `lang/en/local_smartcatalog.php`, `index.php`, `lib.php`, `db/access.php`).
2. **AJAX Backend**: Created an external web service (`local_smartcatalog_get_items`) in `classes/external.php` and `db/services.php` to fetch courses and teachers efficiently using single-page application methods.
3. **Frontend UI**:
   - Built a sleek page with simple "Teacher" and "Course" toggle buttons.
   - Designed hoverable Mustache card templates for rendering both courses and teachers (`templates/course_card.mustache`, `templates/teacher_card.mustache`).
   - Styled the components with modern CSS.
   - Built AMD JS (`amd/src/main.js` and `amd/build/main.min.js`) that handles the tab toggling, filter swapping, and AJAX fetching without page reloads.
4. **Bug Fixes**: Addressed Moodle Core layout function definitions, HTML-encoded URL errors, and Text BLOB SQL distinction errors, resulting in a stable loading list.

## Tomorrow's Next Steps: Advanced Filtering

### 1. Identify Data Sources for Next Filters
We need to determine exactly where the custom data is stored in the Moodle database:
*   **Teacher Fields**: "Subject" and "No. of students". (Are these Custom User Profile Fields?)
*   **Course Fields**: "Level", "Has Certificate", "Subject", and cascading Categories (e.g. Category > Sub Category > Sub Sub Category). (Are these Custom Course Fields or Tags?)

### 2. Implement Course Filtering
*   **Cascading Categories**: Modify the frontend to show multiple dependant dropdowns if the user clicks a top-level category that has children.
*   **Additional Course Filters**: Add UI dropdowns/checkboxes for "Level" and "Has Certificate" and send them in the AJAX request to `local_smartcatalog_get_items`. 
*   **Backend SQL Updates**: Modify `classes/external.php` -> `get_items()` (course section) to join on the custom fields tables (e.g. `{customfield_data}`) to filter the returned courses.

### 3. Implement Teacher Filtering
*   **Teacher Fields**: Add UI elements for "Subject", "Category" (which courses they teach), and "Number of Students" (total enrolled in their courses).
*   **Backend SQL Updates**: Update the SQL in `get_items()` (teacher section) to filter users based on `{user_info_data}` (if using custom profile fields) or aggregate queries (if calculating "number of students").

### 4. Search Filter
*   **Global Text Search**: Add a global search bar input to the UI that searches across Course Names/Summaries and Teacher Names/Bios.
