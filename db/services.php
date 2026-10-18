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
 * Services definition for local_smartcatalog
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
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
    ],
];
