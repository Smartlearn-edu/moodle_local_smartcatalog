<?php

/**
 * Main Smart Catalog page
 *
 * @package    local_smartcatalog
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

$context = context_system::instance();

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/smartcatalog/index.php'));
$PAGE->set_title(get_string('pluginname', 'local_smartcatalog'));
$PAGE->set_heading(get_string('pluginname', 'local_smartcatalog'));

// Set the page layout to 'report' which often provides a full-width experience.
$PAGE->set_pagelayout('report');
$PAGE->add_body_class('smartcatalog-fullwidth');

// Require login
require_login();

// Fetch only top-level categories for the initial filter dropdown.
$topcats = $DB->get_records('course_categories', ['parent' => 0, 'visible' => 1], 'sortorder ASC', 'id, name');
$topcategories = [];
foreach ($topcats as $cat) {
    $topcategories[] = ['id' => (int)$cat->id, 'name' => format_string($cat->name)];
}

// Fetch all teachers for the teacher dropdown filter.
$teachersql = "SELECT DISTINCT u.id, u.firstname, u.lastname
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

$templatecontext = [
    'topcategories' => $topcategories,
    'teachers' => $teachers,
    'customfield_filters' => []
];

// Fetch enabled custom fields for filtering
$selectedfields = get_config('local_smartcatalog', 'filter_customfields');
if (!empty($selectedfields)) {
    $selected_shortnames = explode(',', $selectedfields);
    list($insql, $inparams) = $DB->get_in_or_equal($selected_shortnames, SQL_PARAMS_NAMED, 'cf_');
    
    $sql = "SELECT f.id, f.name, f.shortname, f.type, f.configdata
            FROM {customfield_field} f
            JOIN {customfield_category} c ON c.id = f.categoryid
            WHERE c.component = 'core_course' AND c.area = 'course'
            AND f.shortname $insql
            ORDER BY c.sortorder ASC, f.sortorder ASC";
            
    if ($fields = $DB->get_records_sql($sql, $inparams)) {
        foreach ($fields as $field) {
            $options = [];
            $config = json_decode($field->configdata);
            
            if ($field->type == 'select' && !empty($config->options)) {
                $opts = preg_split("/\r\n|\n|\r/", $config->options);
                foreach ($opts as $opt) {
                    $opt = trim($opt);
                    if ($opt !== '') {
                        $options[] = ['value' => htmlspecialchars($opt, ENT_QUOTES), 'label' => $opt];
                    }
                }
            } else if ($field->type == 'checkbox') {
                $options[] = ['value' => '1', 'label' => 'Yes'];
                // Moodle checkbox custom fields store '0' explicitly when unchecked in some cases, or nothing.
                // We'll let users filter explicitly for 1. Filtering for 0 can be tricky with left joins, but we'll try.
                $options[] = ['value' => '0', 'label' => 'No']; 
            }
            
            if (!empty($options)) {
                $templatecontext['customfield_filters'][] = [
                    'shortname' => $field->shortname,
                    'name' => format_string($field->name),
                    'options' => $options
                ];
            }
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_smartcatalog/catalog', $templatecontext);
echo $OUTPUT->footer();
