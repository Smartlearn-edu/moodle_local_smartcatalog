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
 * Main Smart Catalog page
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

// Bypass Moodle's forcelogin setting to allow unauthenticated visitors
global $CFG, $SITE;
$CFG->forcelogin = false;

$context = context_system::instance();

$PAGE->set_context($context);
$PAGE->set_course($SITE);
$PAGE->set_url(new moodle_url('/local/smartcatalog/index.php'));
$PAGE->set_title(get_string('pluginname', 'local_smartcatalog'));
$PAGE->set_heading(get_string('pluginname', 'local_smartcatalog'));

// Set the page layout to 'report' which often provides a full-width experience.
$PAGE->set_pagelayout('report');
$PAGE->add_body_class('smartcatalog-fullwidth');

// Require login
// require_login(); // Disabled to allow non-logged-in visitors to see the catalog

// Fetch all visible categories to calculate hierarchical course counts.
$allcats = $DB->get_records('course_categories', ['visible' => 1], 'sortorder ASC', 'id, name, parent, path');

// Direct course counts per category.
$directcounts = $DB->get_records_sql_menu(
    "SELECT cc.id, COUNT(c.id)
     FROM {course_categories} cc
     LEFT JOIN {course} c ON c.category = cc.id AND c.id <> :siteid AND c.visible = 1
     WHERE cc.visible = 1
     GROUP BY cc.id",
    ['siteid' => SITEID]
);

$allcoursescount = 0;
if (!empty($directcounts)) {
    $allcoursescount = (int)array_sum($directcounts);
}

$topcategories = [];
foreach ($allcats as $cat) {
    if ((int)$cat->parent === 0) {
        $count = 0;
        foreach ($allcats as $child) {
            if ($child->id == $cat->id || strpos($child->path, $cat->path . '/') === 0) {
                $count += isset($directcounts[$child->id]) ? (int)$directcounts[$child->id] : 0;
            }
        }
        $topcategories[] = [
            'id' => (int)$cat->id,
            'name' => \local_smartcatalog\util::format_mlang_string($cat->name, $context),
            'coursecount' => $count,
            'imageurl' => \local_smartcatalog\util::get_category_image_url($cat->id),
        ];
    }
}

// Fetch all teachers for the teacher dropdown filter.
$teachersql = "SELECT DISTINCT u.id, u.firstname, u.lastname,
               u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
               FROM {user} u
               JOIN {role_assignments} ra ON ra.userid = u.id
               JOIN {role} r ON r.id = ra.roleid
               JOIN {context} ctx ON ctx.id = ra.contextid
               WHERE r.shortname IN ('editingteacher', 'teacher') 
               AND ctx.contextlevel = 50
               AND u.deleted = 0 AND u.suspended = 0
               ORDER BY u.firstname ASC, u.lastname ASC";
$teacherrecords = $DB->get_records_sql($teachersql);
$teachers = [];
foreach ($teacherrecords as $t) {
    $teachers[] = ['id' => $t->id, 'name' => fullname($t)];
}

$show_teacher = get_config('local_smartcatalog', 'show_filter_teacher');
$show_program = get_config('local_smartcatalog', 'show_filter_program');
$show_course = get_config('local_smartcatalog', 'show_filter_course');

$featured_courses_cfg = get_config('local_smartcatalog', 'featured_courses');
$featured_ids = [];
if (!empty($featured_courses_cfg)) {
    $featured_ids = array_filter(array_map('intval', explode(',', $featured_courses_cfg)));
}
$featured_count = 0;
if (!empty($featured_ids)) {
    [$finsql, $finparams] = $DB->get_in_or_equal($featured_ids, SQL_PARAMS_NAMED, 'feat');
    $finparams['siteid'] = SITEID;
    $featured_count = $DB->count_records_sql(
        "SELECT COUNT(id) FROM {course} WHERE id <> :siteid AND visible = 1 AND id $finsql",
        $finparams
    );
}

$initial_display = get_config('local_smartcatalog', 'initial_display') ?: 'featured';
$show_button_featured = get_config('local_smartcatalog', 'show_button_featured');
$show_button_featured = $show_button_featured === false ? true : (bool)$show_button_featured;

$show_button_all = get_config('local_smartcatalog', 'show_button_all');
$show_button_all = $show_button_all === false ? true : (bool)$show_button_all;

// Fallback initial display if featured has no courses or featured button is disabled
if ($initial_display === 'featured' && (!$show_button_featured || $featured_count === 0)) {
    $initial_display = 'all';
}

$templatecontext = [
    'topcategories' => $topcategories,
    'allcoursescount' => $allcoursescount,
    'teachers' => $teachers,
    'customfield_filters' => [],
    'show_filter_teacher' => $show_teacher === false ? true : (bool)$show_teacher,
    'show_filter_program' => $show_program === false ? true : (bool)$show_program,
    'show_filter_course'  => $show_course === false ? true : (bool)$show_course,
    'show_button_featured' => $show_button_featured,
    'show_button_all' => $show_button_all,
    'initial_display' => $initial_display,
    'featured_count' => $featured_count,
];

// Fetch enabled custom fields for filtering using core API
$selectedfields = get_config('local_smartcatalog', 'filter_customfields');
if (!empty($selectedfields) && class_exists('\\core_customfield\\handler')) {
    $selected_shortnames = explode(',', $selectedfields); // Moodle saves multiselect as comma-separated string
    try {
        $handler = \core_customfield\handler::get_handler('core_course', 'course');
        $categories = $handler->get_categories_with_fields();

        foreach ($categories as $cat) {
            foreach ($cat->get_fields() as $field) {
                $shortname = $field->get('shortname');
                if (in_array($shortname, $selected_shortnames)) {
                    $type = $field->get('type');
                    $options = [];

                    if ($type === 'select' || $type === 'multivalue') {
                        $config = $field->get('configdata');
                        $configdata = is_string($config) ? json_decode($config) : (object)$config;
                        if (!empty($configdata->options)) {
                            $opts = preg_split("/\r\n|\n|\r/", $configdata->options);
                            foreach ($opts as $opt) {
                                $opt = trim($opt);
                                if ($opt !== '') {
                                    $options[] = ['value' => htmlspecialchars($opt, ENT_QUOTES), 'label' => \local_smartcatalog\util::format_mlang_string($opt, $context)];
                                }
                            }
                        }
                    } else if ($type === 'checkbox') {
                        $options[] = ['value' => '1', 'label' => get_string('yes')];
                        $options[] = ['value' => '0', 'label' => get_string('no')];
                    }

                    if (!empty($options)) {
                        $templatecontext['customfield_filters'][] = [
                            'shortname' => $shortname,
                            'name' => \local_smartcatalog\util::format_mlang_string($field->get('name'), $context),
                            'options' => $options,
                        ];
                    }
                }
            }
        }
    } catch (\Throwable $e) {
        // Suppress
    }
}

$layout_mode = optional_param('mode', get_config('local_smartcatalog', 'layout_mode') ?: 'ecommerce', PARAM_ALPHA);
$template = $layout_mode === 'wizard' ? 'local_smartcatalog/wizard' : 'local_smartcatalog/catalog';

echo $OUTPUT->header();
echo $OUTPUT->render_from_template($template, $templatecontext);
echo $OUTPUT->footer();
