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

$templatecontext = [
    'topcategories' => $topcategories
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_smartcatalog/catalog', $templatecontext);
echo $OUTPUT->footer();
