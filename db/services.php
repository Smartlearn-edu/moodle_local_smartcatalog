<?php

/**
 * Services definition for local_smartcatalog
 *
 * @package    local_smartcatalog
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_smartcatalog_get_items' => [
        'classname'   => 'local_smartcatalog\external',
        'methodname'  => 'get_items',
        'classpath'   => 'local/smartcatalog/classes/external.php',
        'description' => 'Get courses or teachers for smart catalog',
        'type'        => 'read',
        'ajax'        => true,
        'loginrequired' => false,
    ],
    'local_smartcatalog_get_subcategories' => [
        'classname'   => 'local_smartcatalog\external',
        'methodname'  => 'get_subcategories',
        'classpath'   => 'local/smartcatalog/classes/external.php',
        'description' => 'Get subcategories for a given parent category',
        'type'        => 'read',
        'ajax'        => true,
        'loginrequired' => false,
    ],
    'local_smartcatalog_get_category_tree' => [
        'classname'   => 'local_smartcatalog\external',
        'methodname'  => 'get_category_tree',
        'classpath'   => 'local/smartcatalog/classes/external.php',
        'description' => 'Get full hierarchical category tree with subcategories and courses',
        'type'        => 'read',
        'ajax'        => true,
        'loginrequired' => false,
    ]
];
