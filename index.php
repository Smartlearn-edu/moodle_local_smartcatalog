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

// Force a two-column layout which is good for sidebar filters + main content.
$PAGE->set_layout('columns2');

// Require login and check capabilities
require_login();
require_capability('local/smartcatalog:view', $context);

echo $OUTPUT->header();

// Just a basic placeholder for now
echo html_writer::tag('h2', get_string('pluginname', 'local_smartcatalog'));
echo html_writer::tag('p', 'The Smart Catalog interface will go here. It will use mustache templates and AMD JS for dynamic loading.');

echo $OUTPUT->footer();
