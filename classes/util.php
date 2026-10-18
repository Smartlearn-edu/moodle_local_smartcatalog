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
 * Utility helper methods for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_smartcatalog;

use context;
use context_system;

defined('MOODLE_INTERNAL') || die();

class util {
    /**
     * Formats a short string / heading and ensures multi-language filter tags
     * (such as filter_multilang2 {mlang xx}...{mlang} and core filter_multilang)
     * are properly processed for the current user language in all execution contexts.
     *
     * @param string|null $text The raw string to format.
     * @param context|null $context Context for permission / filter evaluation (defaults to system context).
     * @param bool $striplinks Whether to strip links.
     * @param array $options Additional formatting options.
     * @return string Filtered string for the active language.
     */
    public static function format_mlang_string(?string $text, ?context $context = null, bool $striplinks = true, array $options = []): string {
        if ($text === null || $text === '') {
            return '';
        }

        if ($context === null) {
            $context = context_system::instance();
        }

        if (!isset($options['context'])) {
            $options['context'] = $context;
        }

        // Apply standard Moodle format_string first.
        $result = format_string($text, $striplinks, $options);

        // If multilang2 tags ({mlang ...}) are still present, explicitly process them through filter_multilang2.
        if (stripos($result, '{mlang') !== false) {
            if (class_exists('\\filter_multilang2\\text_filter')) {
                $filter = new \filter_multilang2\text_filter();
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang2')) {
                $filter = new \filter_multilang2();
                $result = $filter->filter($result);
            }
        }

        // If standard multilang span tags are still present, process through core filter_multilang.
        if (stripos($result, 'multilang') !== false) {
            if (class_exists('\\filter_multilang\\text_filter')) {
                $filter = new \filter_multilang\text_filter($context, []);
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang')) {
                $filter = new \filter_multilang($context, []);
                $result = $filter->filter($result);
            }
        }

        return trim($result);
    }

    /**
     * Safely sanitize a string to guaranteed valid UTF-8.
     * Removes any broken byte sequences without corrupting emojis or multibyte characters.
     *
     * @param string|null $text
     * @return string
     */
    public static function clean_utf8(?string $text): string {
        if ($text === null || $text === '') {
            return '';
        }
        return mb_convert_encoding((string)$text, 'UTF-8', 'UTF-8');
    }

    /**
     * Formats HTML or long text and ensures multi-language filter tags are properly processed.
     *
     * @param string|null $text The raw text to format.
     * @param context|null $context Context for formatting.
     * @param int $format Text format (e.g. FORMAT_HTML, FORMAT_MOODLE).
     * @param array $options Additional formatting options.
     * @return string Formatted and filtered HTML text.
     */
    public static function format_mlang_text(?string $text, ?context $context = null, int $format = FORMAT_HTML, array $options = []): string {
        if ($text === null || $text === '') {
            return '';
        }

        if ($context === null) {
            $context = context_system::instance();
        }

        if (!isset($options['context'])) {
            $options['context'] = $context;
        }

        $result = format_text($text, $format, $options);

        // Double check for any unresolved multilang2 tags.
        if (stripos($result, '{mlang') !== false) {
            if (class_exists('\\filter_multilang2\\text_filter')) {
                $filter = new \filter_multilang2\text_filter();
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang2')) {
                $filter = new \filter_multilang2();
                $result = $filter->filter($result);
            }
        }

        if (stripos($result, 'multilang') !== false) {
            if (class_exists('\\filter_multilang\\text_filter')) {
                $filter = new \filter_multilang\text_filter($context, []);
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang')) {
                $filter = new \filter_multilang($context, []);
                $result = $filter->filter($result);
            }
        }

        return $result;
    }

