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

---

## Competitor Analysis & Market Expansion Strategy (Moodle 5.x)
*Assume we are building a next-generation competitor to the current Smart Catalog plugin. How do we take market share?*

### 1. Pain Points in Current Moodle Ecosystem to Target
To differentiate our product, we must highlight exactly where native Moodle (and basic catalog plugins) drop the ball:
*   **The "Black Box" Enrollment Problem:** Learners hesitate to enroll because they can't clearly see what's inside a course without logging in or clicking through multiple disconnected pages.
*   **Static Discovery:** Moodle catalogs are passive. You have to *search* to find things. Modern platforms *suggest* things before the user even types a keystroke.
*   **Friction in Purchasing/Registration:** Integrating e-commerce (e.g., WooCommerce) with Moodle is notoriously fragile, requiring users to jump between different systems.
*   **No Search Analytics:** Admins have no idea what courses users are searching for but *not finding* (search drop-offs/dead ends).

### 2. Killer Features to Steal Market Share
These are concrete, actionable features we would build to make our plugin an irresistible "Learning Experience Platform (LXP)" upgrade for Moodle 5.x:

#### A. Native AI-Powered "Recommended for You"
*   **Concept:** Implement real-time, Netflix-style course suggestions.
*   **Actionable Implementation:** Hook into Moodle's `logstore_standard_log` and `user_enrolments` tables (or utilize the Moodle 5 AI subsystem) to build collaborative filtering carousels: *"Trending in your department"*, *"Because you completed [Course]"*, and *"Short on time? Micro-courses under 1 hour."*

#### B. The "Course Trailer" & Preview Drawer
*   **Concept:** Eliminate the need to load an entirely new page just to read a course syllabus.
*   **Actionable Implementation:** Clicking a course card slides out a sleek right-hand drawer (using Bootstrap off-canvas). This drawer features a video trailer (pulled from a custom field), instructor bios, live seat-availability for Face-to-Face sessions, and a "Preview Syllabus" accordion using `core_course_get_contents` to show module names without requiring enrollment.

#### C. Smart Competency Matching
*   **Concept:** Make the catalog intelligent regarding user skill gaps.
*   **Actionable Implementation:** Integrate heavily with Moodle’s native Competency Framework. Add a "My Skills Target" toggle that re-orders the catalog to highlight courses that grant the specific competencies the user currently needs to complete their Learning Plan.

#### D. The "Zero-Dropoff" Analytics Dashboard
*   **Concept:** Give admins insights into catalog performance and content gaps.
*   **Actionable Implementation:** Log every keystroke and clicked filter asynchronously. Build an admin report showing *"Top 10 dead-end searches"* (e.g., "50 users searched for 'Python', but you have zero results"). This directly informs schools/companies what content they need to build next.

### 3. Positioning and Marketing Strategy

We position our product not as a "Moodle Plugin," but as a **"Storefront & Discovery Engine for Moodle."** 

*   **Corporate L&D / Compliance:** *The Pitch:* "Stop forcing employees to hunt for compliance training. Our AI catalog automatically floats mandatory and role-specific courses to their dashboard based on their department."
*   **Higher Education (Continuing Ed):** *The Pitch:* "Turn your Moodle site into a revenue-generating storefront. Give prospective students a beautiful, unauthenticated browsing experience that converts directly to enrollment."
*   **B2B Training Providers:** *The Pitch:* "Sell Moodle courses with 1-click checkout directly from the sleek catalog drawer—no WooCommerce necessary."

### 4. Monetization & Pricing Model
Use a **freemium SaaS-style pricing model** (the gold standard for premium Moodle ecosystems like Edwiser or Brickfield):

*   **Community Tier (Free):** Includes the beautiful card layouts, basic searching, and standard Moodle enrollment methods. (Undercuts competitors charging for basic aesthetics).
*   **Pro Tier ($499/year per Moodle Site):** Unlocks the off-canvas "Trailer Drawer," the Search Drop-off Analytics dashboard, and Advanced Filtering (Competencies, complex tags).
*   **Enterprise Tier ($1,299/year):** Unlocks the AI-Recommendation engine, native Stripe/PayPal 1-click checkout right inside the catalog drawer, and Microsoft/Google seamless registration integration.
