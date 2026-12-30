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
 * Main Smart Catalog page.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

global $CFG, $SITE;

if (!empty($CFG->forcelogin)) {
    require_login();
}

$context = context_system::instance();
require_capability('local/smartcatalog:view', $context);

$PAGE->set_context($context);
$PAGE->set_course($SITE);
$PAGE->set_url(new moodle_url('/local/smartcatalog/index.php'));
$PAGE->set_title(get_string('pluginname', 'local_smartcatalog'));
$PAGE->set_heading(get_string('pluginname', 'local_smartcatalog'));

// Set the page layout to 'report' which often provides a full-width experience.
$PAGE->set_pagelayout('report');
$PAGE->add_body_class('smartcatalog-fullwidth');

// Fetch reachable visible categories, hierarchical course counts, and bulk-load images.
$hierarchy = \local_smartcatalog\util::get_visible_category_hierarchy();
$allcoursescount = $hierarchy['allcoursescount'];

$topcatobjects = [];
foreach ($hierarchy['children'][0] ?? [] as $cat) {
    $topcatobjects[$cat->id] = $cat;
}

$topcatimages = \local_smartcatalog\util::get_category_image_urls($topcatobjects);

$topcategories = [];
foreach ($topcatobjects as $cat) {
    $topcategories[] = [
        'id' => (int)$cat->id,
        'name' => \local_smartcatalog\util::format_mlang_string($cat->name, $context),
        'coursecount' => $hierarchy['totalcounts'][(int)$cat->id] ?? 0,
        'imageurl' => $topcatimages[(int)$cat->id] ?? '',
    ];
}

$showteacher = get_config('local_smartcatalog', 'show_filter_teacher');
$showprogram = get_config('local_smartcatalog', 'show_filter_program');
$showcourse = get_config('local_smartcatalog', 'show_filter_course');

$canviewteachers = empty($CFG->forceloginforprofiles) || (isloggedin() && !isguestuser());
$showteacherenabled = $canviewteachers && ($showteacher === false ? true : (bool)$showteacher);
$showprogramenabled = \local_smartcatalog\util::is_programs_available()
    && ($showprogram === false ? true : (bool)$showprogram);
$showcourseenabled = $showcourse === false ? true : (bool)$showcourse;

// Fetch teachers for the teacher dropdown filter only when visible and permitted.
$teachers = [];
if ($showteacherenabled) {
    $now = time();
    $teachersql = "SELECT DISTINCT u.id, u.firstname, u.lastname,
                          u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
                     FROM {user} u
                     JOIN {role_assignments} ra ON ra.userid = u.id
                     JOIN {role} r ON r.id = ra.roleid
                     JOIN {context} ctx ON ctx.id = ra.contextid
                     JOIN {enrol} e ON e.courseid = ctx.instanceid AND e.status = :tenrolstatus
                     JOIN {user_enrolments} ue ON ue.enrolid = e.id AND ue.userid = u.id
                    WHERE r.archetype IN ('editingteacher', 'teacher')
                      AND ctx.contextlevel = :contextcourse
                      AND ue.status = :tuestatus
                      AND ue.timestart <= :tnow1
                      AND (ue.timeend = 0 OR ue.timeend > :tnow2)
                      AND u.deleted = 0
                      AND u.suspended = 0
                 ORDER BY u.firstname ASC, u.lastname ASC";
    $teacherrecords = $DB->get_records_sql($teachersql, [
        'contextcourse' => CONTEXT_COURSE,
        'tenrolstatus' => ENROL_INSTANCE_ENABLED,
        'tuestatus' => ENROL_USER_ACTIVE,
        'tnow1' => $now,
        'tnow2' => $now,
    ]);
    foreach ($teacherrecords as $t) {
        $teachers[] = ['id' => (int)$t->id, 'name' => fullname($t)];
    }
}

