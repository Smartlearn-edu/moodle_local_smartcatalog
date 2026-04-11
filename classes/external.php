<?php

/**
 * External functions for local_smartcatalog
 *
 * @package    local_smartcatalog
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_smartcatalog;

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_multiple_structure;
use context_system;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/externallib.php");

class external extends external_api
{

    public static function get_items_parameters()
    {
        return new external_function_parameters([
            'type' => new external_value(\PARAM_ALPHA, 'Type of items to fetch (course or teacher)'),
            'categoryid' => new external_value(\PARAM_INT, 'Category ID to filter by', \VALUE_DEFAULT, 0)
        ]);
    }

    public static function get_items($type, $categoryid)
    {
        global $DB, $CFG, $OUTPUT, $PAGE;

        $params = self::validate_parameters(self::get_items_parameters(), [
            'type' => $type,
            'categoryid' => $categoryid
        ]);

        $context = context_system::instance();
        self::validate_context($context);

        $items = [];

        if ($params['type'] == 'course') {
            $sql = "SELECT c.id, c.fullname, c.summary, c.visible 
                    FROM {course} c 
                    WHERE c.id != :siteid";
            $sqlparams = ['siteid' => SITEID];

            if (!empty($params['categoryid'])) {
                // Get courses within category AND all its descendant subcategories.
                $parentcat = \core_course_category::get($params['categoryid'], IGNORE_MISSING);
                if ($parentcat) {
                    $catids = [$parentcat->id];
                    $children = $parentcat->get_all_children_ids();
                    if (!empty($children)) {
                        $catids = array_merge($catids, $children);
                    }
                    list($insql, $inparams) = $DB->get_in_or_equal($catids, SQL_PARAMS_NAMED, 'cat');
                    $sql .= " AND c.category $insql";
                    $sqlparams = array_merge($sqlparams, $inparams);
                } else {
                    $sql .= " AND c.category = :categoryid";
                    $sqlparams['categoryid'] = $params['categoryid'];
                }
            }

            $courses = $DB->get_records_sql($sql, $sqlparams);

            foreach ($courses as $course) {
                if (!$course->visible && !\has_capability('moodle/course:viewhiddencourses', \context_course::instance($course->id))) {
                    continue;
                }

                $coursecontext = \context_course::instance($course->id);

                // Get the actual course image from overview files.
                $imageurl = '';
                $courseobj = new \core_course_list_element($course);
                foreach ($courseobj->get_course_overviewfiles() as $file) {
                    if ($file->is_valid_image()) {
                        $imageurl = \moodle_url::make_pluginfile_url(
                            $file->get_contextid(),
                            $file->get_component(),
                            $file->get_filearea(),
                            null,
                            $file->get_filepath(),
                            $file->get_filename()
                        )->out(false);
                        break; // Use only the first valid image.
                    }
                }

                // Fallback to a default course image if none is set.
                if (empty($imageurl)) {
                    $imageurl = $OUTPUT->image_url('i/course')->out(false);
                }

                $items[] = [
                    'id' => $course->id,
                    'name' => \format_string($course->fullname, true, ['context' => $coursecontext]),
                    'description' => \format_text($course->summary, \FORMAT_HTML, ['context' => $coursecontext]),
                    'imageurl' => $imageurl
                ];
            }
        } else if ($params['type'] == 'teacher') {
            // Get users with teacher-like roles in any course
            $sql = "SELECT DISTINCT u.id
                    FROM {user} u
                    JOIN {role_assignments} ra ON ra.userid = u.id
                    JOIN {role} r ON r.id = ra.roleid
                    JOIN {context} ctx ON ctx.id = ra.contextid
                    WHERE r.shortname IN ('editor', 'editingteacher', 'teacher') 
                    AND ctx.contextlevel = :contextcourse
                    AND u.deleted = 0 AND u.suspended = 0";

            $userids = $DB->get_fieldset_sql($sql, ['contextcourse' => \CONTEXT_COURSE]);

            $users = [];
            if (!empty($userids)) {
                $users = $DB->get_records_list('user', 'id', $userids);
            }

            foreach ($users as $user) {
                $usercontext = \context_user::instance($user->id);
                $userpicture = new \user_picture($user);
                $userpicture->size = 150;
                $imageurl = $userpicture->get_url($PAGE)->out(false);

                $desc = '';
                if ($user->description) {
                    $desc = \format_text($user->description, $user->descriptionformat, ['context' => $usercontext]);
                }

                $items[] = [
                    'id' => $user->id,
                    'name' => \fullname($user),
                    'description' => $desc,
                    'imageurl' => $imageurl
                ];
            }
        }

        return ['items' => $items];
    }

    public static function get_items_returns()
    {
        return new external_single_structure([
            'items' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(\PARAM_INT, 'ID of the item'),
                    'name' => new external_value(\PARAM_RAW, 'Name of the item'),
                    'description' => new external_value(\PARAM_RAW, 'Description'),
                    'imageurl' => new external_value(\PARAM_URL, 'Image URL')
                ])
            )
        ]);
    }

    // --- Get subcategories for cascading filter ---

    public static function get_subcategories_parameters()
    {
        return new external_function_parameters([
            'categoryid' => new external_value(\PARAM_INT, 'Parent category ID (0 for top-level)')
        ]);
    }

    public static function get_subcategories($categoryid)
    {
        global $DB;

        $params = self::validate_parameters(self::get_subcategories_parameters(), [
            'categoryid' => $categoryid
        ]);

        $context = context_system::instance();
        self::validate_context($context);

        $subcategories = [];

        $cats = $DB->get_records('course_categories', ['parent' => $params['categoryid'], 'visible' => 1], 'sortorder ASC', 'id, name');

        foreach ($cats as $cat) {
            $subcategories[] = [
                'id' => (int)$cat->id,
                'name' => format_string($cat->name, true, ['context' => $context])
            ];
        }

        return ['categories' => $subcategories];
    }

    public static function get_subcategories_returns()
    {
        return new external_single_structure([
            'categories' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(\PARAM_INT, 'Category ID'),
                    'name' => new external_value(\PARAM_RAW, 'Category name')
                ])
            )
        ]);
    }
}
