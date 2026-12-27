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
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_smartcatalog;

use context;
use context_system;

/**
 * Utility helper class for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class util {
    /**
     * Checks whether the optional tool_muprog plugin is installed and its tables exist.
     *
     * @return bool
     */
    public static function is_programs_available(): bool {
        global $DB;

        static $available = null;
        if ($available !== null) {
            return $available;
        }

        $available = (\core_component::get_plugin_directory('tool', 'muprog') !== null)
            && $DB->get_manager()->table_exists('tool_muprog_program');

        return $available;
    }

    /**
     * Validates that a URL is safe for rendering in img src or anchor href attributes.
     * Rejects empty strings, @@PLUGINFILE@@ placeholders, protocol-relative URLs, and javascript: URIs.
     *
     * @param string $url
     * @return bool
     */
    public static function is_safe_url(string $url): bool {
        $url = trim($url);
        if ($url === '' || strpos($url, '@@PLUGINFILE@@') !== false) {
            return false;
        }

        if (strpos($url, '//') === 0) {
            return false;
        }

        return stripos($url, 'https://') === 0
            || stripos($url, 'http://') === 0
            || strpos($url, '/') === 0;
    }

    /**
     * Parses and caches the category image URL mapping from plugin settings.
     *
     * @return array<string, string>
     */
    private static function get_category_image_map(): array {
        static $cachedraw = null;
        static $categoryimagemap = null;

        $mappingcfg = (string)get_config('local_smartcatalog', 'category_images');
        if ($categoryimagemap !== null && $cachedraw === $mappingcfg) {
            return $categoryimagemap;
        }

        $cachedraw = $mappingcfg;
        $categoryimagemap = [];
        if ($mappingcfg !== '') {
            $lines = preg_split("/\r\n|\n|\r/", $mappingcfg);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '#') === 0) {
                    continue;
                }
                if (strpos($line, '=') !== false) {
                    [$key, $val] = explode('=', $line, 2);
                } else if (strpos($line, '|') !== false) {
                    [$key, $val] = explode('|', $line, 2);
                } else {
                    continue;
                }

                $key = trim($key);
                $val = trim($val);
                if ($key !== '' && self::is_safe_url($val)) {
                    $categoryimagemap[$key] = $val;
                }
            }
        }

        return $categoryimagemap;
    }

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
            try {
                if (class_exists('\\filter_multilang2\\text_filter')) {
                    $filter = new \filter_multilang2\text_filter($context, []);
                    $result = $filter->filter($result);
                } else if (class_exists('filter_multilang2')) {
                    $filter = new \filter_multilang2($context, []);
                    $result = $filter->filter($result);
                }
            } catch (\Throwable $e) {
                debugging('SmartCatalog: Error applying filter_multilang2 - ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
            if (stripos($result, '{mlang') !== false) {
                $result = self::resolve_mlang2_fallback($result);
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
     * Fallback parser for {mlang xx}...{mlang} blocks when filter_multilang2 is disabled or unavailable.
     *
     * @param string $text
     * @return string
     */
    private static function resolve_mlang2_fallback(string $text): string {
        if (stripos($text, '{mlang') === false) {
            return $text;
        }

        $lang = strtolower((string)current_language());
        $sublang = explode('_', $lang)[0];

        if (!preg_match_all('/\{mlang\s+([^}]+)\}(.*?)\{mlang\}/is', $text, $matches, PREG_SET_ORDER)) {
            return $text;
        }

        $selected = null;
        $other = null;
        $first = $matches[0][2];

        foreach ($matches as $m) {
            $langs = array_map(static function ($item) {
                return strtolower(trim($item));
            }, explode(',', $m[1]));

            if (in_array($lang, $langs, true) || ($sublang !== '' && in_array($sublang, $langs, true))) {
                $selected = $m[2];
                break;
            }
            if ($other === null && in_array('other', $langs, true)) {
                $other = $m[2];
            }
        }

        $replacement = $selected ?? $other ?? $first;
        // Remove all {mlang ...}...{mlang} blocks and keep any surrounding non-tag text, or use the matched block.
        $stripped = trim((string)preg_replace('/\{mlang\s+[^}]+\}.*?\{mlang\}/is', '', $text));
        if ($stripped === '') {
            return trim($replacement);
        }

        // Replace consecutive mlang block sequences inline.
        $result = preg_replace_callback('/(?:\{mlang\s+[^}]+\}.*?\{mlang\}\s*)+/is', static function ($seq) use ($lang, $sublang) {
            if (!preg_match_all('/\{mlang\s+([^}]+)\}(.*?)\{mlang\}/is', $seq[0], $inner, PREG_SET_ORDER)) {
                return $seq[0];
            }
            $seqselected = null;
            $seqother = null;
            $seqfirst = $inner[0][2];
            foreach ($inner as $im) {
                $langs = array_map(static function ($item) {
                    return strtolower(trim($item));
                }, explode(',', $im[1]));
                if (in_array($lang, $langs, true) || ($sublang !== '' && in_array($sublang, $langs, true))) {
                    $seqselected = $im[2];
                    break;
                }
                if ($seqother === null && in_array('other', $langs, true)) {
                    $seqother = $im[2];
                }
            }
            return $seqselected ?? $seqother ?? $seqfirst;
        }, $text);

        return trim((string)$result);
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
            try {
                if (class_exists('\\filter_multilang2\\text_filter')) {
                    $filter = new \filter_multilang2\text_filter($context, []);
                    $result = $filter->filter($result);
                } else if (class_exists('filter_multilang2')) {
                    $filter = new \filter_multilang2($context, []);
                    $result = $filter->filter($result);
                }
            } catch (\Throwable $e) {
                debugging('SmartCatalog: Error applying filter_multilang2 - ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
            if (stripos($result, '{mlang') !== false) {
                $result = self::resolve_mlang2_fallback($result);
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
     * Bulk-resolves image URLs for an array of course category records without N+1 queries.
     *
     * Supports:
     * 1. Direct admin setting mapping (local_smartcatalog/category_images) by id, idnumber, or name.
     * 2. Category description files area ('coursecat', 'description').
     * 3. Embedded <img> tags inside category description HTML.
     * 4. Course category custom fields ('core_course_category').
     *
     * @param array $categories Array of category objects (each must have at least ->id).
     * @return array<int, string> Map of categoryid => image URL.
     */
    public static function get_category_image_urls(array $categories): array {
        global $DB;

        $results = [];
        $catbyid = [];
        foreach ($categories as $cat) {
            $catid = (int)($cat->id ?? 0);
            if ($catid > 0) {
                $catbyid[$catid] = $cat;
                $results[$catid] = '';
            }
        }

        if (empty($catbyid)) {
            return $results;
        }

        $categoryimagemap = self::get_category_image_map();
        $unresolvedids = [];

        // 1. Check direct ID, idnumber, or name mapping in settings.
        foreach ($catbyid as $catid => $cat) {
            if (isset($categoryimagemap[(string)$catid])) {
                $results[$catid] = $categoryimagemap[(string)$catid];
                continue;
            }
            if (!empty($cat->idnumber) && isset($categoryimagemap[$cat->idnumber])) {
                $results[$catid] = $categoryimagemap[$cat->idnumber];
                continue;
            }
            if (!empty($cat->name) && isset($categoryimagemap[$cat->name])) {
                $results[$catid] = $categoryimagemap[$cat->name];
                continue;
            }
            $unresolvedids[] = $catid;
        }

        if (empty($unresolvedids)) {
            return $results;
        }

        // 2. Bulk-query category contexts and description files ('coursecat', 'description').
        try {
            [$insql, $inparams] = $DB->get_in_or_equal($unresolvedids, SQL_PARAMS_NAMED, 'catctx');
            $inparams['ctxlevel'] = CONTEXT_COURSECAT;
            $contexts = $DB->get_records_select(
                'context',
                "contextlevel = :ctxlevel AND instanceid $insql",
                $inparams,
                '',
                'id, instanceid'
            );

            if (!empty($contexts)) {
                $ctxidtocatid = [];
                foreach ($contexts as $ctx) {
                    $ctxidtocatid[(int)$ctx->id] = (int)$ctx->instanceid;
                }

                [$ctxinsql, $ctxinparams] = $DB->get_in_or_equal(array_keys($ctxidtocatid), SQL_PARAMS_NAMED, 'fctx');
                $files = $DB->get_records_select(
                    'files',
                    "contextid $ctxinsql AND component = 'coursecat' AND filearea = 'description' AND filename <> '.'",
                    $ctxinparams,
                    'contextid ASC, itemid ASC, filepath ASC, filename ASC',
                    'id, contextid, component, filearea, itemid, filepath, filename, mimetype'
                );

                foreach ($files as $file) {
                    $catid = $ctxidtocatid[(int)$file->contextid] ?? 0;
                    if ($catid > 0 && $results[$catid] === '' && strpos((string)$file->mimetype, 'image/') === 0) {
                        $results[$catid] = \moodle_url::make_pluginfile_url(
                            $file->contextid,
                            $file->component,
                            $file->filearea,
                            null,
                            $file->filepath,
                            $file->filename
                        )->out(false);
                    }
                }
            }
        } catch (\Throwable $e) {
            debugging('SmartCatalog: Error bulk-fetching category description files - ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        // Filter remaining unresolved category IDs.
        $unresolvedids = array_values(array_filter($unresolvedids, function ($catid) use ($results) {
            return $results[$catid] === '';
        }));

        if (empty($unresolvedids)) {
            return $results;
        }

        // 3. Check embedded <img> tags and missing idnumber/name mappings in bulk.
        $missingdescids = [];
        foreach ($unresolvedids as $catid) {
            if (!property_exists($catbyid[$catid], 'description') || !property_exists($catbyid[$catid], 'idnumber')) {
                $missingdescids[] = $catid;
            }
        }

        if (!empty($missingdescids)) {
            $fetchedcats = $DB->get_records_list(
                'course_categories',
                'id',
                $missingdescids,
                '',
                'id, name, idnumber, description'
            );
            foreach ($fetchedcats as $fc) {
                $catbyid[(int)$fc->id] = $fc;
            }
        }

        foreach ($unresolvedids as $catid) {
            $cat = $catbyid[$catid];
            if (!empty($cat->idnumber) && isset($categoryimagemap[$cat->idnumber])) {
                $results[$catid] = $categoryimagemap[$cat->idnumber];
                continue;
            }
            if (!empty($cat->name) && isset($categoryimagemap[$cat->name])) {
                $results[$catid] = $categoryimagemap[$cat->name];
                continue;
            }
            if (!empty($cat->description) && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $cat->description, $matches)) {
                $src = trim($matches[1]);
                if (self::is_safe_url($src)) {
                    $results[$catid] = $src;
                }
            }
        }

        // Filter remaining unresolved category IDs for custom fields check.
        $unresolvedids = array_values(array_filter($unresolvedids, function ($catid) use ($results) {
            return $results[$catid] === '';
        }));

        if (empty($unresolvedids)) {
            return $results;
        }

        // 4. Bulk-fetch course category custom fields (only if a handler is installed).
        $categoryhandlerclass = '\\core_course_category\\customfield\\category_handler';
        if (
            class_exists('\\core_customfield\\handler')
            && class_exists($categoryhandlerclass)
            && is_subclass_of($categoryhandlerclass, '\\core_customfield\\handler')
        ) {
            try {
                $handler = \core_customfield\handler::get_handler('core_course_category', 'category');
                if ($handler) {
                    $instancesdata = $handler->get_instances_data($unresolvedids);
                    $allowednames = ['image', 'categoryimage', 'category_image', 'icon', 'picture', 'photo'];
                    foreach ($instancesdata as $catid => $datas) {
                        $catid = (int)$catid;
                        if (!isset($results[$catid]) || $results[$catid] !== '') {
                            continue;
                        }
                        foreach ($datas as $data) {
                            $field = $data->get_field();
                            $shortname = strtolower($field->get('shortname'));
                            if (!in_array($shortname, $allowednames, true)) {
                                continue;
                            }
                            $value = $data->get_value();
                            if (is_string($value) && self::is_safe_url($value)) {
                                $results[$catid] = trim($value);
                                break;
                            }
                            if (method_exists($data, 'get_file')) {
                                $file = $data->get_file();
                                if ($file && $file->is_valid_image()) {
                                    $results[$catid] = \moodle_url::make_pluginfile_url(
                                        $file->get_contextid(),
                                        $file->get_component(),
                                        $file->get_filearea(),
                                        $file->get_itemid(),
                                        $file->get_filepath(),
                                        $file->get_filename()
                                    )->out(false);
                                    break;
                                }
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                debugging('SmartCatalog: Error bulk-fetching category custom fields - ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return $results;
    }

    /**
     * Resolves and returns the image URL for a given course category.
     *
     * @param int $categoryid
     * @return string Valid image URL or empty string if not found.
     */
    public static function get_category_image_url(int $categoryid): string {
        global $DB;

        if ($categoryid <= 0) {
            return '';
        }

        $cat = $DB->get_record(
            'course_categories',
            ['id' => $categoryid],
            'id, name, idnumber, description',
            IGNORE_MISSING
        );
        if (!$cat) {
            $cat = (object)['id' => $categoryid];
        }

        $urls = self::get_category_image_urls([$cat]);
        return $urls[$categoryid] ?? '';
    }

    /**
     * Fetches all reachable visible categories and computes hierarchical visible course counts in O(N).
     *
     * Any visible category whose intermediate ancestor category is hidden is pruned so counts
     * match what non-admin users can actually view in the catalog.
     *
     * @return array{
     *   categories: array<int, \stdClass>,
     *   children: array<int, \stdClass[]>,
     *   directcounts: array<int, int>,
     *   totalcounts: array<int, int>,
     *   allcoursescount: int
     * }
     */
    public static function get_visible_category_hierarchy(): array {
        global $DB;

        $rawcats = $DB->get_records(
            'course_categories',
            ['visible' => 1],
            'sortorder ASC',
            'id, name, idnumber, description, parent, path'
        );

        $rawchildren = [];
        foreach ($rawcats as $cat) {
            $rawchildren[(int)$cat->parent][] = $cat;
        }

        // BFS from root (parent = 0) so categories under hidden ancestors are pruned in O(N).
        $reachablecats = [];
        $childrenbyparent = [];
        $order = [];
        $queue = $rawchildren[0] ?? [];
        $qindex = 0;

        while ($qindex < count($queue)) {
            $cat = $queue[$qindex++];
            $catid = (int)$cat->id;
            $parentid = (int)$cat->parent;
            $reachablecats[$catid] = $cat;
            $childrenbyparent[$parentid][] = $cat;
            $order[] = $catid;

            if (!empty($rawchildren[$catid])) {
                foreach ($rawchildren[$catid] as $child) {
                    $queue[] = $child;
                }
            }
        }

        $rawdirect = $DB->get_records_sql_menu(
            "SELECT c.category, COUNT(c.id)
               FROM {course} c
              WHERE c.id <> :siteid
                AND c.visible = 1
           GROUP BY c.category",
            ['siteid' => SITEID]
        );

        $directcounts = [];
        $totalcounts = [];
        $allcoursescount = 0;

        foreach ($reachablecats as $catid => $cat) {
            $count = isset($rawdirect[$catid]) ? (int)$rawdirect[$catid] : 0;
            $directcounts[$catid] = $count;
            $totalcounts[$catid] = $count;
            $allcoursescount += $count;
        }

        // Post-order accumulation (reverse BFS order guarantees children are processed before parents).
        for ($i = count($order) - 1; $i >= 0; $i--) {
            $catid = $order[$i];
            $parentid = (int)$reachablecats[$catid]->parent;
            if ($parentid > 0 && isset($totalcounts[$parentid])) {
                $totalcounts[$parentid] += $totalcounts[$catid];
            }
        }

        return [
            'categories' => $reachablecats,
            'children' => $childrenbyparent,
            'directcounts' => $directcounts,
            'totalcounts' => $totalcounts,
            'allcoursescount' => $allcoursescount,
        ];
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

        $rootcat = $DB->get_record(
            'course_categories',
            ['id' => $categoryid, 'visible' => 1],
            'id, name, parent, path, sortorder',
            IGNORE_MISSING
        );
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

        // Fetch all visible descendant categories under this category using portable sql_like().
        $pathlike = $DB->sql_like_escape($rootcat->path) . '/%';
        $descendantcats = $DB->get_records_select(
            'course_categories',
            'visible = 1 AND ' . $DB->sql_like('path', ':pathlike'),
            ['pathlike' => $pathlike],
            'sortorder ASC',
            'id, name, parent, path, sortorder'
        );

        $rawcats = [$rootcat->id => $rootcat] + ($descendantcats ?: []);

        // Prune subcategories whose intermediate ancestor category is hidden.
        $allcats = [$rootcat->id => $rootcat];
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rawcats as $cid => $cat) {
                if (isset($allcats[$cid])) {
                    continue;
                }
                if (isset($allcats[(int)$cat->parent])) {
                    $allcats[$cid] = $cat;
                    $changed = true;
                }
            }
        }

        $catids = array_keys($allcats);
        $visibledescendantcount = count($allcats) - 1;

        // Fetch all visible courses within these reachable visible categories.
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

        // Pre-build parent => children adjacency map so tree construction is O(N).
        $childrenbyparent = [];
        foreach ($allcats as $c) {
            if ((int)$c->id !== $categoryid) {
                $childrenbyparent[(int)$c->parent][] = $c;
            }
        }

        // Recursive tree builder closure.
        $buildnode = function (int $catid) use (&$buildnode, $allcats, $childrenbyparent, $coursesbycat, $context): array {
            $cat = $allcats[$catid];
            $directcourses = $coursesbycat[$catid] ?? [];
            $subcategories = [];
            $totalcourses = count($directcourses);

            foreach ($childrenbyparent[$catid] ?? [] as $c) {
                $childnode = $buildnode((int)$c->id);
                $subcategories[] = $childnode;
                $totalcourses += $childnode['totalcourses'];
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
            'categoriescount' => $visibledescendantcount,
            'hascontent' => $hascontent,
            'tree' => $tree,
        ];
    }
}