$featuredcoursescfg = get_config('local_smartcatalog', 'featured_courses');
$featuredids = [];
if (!empty($featuredcoursescfg)) {
    $featuredids = array_filter(array_map('intval', explode(',', $featuredcoursescfg)));
}
$featuredcount = 0;
$visiblecatids = array_keys($hierarchy['categories']);
if (!empty($featuredids) && !empty($visiblecatids)) {
    [$finsql, $finparams] = $DB->get_in_or_equal($featuredids, SQL_PARAMS_NAMED, 'feat');
    [$cinsql, $cinparams] = $DB->get_in_or_equal($visiblecatids, SQL_PARAMS_NAMED, 'fcat');
    $finparams = array_merge($finparams, $cinparams, ['siteid' => SITEID]);
    $featuredcount = $DB->count_records_sql(
        "SELECT COUNT(id) FROM {course} WHERE id <> :siteid AND visible = 1 AND id $finsql AND category $cinsql",
        $finparams
    );
}

$initialdisplay = get_config('local_smartcatalog', 'initial_display') ?: 'featured';
$showbuttonfeatured = get_config('local_smartcatalog', 'show_button_featured');
$showbuttonfeatured = $showbuttonfeatured === false ? true : (bool)$showbuttonfeatured;

$showbuttonall = get_config('local_smartcatalog', 'show_button_all');
$showbuttonall = $showbuttonall === false ? true : (bool)$showbuttonall;

// Fallback initial display if featured has no courses or featured button is disabled.
if ($initialdisplay === 'featured' && (!$showbuttonfeatured || $featuredcount === 0)) {
    $initialdisplay = 'all';
}

$isauthenticated = isloggedin() && !isguestuser();

$templatecontext = [
    'topcategories' => $topcategories,
    'allcoursescount' => $allcoursescount,
    'teachers' => $teachers,
    'customfield_filters' => [],
    'show_filter_teacher' => $showteacherenabled,
    'show_filter_program' => $showprogramenabled,
    'show_filter_course' => $showcourseenabled,
    'show_button_featured' => $showbuttonfeatured,
    'show_button_all' => $showbuttonall,
    'initial_display' => $initialdisplay,
    'featured_count' => $featuredcount,
    'isloggedin' => $isauthenticated ? 1 : 0,
    'show_hide_enrolled' => $isauthenticated,
];

// Fetch enabled custom fields for filtering using core API.
$selectedfields = get_config('local_smartcatalog', 'filter_customfields');
if (!empty($selectedfields) && class_exists('\\core_customfield\\handler')) {
    $selectedshortnames = explode(',', $selectedfields);
    try {
        $handler = \core_customfield\handler::get_handler('core_course', 'course');
        $categories = $handler->get_categories_with_fields();

        foreach ($categories as $cat) {
            foreach ($cat->get_fields() as $field) {
                $shortname = $field->get('shortname');
                if (in_array($shortname, $selectedshortnames, true)) {
                    $type = $field->get('type');
                    $options = [];
                    $optindex = 0;

                    if ($type === 'select' || $type === 'multivalue') {
                        $config = $field->get('configdata');
                        $configdata = is_string($config) ? json_decode($config) : (object)$config;
                        if (!empty($configdata->options)) {
                            $opts = preg_split("/\r\n|\n|\r/", $configdata->options);
                            foreach ($opts as $opt) {
                                $opt = trim($opt);
                                if ($opt !== '') {
                                    $options[] = [
                                        'index' => $optindex++,
                                        'value' => $opt,
                                        'label' => \local_smartcatalog\util::format_mlang_string($opt, $context),
                                    ];
                                }
                            }
                        }
                    } else if ($type === 'checkbox') {
                        $options[] = ['index' => $optindex++, 'value' => '1', 'label' => get_string('yes')];
                        $options[] = ['index' => $optindex++, 'value' => '0', 'label' => get_string('no')];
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
        debugging('SmartCatalog: Error reading custom field filters - ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

$layoutmode = optional_param('mode', get_config('local_smartcatalog', 'layout_mode') ?: 'ecommerce', PARAM_ALPHA);
$template = $layoutmode === 'wizard' ? 'local_smartcatalog/wizard' : 'local_smartcatalog/catalog';

echo $OUTPUT->header();
echo $OUTPUT->render_from_template($template, $templatecontext);
echo $OUTPUT->footer();