    /**
     * Resolves and returns the image URL for a given course category.
     * Supports:
     * 1. Direct admin setting mapping (local_smartcatalog/category_images).
     * 2. Category description files area ('coursecat', 'description').
     * 3. Embedded <img> tags inside category description HTML.
     * 4. Course category custom fields ('core_course_category').
     *
     * @param int $categoryid
     * @return string Valid image URL or empty string if not found.
     */
    public static function get_category_image_url(int $categoryid): string {
        global $DB, $CFG;

        if ($categoryid <= 0) {
            return '';
        }

        static $categoryimagemap = null;
        if ($categoryimagemap === null) {
            $categoryimagemap = [];
            $mappingcfg = get_config('local_smartcatalog', 'category_images');
            if (!empty($mappingcfg)) {
                $lines = preg_split("/\r\n|\n|\r/", $mappingcfg);
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || strpos($line, '#') === 0) {
                        continue;
                    }
                    if (strpos($line, '=') !== false) {
                        [$key, $val] = explode('=', $line, 2);
                        $categoryimagemap[trim($key)] = trim($val);
                    } else if (strpos($line, '|') !== false) {
                        [$key, $val] = explode('|', $line, 2);
                        $categoryimagemap[trim($key)] = trim($val);
                    }
                }
            }
        }

        // 1. Check direct ID mapping in settings.
        if (isset($categoryimagemap[(string)$categoryid])) {
            return $categoryimagemap[(string)$categoryid];
        }

        // 2. Check standard Moodle course category description files.
        try {
            $context = \context_coursecat::instance($categoryid, IGNORE_MISSING);
            if ($context) {
                $fs = get_file_storage();
                $files = $fs->get_area_files($context->id, 'coursecat', 'description', 0, 'itemid, filepath, filename', false);
                foreach ($files as $file) {
                    if ($file->is_valid_image()) {
                        return \moodle_url::make_pluginfile_url(
                            $file->get_contextid(),
                            $file->get_component(),
                            $file->get_filearea(),
                            null,
                            $file->get_filepath(),
                            $file->get_filename()
                        )->out(false);
                    }
                }
            }
        } catch (\Exception $e) {
            // Context might not exist or error in files API.
        }

        // 3. Check embedded <img> tag in category description.
        $cat = $DB->get_record('course_categories', ['id' => $categoryid], 'id, name, idnumber, description, descriptionformat', IGNORE_MISSING);
        if ($cat) {
            // Also check if idnumber or name matches admin setting mapping.
            if (!empty($cat->idnumber) && isset($categoryimagemap[$cat->idnumber])) {
                return $categoryimagemap[$cat->idnumber];
            }
            if (!empty($cat->name) && isset($categoryimagemap[$cat->name])) {
                return $categoryimagemap[$cat->name];
            }

            if (!empty($cat->description) && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $cat->description, $matches)) {
                $src = trim($matches[1]);
                if (!empty($src)) {
                    return $src;
                }
            }
        }

        // 4. Check course category custom fields.
        if (class_exists('\\core_customfield\\handler')) {
            try {
                $handler = \core_customfield\handler::get_handler('core_course_category', 'category');
                if ($handler) {
                    $datas = $handler->get_instance_data($categoryid);
                    foreach ($datas as $data) {
                        $field = $data->get_field();
                        $shortname = strtolower($field->get('shortname'));
                        if (in_array($shortname, ['image', 'categoryimage', 'category_image', 'icon', 'picture', 'photo'])) {
                            $value = $data->get_value();
                            if (!empty($value) && is_string($value) && (strpos($value, 'http') === 0 || strpos($value, '/') === 0)) {
                                return $value;
                            }
                            if (method_exists($data, 'get_file')) {
                                $file = $data->get_file();
                                if ($file && $file->is_valid_image()) {
                                    return \moodle_url::make_pluginfile_url(
                                        $file->get_contextid(),
                                        $file->get_component(),
                                        $file->get_filearea(),
                                        $file->get_itemid(),
                                        $file->get_filepath(),
                                        $file->get_filename()
                                    )->out(false);
                                }
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                // Suppress.
            }
        }

        return '';
    }

    /**
     * Retrieves the hierarchical category tree (subcategories, sub-subcategories, and courses)
     * for a given parent category ID.
     *
     * @param int $categoryid The category ID to fetch tree for.
     * @param context|null $context Context for multilang filtering.
     * @return array Tree structure with categories, subcategories, courses, and total counts.
     */
    public static function get_category_tree(int $categoryid, ?context $context = null): array {
        global $DB;

        if ($context === null) {
            $context = context_system::instance();
        }

        $rootcat = $DB->get_record('course_categories', ['id' => $categoryid, 'visible' => 1], 'id, name, parent, path, sortorder', IGNORE_MISSING);
        if (!$rootcat) {
            return [
                'id' => $categoryid,
                'name' => '',
                'totalcourses' => 0,
                'categoriescount' => 0,
                'hascontent' => false,
                'tree' => null,
            ];
        }

        // Fetch all visible descendant categories under this category.
        $pathlike = $rootcat->path . '/%';
        $descendantcats = $DB->get_records_select(
            'course_categories',
            'visible = 1 AND path LIKE :pathlike',
            ['pathlike' => $pathlike],
            'sortorder ASC',
            'id, name, parent, path, sortorder'
        );

        $allcats = [$rootcat->id => $rootcat] + ($descendantcats ?: []);
        $catids = array_keys($allcats);

        // Fetch all visible courses within these categories.
        $coursesbycat = [];
        if (!empty($catids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($catids, SQL_PARAMS_NAMED);
            $courses = $DB->get_records_select(
                'course',
                "category $insql AND visible = 1 AND id <> :siteid",
                $inparams + ['siteid' => SITEID],
                'sortorder ASC, fullname ASC',
                'id, fullname, shortname, category'
            );

            foreach ($courses as $c) {
                $coursesbycat[$c->category][] = [
                    'id' => (int)$c->id,
                    'fullname' => self::format_mlang_string($c->fullname, $context),
                    'shortname' => self::format_mlang_string($c->shortname, $context),
                    'url' => (new \moodle_url('/enrol/index.php', ['id' => $c->id]))->out(false),
                ];
            }
        }

        // Recursive tree builder closure.
        $buildnode = function (int $catid) use (&$buildnode, $allcats, $coursesbycat, $context): array {
            $cat = $allcats[$catid];
            $directcourses = $coursesbycat[$catid] ?? [];
            $subcategories = [];
            $totalcourses = count($directcourses);

            foreach ($allcats as $c) {
                if ((int)$c->parent === $catid) {
                    $childnode = $buildnode((int)$c->id);
                    $subcategories[] = $childnode;
                    $totalcourses += $childnode['totalcourses'];
                }
            }

            return [
                'id' => (int)$cat->id,
                'name' => self::format_mlang_string($cat->name, $context),
                'url' => (new \moodle_url('/course/index.php', ['categoryid' => $cat->id]))->out(false),
                'totalcourses' => $totalcourses,
                'directcoursescount' => count($directcourses),
                'courses' => $directcourses,
                'subcategories' => $subcategories,
            ];
        };

        $tree = $buildnode($categoryid);
        $hascontent = !empty($tree['courses']) || !empty($tree['subcategories']);

        return [
            'id' => (int)$rootcat->id,
            'name' => self::format_mlang_string($rootcat->name, $context),
            'totalcourses' => (int)$tree['totalcourses'],
            'categoriescount' => count($descendantcats ?: []),
            'hascontent' => $hascontent,
            'tree' => $tree,
        ];
    }
}
