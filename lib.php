<?php

/**
 * Library functions and hooks for local_smartcatalog
 *
 * @package    local_smartcatalog
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Extend the global navigation to add a link to our catalog
 *
 * @param global_navigation $nav
 */
function local_smartcatalog_extend_navigation(global_navigation $nav)
{
    global $PAGE;

    // Only add if the user has permission to view it.
    if (has_capability('local/smartcatalog:view', context_system::instance())) {
        $node = navigation_node::create(
            get_string('pluginname', 'local_smartcatalog'),
            new moodle_url('/local/smartcatalog/index.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_smartcatalog',
            new pix_icon('i/course', '')
        );
        $nav->add_node($node);
    }
}
