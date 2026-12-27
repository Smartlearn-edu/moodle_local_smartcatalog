<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English language strings for local_smartcatalog.
 *
 * @package     local_smartcatalog
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Course Catalog';
$string['smartcatalog:view'] = 'View Course Catalog';
$string['filter_by'] = 'Filter by';
$string['search'] = 'Search';
$string['type_teacher'] = 'Teacher';
$string['type_course'] = 'Course';
$string['subject'] = 'Subject';
$string['category'] = 'Category';
$string['categories'] = 'Categories';
$string['no_of_students'] = 'Number of students';
$string['level'] = 'Level';
$string['has_certificate'] = 'Has Certificate';
$string['subcategory'] = 'Subcategory';
$string['subcategories'] = 'Subcategories';
$string['subsubcategory'] = 'Sub-subcategory';
$string['all'] = 'All';
$string['all_categories'] = 'All Categories';
$string['all_in_category'] = 'All in {$a}';
$string['enrolled_students'] = 'Students';
$string['enrolled_student_one'] = '1 Student';
$string['enrolled_students_count'] = '{$a} Students';
$string['activities'] = 'Activities';
$string['activity_one'] = '1 Activity';
$string['activities_count'] = '{$a} Activities';
$string['view_course'] = 'View Course';
$string['last_updated'] = 'Last Updated';
$string['what_you_will_learn'] = 'What you\'ll learn';
$string['filter_customfields'] = 'Custom Field Filters';
$string['filter_customfields_desc'] = 'Select the course custom fields you want to use as sidebar filters. Only fields of type Dropdown or Checkbox are available.';
$string['settings_filters_heading'] = 'Catalog Filter Visibility';
$string['show_filter_teacher'] = 'Show Teacher Filter';
$string['show_filter_teacher_desc'] = 'Enable or disable the teacher filter in the catalog.';
$string['show_filter_program'] = 'Show Program Filter';
$string['show_filter_program_desc'] = 'Enable or disable the program filter in the catalog (requires the optional tool_muprog plugin).';
$string['show_filter_course'] = 'Show Course Filter';
$string['show_filter_course_desc'] = 'Enable or disable the course filter in the catalog.';
$string['extended_search'] = 'Extended Search Mode';
$string['extended_search_desc'] = 'When enabled, the search functionality will also look in course descriptions and course tags.';
$string['layout_mode'] = 'Catalog Layout Mode';
$string['layout_mode_desc'] = 'Choose the layout orientation for the catalog. Wizard mode provides a guided step-by-step UI suitable for K-12 students.';
$string['mode_ecommerce'] = 'E-Commerce Storefront (Filters & Search)';
$string['mode_wizard'] = 'Guided Wizard (School Style)';
$string['featured'] = 'Featured';
$string['featured_courses'] = 'Featured Courses';
$string['featured_courses_desc'] = 'Select the courses you want to highlight as featured in the catalog.';
$string['initial_display'] = 'Initial Catalog Display';
$string['initial_display_desc'] = 'Choose which courses are displayed when a user first visits the catalog.';
$string['initial_display_featured'] = 'Featured Courses';
$string['initial_display_all'] = 'All Courses';
$string['show_button_featured'] = 'Show Featured Button';
$string['show_button_featured_desc'] = 'Show the "Featured" pill button in the catalog navigation bar.';
$string['show_button_all'] = 'Show All Courses Button';
$string['show_button_all_desc'] = 'Show the "All" pill button in the catalog navigation bar.';
$string['type_program'] = 'Programs';
$string['search_placeholder'] = 'Find a course...';
$string['hide_enrolled'] = 'Hide Enrolled';
$string['sort_by'] = 'Sort By';
$string['sort_newest'] = 'Most Recent';
$string['sort_popular'] = 'Most Popular';
$string['sort_az'] = 'Name (A-Z)';
$string['sort_za'] = 'Name (Z-A)';
$string['all_teachers'] = 'All Teachers';
$string['showing_all_teachers'] = 'Showing all teachers.';
$string['filters'] = 'Filters';
$string['view_profile'] = 'View Profile';
$string['view_program'] = 'View Program';
$string['enrolled'] = 'Enrolled';
$string['completed'] = 'Completed';
$string['courses_included'] = 'Courses included';
$string['no_results'] = 'No results found.';
$string['try_adjusting'] = 'Try adjusting your filters.';
$string['category_images_heading'] = 'Category & Subcategory Images';
$string['category_images'] = 'Category Images Mapping';
$string['category_images_desc'] = 'Optional URL mapping for category and subcategory images in Wizard mode (one per line: category_id=image_url, e.g. 7=https://example.com/web.png). Note: You can also set images simply by uploading an image into the category Description in Moodle (Course and category management > Edit category) or using Category Custom Fields.';
$string['wizard_goback'] = 'Go Back';
$string['wizard_start'] = 'All Categories';
$string['wizard_choose_stage'] = 'Choose your Stage';
$string['wizard_choose_next_step'] = 'Choose your next step in {$a}';
$string['wizard_available_courses'] = 'Available Courses for {$a}';
$string['wizard_no_courses'] = 'No courses found here.';
$string['category_structure'] = 'Category Structure';
$string['explore_category'] = 'Explore Category';
$string['loading_structure'] = 'Loading structure...';
$string['no_subcategories_or_courses'] = 'No subcategories or courses found.';
$string['wizard_courses_in'] = 'Courses in {$a}';
$string['failed_to_load_structure'] = 'Failed to load structure';
$string['courses_count'] = '{$a} Courses';
$string['error_loading_data'] = 'Error loading data from server.';
$string['no_customfields_available'] = 'No custom fields available';
$string['no_courses_available'] = 'No courses available';
$string['toggle_filters'] = 'Toggle filters';
$string['show_filters'] = 'Show filters';
$string['wizard_breadcrumb_aria'] = 'Category navigation';
$string['showing_results'] = 'Showing {$a->shown} of {$a->total}';
$string['results_count'] = '{$a} results';
$string['load_more'] = 'Load more';
$string['loading_more'] = 'Loading...';
$string['clear_filters'] = 'Clear all filters';
$string['active_filters'] = 'Active filters';
$string['remove_filter'] = 'Remove filter: {$a}';
$string['image_fit'] = 'Course & Category Image Fit';
$string['image_fit_desc'] = 'Choose how course and category images fit inside the square catalog cards: Crop (fill the frame) or Resize (fit the entire image without cropping).';
$string['image_fit_crop'] = 'Crop (Fill frame)';
$string['image_fit_resize'] = 'Resize (Fit full image)';
$string['enrolment_options'] = 'Enrolment options';
$string['privacy:metadata'] = 'The Smart Catalog plugin does not store any personal user data.';
