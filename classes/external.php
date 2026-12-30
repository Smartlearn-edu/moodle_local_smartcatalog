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
 * External functions for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_smartcatalog;

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * External API implementation for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class external extends external_api {
    /**
     * Validates context and capability for catalog web service requests.
     *
     * @return context_system
     */
    private static function validate_catalog_access(): context_system {
        global $CFG, $PAGE;

        $context = context_system::instance();
        if (!empty($CFG->forcelogin) || (isloggedin() && !isguestuser())) {
            self::validate_context($context);
        } else {
            $PAGE->set_context($context);
        }
        require_capability('local/smartcatalog:view', $context);

        return $context;
    }

    /**
     * Parameter definition for get_items.
     *
     * @return external_function_parameters
     */
    public static function get_items_parameters() {
        return new external_function_parameters([
            'type' => new external_value(\PARAM_ALPHA, 'Type of items to fetch (course, program, or teacher)'),
            'categoryid' => new external_value(\PARAM_INT, 'Category ID to filter by', \VALUE_DEFAULT, 0),
            'search' => new external_value(\PARAM_RAW, 'Search keyword', \VALUE_DEFAULT, ''),
            'teacherid' => new external_value(\PARAM_INT, 'Teacher ID filter', \VALUE_DEFAULT, 0),
            'hideenrolled' => new external_value(\PARAM_INT, 'Hide enrolled', \VALUE_DEFAULT, 0),
            'sort' => new external_value(\PARAM_ALPHA, 'Sorting', \VALUE_DEFAULT, 'newest'),
            'customfields' => new external_value(\PARAM_RAW, 'JSON encoded custom field filters', \VALUE_DEFAULT, ''),
            'extendedsearch' => new external_value(\PARAM_INT, 'Whether to extend search to description and tags', \VALUE_DEFAULT, 0),
            'featured' => new external_value(\PARAM_INT, 'Whether to filter by featured courses', \VALUE_DEFAULT, 0),
            'lang' => new external_value(\PARAM_LANG, 'Language code', \VALUE_DEFAULT, ''),
            'directonly' => new external_value(\PARAM_INT, 'Whether to match only direct courses in category', \VALUE_DEFAULT, 0),
            'page' => new external_value(\PARAM_INT, 'Page number (0-indexed)', \VALUE_DEFAULT, 0),
            'perpage' => new external_value(\PARAM_INT, 'Items per page (0 for all)', \VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Fetch catalog items (courses, programs, or teachers).
     *
     * @param string $type Item type (course, program, teacher).
     * @param int $categoryid Category ID filter.
     * @param string $search Search keyword.
     * @param int $teacherid Teacher user ID filter.
     * @param int $hideenrolled Hide enrolled courses/programs.
     * @param string $sort Sort order (newest, popular, az, za).
     * @param string $customfields JSON-encoded custom field filters.
     * @param int $extendedsearch Whether to search summary and tags.
     * @param int $featured Whether to show only featured courses.
     * @param string $lang Language code.
     * @param int $directonly Match only direct courses in category.
     * @param int $page Page number (0-indexed).
     * @param int $perpage Items per page (0 for all).
     * @return array
     */
    public static function get_items(
        $type,
        $categoryid,
        $search = '',
        $teacherid = 0,
        $hideenrolled = 0,
        $sort = 'newest',
        $customfields = '',
        $extendedsearch = 0,
        $featured = 0,
        $lang = '',
        $directonly = 0,
        $page = 0,
        $perpage = 0
    ) {
        global $DB, $CFG, $OUTPUT, $PAGE, $USER;

        if (!$PAGE->has_set_url()) {
            $PAGE->set_url(new \moodle_url('/'));
        }

        $params = self::validate_parameters(self::get_items_parameters(), [
            'type' => $type,
            'categoryid' => $categoryid,
            'search' => $search,
            'teacherid' => $teacherid,
            'hideenrolled' => $hideenrolled,
            'sort' => $sort,
            'customfields' => $customfields,
            'extendedsearch' => $extendedsearch,
            'featured' => $featured,
            'lang' => $lang,
            'directonly' => $directonly,
            'page' => $page,
            'perpage' => $perpage,
        ]);

        $page = max(0, (int)$params['page']);
        $perpage = max(0, min(100, (int)$params['perpage']));

        $oldforcelang = null;
        if (!empty($params['lang'])) {
            $oldforcelang = force_current_language($params['lang']);
        }

        try {
            $context = self::validate_catalog_access();
            require_once($CFG->libdir . '/filelib.php');
            $items = [];

            if ($params['type'] === 'course') {
                $ctxselect = \context_helper::get_preload_record_columns_sql('ctx');
                $sql = "SELECT c.id, c.fullname, c.shortname, c.summary, c.summaryformat,
                               c.category, c.visible, c.timemodified, c.sortorder,
                               cc.name AS categoryname, cc.visible AS categoryvisible,
                               cc.path AS categorypath, $ctxselect
                          FROM {course} c
                     LEFT JOIN {course_categories} cc ON cc.id = c.category
                     LEFT JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :coursectxlevel
                         WHERE c.id <> :siteid";
                $sqlparams = [
                    'coursectxlevel' => CONTEXT_COURSE,
                    'siteid' => SITEID,
                ];

                if (!isloggedin() || isguestuser()) {
                    $sql .= " AND c.visible = 1 AND cc.visible = 1";
                }

                if (!empty($params['featured'])) {
                    $featuredsetting = get_config('local_smartcatalog', 'featured_courses');
                    $featuredids = [];
                    if (!empty($featuredsetting)) {
                        $featuredids = array_filter(array_map('intval', explode(',', $featuredsetting)));
                    }
                    if (!empty($featuredids)) {
                        [$finsql, $finparams] = $DB->get_in_or_equal($featuredids, SQL_PARAMS_NAMED, 'feat');
                        $sql .= " AND c.id $finsql";
                        $sqlparams = array_merge($sqlparams, $finparams);
                    } else {
                        $sql .= " AND 1 = 0";
                    }
                }

                $canviewhiddencats = has_capability('moodle/category:viewhiddencategories', $context);

                if (!empty($params['categoryid'])) {
                    if (!empty($params['directonly'])) {
                        $sql .= " AND c.category = :categoryid";
                        $sqlparams['categoryid'] = $params['categoryid'];
                    } else {
                        $parentcat = \core_course_category::get($params['categoryid'], IGNORE_MISSING);
                        if ($parentcat) {
                            $catids = [$parentcat->id];
                            $catpathlike = $DB->sql_like_escape($parentcat->path) . '/%';
                            $catwhere = $DB->sql_like('path', ':catpathlike');
                            if (!$canviewhiddencats) {
                                $catwhere .= ' AND visible = 1';
                            }
                            $childids = $DB->get_fieldset_select(
                                'course_categories',
                                'id',
                                $catwhere,
                                ['catpathlike' => $catpathlike]
                            );
                            if (!empty($childids)) {
                                $catids = array_merge($catids, $childids);
                            }
                            [$insql, $inparams] = $DB->get_in_or_equal($catids, SQL_PARAMS_NAMED, 'cat');
                            $sql .= " AND c.category $insql";
                            $sqlparams = array_merge($sqlparams, $inparams);
                        } else {
                            $sql .= " AND c.category = :categoryid";
                            $sqlparams['categoryid'] = $params['categoryid'];
                        }
                    }
                }

                if (!empty($params['search'])) {
                    $searchcond = [];
                    $searchcond[] = $DB->sql_like('c.fullname', ':search1', false, false);
                    $searchcond[] = $DB->sql_like('c.shortname', ':search2', false, false);
                    $searchcond[] = $DB->sql_like('cc.name', ':search3', false, false);

                    $escapedsearch = '%' . $DB->sql_like_escape($params['search']) . '%';
                    $sqlparams['search1'] = $escapedsearch;
                    $sqlparams['search2'] = $escapedsearch;
                    $sqlparams['search3'] = $escapedsearch;

                    if (!empty($params['extendedsearch'])) {
                        $searchcond[] = $DB->sql_like('c.summary', ':search4', false, false);
                        $sqlparams['search4'] = $escapedsearch;

                        $searchcond[] = "EXISTS (
                            SELECT 1
                              FROM {tag_instance} ti
                              JOIN {tag} t ON t.id = ti.tagid
                             WHERE ti.itemtype = 'course'
                               AND ti.component = 'core'
                               AND ti.itemid = c.id
                               AND " . $DB->sql_like('t.name', ':search5', false, false) . "
                        )";
                        $sqlparams['search5'] = $escapedsearch;
                    }

                    $sql .= " AND (" . implode(' OR ', $searchcond) . ")";
                }

                if (!empty($params['teacherid'])) {
                    $now = time();
                    $sql .= " AND c.id IN (
                        SELECT tctx.instanceid
                          FROM {role_assignments} ra
                          JOIN {role} r ON r.id = ra.roleid
                          JOIN {context} tctx ON tctx.id = ra.contextid
                         WHERE ra.userid = :filterteacherid
                           AND tctx.contextlevel = :teacherctxlevel
                           AND r.archetype IN ('editingteacher', 'teacher')
                           AND EXISTS (
                               SELECT 1
                                 FROM {user_enrolments} tue
                                 JOIN {enrol} te ON te.id = tue.enrolid
                                WHERE tue.userid = ra.userid
                                  AND te.courseid = tctx.instanceid
                                  AND tue.status = :tuestatus
                                  AND te.status = :tenrolstatus
                                  AND tue.timestart <= :tnow1
                                  AND (tue.timeend = 0 OR tue.timeend > :tnow2)
                           )
                    )";
                    $sqlparams['filterteacherid'] = $params['teacherid'];
                    $sqlparams['teacherctxlevel'] = CONTEXT_COURSE;
                    $sqlparams['tuestatus'] = ENROL_USER_ACTIVE;
                    $sqlparams['tenrolstatus'] = ENROL_INSTANCE_ENABLED;
                    $sqlparams['tnow1'] = $now;
                    $sqlparams['tnow2'] = $now;
                }

                if (!empty($params['hideenrolled']) && isloggedin() && !isguestuser()) {
                    require_once($CFG->dirroot . '/course/lib.php');
                    require_once($CFG->libdir . '/enrollib.php');
                    $enrolledcourses = enrol_get_users_courses($USER->id, true, 'id');
                    if (!empty($enrolledcourses)) {
                        $enrolledids = array_keys($enrolledcourses);
                        [$notsql, $notparams] = $DB->get_in_or_equal($enrolledids, SQL_PARAMS_NAMED, 'notin_', false);
                        $sql .= " AND c.id $notsql";
                        $sqlparams = array_merge($sqlparams, $notparams);
                    }
                }

                if ($params['sort'] === 'az') {
                    $sql .= " ORDER BY c.fullname ASC";
                } else if ($params['sort'] === 'za') {
                    $sql .= " ORDER BY c.fullname DESC";
                } else if ($params['sort'] === 'popular') {
                    $sql .= " ORDER BY c.id DESC";
                } else {
                    $sql .= " ORDER BY c.timemodified DESC";
                }

                $courses = $DB->get_records_sql($sql, $sqlparams);

                $cffilters = [];
                if (!empty($params['customfields'])) {
                    $decoded = json_decode($params['customfields'], true);
                    if (is_array($decoded)) {
                        $cffilters = $decoded;
                    }
                }

                // Pre-fetch hidden category paths once so we never leak courses under hidden ancestor categories.
                $hiddencatpaths = [];
                if (!$canviewhiddencats) {
                    $hiddencats = $DB->get_records('course_categories', ['visible' => 0], '', 'id, path');
                    foreach ($hiddencats as $hc) {
                        $hiddencatpaths[] = $hc->path;
                    }
                }

                // Filter visible courses and preload their contexts (ZERO DB queries inside loop).
                $visiblecourses = [];
                $courseids = [];
                $coursecontextids = [];

                foreach ($courses as $course) {
                    if (!empty($course->ctxid)) {
                        \context_helper::preload_from_record($course);
                    }
                    $coursecontext = \context_course::instance($course->id);

                    if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $coursecontext)) {
                        continue;
                    }

                    if (!$canviewhiddencats && !empty($course->category)) {
                        if (empty($course->categoryvisible)) {
                            continue;
                        }
                        $catpath = (string)($course->categorypath ?? '');
                        $hasinvisibleancestor = false;
                        foreach ($hiddencatpaths as $hpath) {
                            if ($catpath === $hpath || strpos($catpath, $hpath . '/') === 0) {
                                $hasinvisibleancestor = true;
                                break;
                            }
                        }
                        if ($hasinvisibleancestor) {
                            continue;
                        }
                    }

                    $visiblecourses[$course->id] = $course;
                    $courseids[] = (int)$course->id;
                    $coursecontextids[(int)$coursecontext->id] = (int)$course->id;
                }

                // Bulk pre-fetch all per-course data before iterating.
                $courseimages = [];
                $enrolledcounts = [];
                $activitycounts = [];
                $customfieldsbycourse = [];
                $teachersbycourse = [];
                $courseprices = [];
                $coursepricetitles = [];
                $courseenrolicons = [];

                if (!empty($courseids)) {
                    [$courseinsql, $courseinparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');
                    $ctxids = array_keys($coursecontextids);
                    [$ctxinsql, $ctxinparams] = $DB->get_in_or_equal($ctxids, SQL_PARAMS_NAMED, 'cctx');

                    // 1. Course overview images (1 query).
                    $overviewfiles = $DB->get_records_select(
                        'files',
                        "contextid $ctxinsql AND component = 'course' AND filearea = 'overviewfiles' AND filename <> '.'",
                        $ctxinparams,
                        'contextid ASC, id ASC',
                        'id, contextid, component, filearea, itemid, filepath, filename, mimetype'
                    );
                    foreach ($overviewfiles as $file) {
                        $cid = $coursecontextids[(int)$file->contextid] ?? 0;
                        if ($cid > 0 && !isset($courseimages[$cid]) && strpos((string)$file->mimetype, 'image/') === 0) {
                            $courseimages[$cid] = \moodle_url::make_pluginfile_url(
                                $file->contextid,
                                $file->component,
                                $file->filearea,
                                null,
                                $file->filepath,
                                $file->filename
                            )->out(false);
                        }
                    }

                    // 2. Enrolled student counts (1 query).
                    $enrolparams = array_merge($courseinparams, [
                        'uestatus' => ENROL_USER_ACTIVE,
                        'enrolstatus' => ENROL_INSTANCE_ENABLED,
                    ]);
                    $enrolledcounts = $DB->get_records_sql_menu(
                        "SELECT e.courseid, COUNT(DISTINCT ue.userid) AS cnt
                           FROM {user_enrolments} ue
                           JOIN {enrol} e ON e.id = ue.enrolid
                           JOIN {user} u ON u.id = ue.userid
                          WHERE e.courseid $courseinsql
                            AND ue.status = :uestatus
                            AND e.status = :enrolstatus
                            AND u.deleted = 0
                            AND u.suspended = 0
                       GROUP BY e.courseid",
                        $enrolparams
                    );

                    // 3. Activity counts (1 query).
                    $cmsql = "SELECT cm.course, COUNT(cm.id) AS cnt
                                FROM {course_modules} cm
                               WHERE cm.course $courseinsql
                                 AND cm.deletioninprogress = 0
                            GROUP BY cm.course";
                    $activitycounts = $DB->get_records_sql_menu($cmsql, $courseinparams);

                    // 4. Custom fields (1 bulk API call).
                    if (class_exists('\\core_customfield\\handler')) {
                        try {
                            $handler = \core_customfield\handler::get_handler('core_course', 'course');
                            $customfieldsbycourse = $handler->get_instances_data($courseids);
                        } catch (\Throwable $e) {
                            debugging('SmartCatalog: Error bulk-reading custom fields - ' . $e->getMessage(), DEBUG_DEVELOPER);
                        }
                    }

                    // 5. Course teachers (1 query with preloaded user contexts, respecting forceloginforprofiles).
                    if (empty($CFG->forceloginforprofiles) || (isloggedin() && !isguestuser())) {
                        $userpicfields = \core_user\fields::for_userpic()->get_sql('u', false, '', '', false)->selects;
                        $uctxselect = \context_helper::get_preload_record_columns_sql('uctx');
                        $now = time();
                        $teacherparams = array_merge($ctxinparams, [
                            'userctxlevel' => CONTEXT_USER,
                            'tuestatus' => ENROL_USER_ACTIVE,
                            'tenrolstatus' => ENROL_INSTANCE_ENABLED,
                            'tnow1' => $now,
                            'tnow2' => $now,
                        ]);
                        $teacherrecords = $DB->get_records_sql(
                            "SELECT ra.id AS raid, ra.contextid AS coursecontextid, $userpicfields, $uctxselect
                               FROM {role_assignments} ra
                               JOIN {context} cctx ON cctx.id = ra.contextid
                               JOIN {role} r ON r.id = ra.roleid
                               JOIN {user} u ON u.id = ra.userid
                          LEFT JOIN {context} uctx ON uctx.instanceid = u.id AND uctx.contextlevel = :userctxlevel
                              WHERE ra.contextid $ctxinsql
                                AND r.archetype IN ('editingteacher', 'teacher')
                                AND u.deleted = 0
                                AND u.suspended = 0
                                AND EXISTS (
                                    SELECT 1
                                      FROM {user_enrolments} ue
                                      JOIN {enrol} e ON e.id = ue.enrolid
                                     WHERE ue.userid = ra.userid
                                       AND e.courseid = cctx.instanceid
                                       AND ue.status = :tuestatus
                                       AND e.status = :tenrolstatus
                                       AND ue.timestart <= :tnow1
                                       AND (ue.timeend = 0 OR ue.timeend > :tnow2)
                                )
                           ORDER BY ra.contextid ASC, r.sortorder ASC, u.lastname ASC, u.firstname ASC",
                            $teacherparams
                        );
                        $seenteachers = [];
                        foreach ($teacherrecords as $tr) {
                            $cid = $coursecontextids[(int)$tr->coursecontextid] ?? 0;
                            if ($cid <= 0) {
                                continue;
                            }
                            if (isset($seenteachers[$cid][$tr->id])) {
                                continue;
                            }
                            if (isset($teachersbycourse[$cid]) && count($teachersbycourse[$cid]) >= 3) {
                                continue;
                            }
                            $seenteachers[$cid][$tr->id] = true;
                            if (!empty($tr->ctxid)) {
                                \context_helper::preload_from_record($tr);
                            }
                            $upic = new \user_picture($tr);
                            $upic->size = 100;
                            $teachersbycourse[$cid][] = [
                                'id' => (int)$tr->id,
                                'name' => util::clean_utf8(fullname($tr)),
                                'imageurl' => $upic->get_url($PAGE)->out(false),
                            ];
                        }
                    }

                    // 6. Bulk-fetch enabled enrolment instances for course pricing and standard enrolment icons (1 query).
                    require_once($CFG->libdir . '/enrollib.php');
                    $enrolrecords = $DB->get_records_select(
                        'enrol',
                        "courseid $courseinsql AND status = :enrolstatus",
                        array_merge($courseinparams, ['enrolstatus' => ENROL_INSTANCE_ENABLED]),
                        'courseid ASC, sortorder ASC'
                    );
                    $enrolinstancesbycourse = [];
                    $trophyinstanceids = [];
                    foreach ($enrolrecords as $inst) {
                        $enrolinstancesbycourse[(int)$inst->courseid][] = $inst;
                        if ($inst->enrol === 'trophy') {
                            $trophyinstanceids[] = (int)$inst->id;
                        }
                    }
                    $trophyrecords = [];
                    if (!empty($trophyinstanceids) && $DB->get_manager()->table_exists('enrol_trophy')) {
                        $trophyrecords = $DB->get_records_list(
                            'enrol_trophy',
                            'instance',
                            $trophyinstanceids,
                            '',
                            'instance, costmode, creditrequired, medalrequired'
                        );
                    }
                    $noniconplugins = [
                        'manual', 'cohort', 'meta', 'category', 'database',
                        'flatfile', 'imsenterprise', 'ldap', 'lti',
                    ];
                    $enrolfaicons = [
                        'trophy' => 'fa-trophy',
                        'self' => 'fa-unlock-alt',
                        'guest' => 'fa-user-secret',
                        'wallet' => 'fa-credit-card',
                        'paypal' => 'fa-credit-card',
                        'fee' => 'fa-money',
                        'apply' => 'fa-file-text-o',
                        'auto' => 'fa-bolt',
                        'badgeenrol' => 'fa-certificate',
                    ];
                    $enabledplugins = enrol_get_plugins(true);
                    $now = time();
                    $currencysymbols = [
                        'USD' => '$',
                        'EUR' => '€',
                        'GBP' => '£',
                        'JPY' => '¥',
                        'TRY' => '₺',
                        'INR' => '₹',
                        'RUB' => '₽',
                        'KRW' => '₩',
                    ];
                    $stringmgr = get_string_manager();

                    foreach ($enrolinstancesbycourse as $cid => $instances) {
                        $byplugin = [];
                        $primarypaidplugin = null;
                        foreach ($instances as $inst) {
                            $byplugin[$inst->enrol][] = $inst;
                            $cost = $inst->cost ?? '';
                            $expired = !empty($inst->enrolenddate) && (int)$inst->enrolenddate < $now;
                            if (!$expired && $cost !== '' && is_numeric($cost) && (float)$cost > 0) {
                                if (!isset($courseprices[$cid])) {
                                    $primarypaidplugin = $inst->enrol;
                                    $amount = (float)$cost;
                                    $amountstr = ($amount == floor($amount))
                                        ? (string)(int)$amount
                                        : number_format($amount, 2, '.', '');
                                    $currency = strtoupper(trim((string)($inst->currency ?? '')));
                                    if ($currency === '') {
                                        $currency = strtoupper(trim((string)get_config('enrol_' . $inst->enrol, 'currency')));
                                    }
                                    $unit = $currencysymbols[$currency] ?? $currency;
                                    $courseprices[$cid] = util::clean_utf8(
                                        $unit !== '' ? $amountstr . ' ' . $unit : $amountstr
                                    );

                                    $pricetitle = '';
                                    if (!empty($inst->name)) {
                                        $pricetitle = util::format_mlang_string($inst->name, $context);
                                    }
                                    if ($pricetitle === '' && isset($enabledplugins[$inst->enrol])) {
                                        try {
                                            $paidicons = $enabledplugins[$inst->enrol]->get_info_icons([$inst]);
                                            if (!empty($paidicons) && is_array($paidicons)) {
                                                $firsticon = reset($paidicons);
                                                if ($firsticon instanceof \pix_icon) {
                                                    $pricetitle = (string)(
                                                        $firsticon->attributes['title']
                                                        ?? $firsticon->attributes['alt']
                                                        ?? ''
                                                    );
                                                }
                                            }
                                        } catch (\Throwable $pe) {
                                            $pricetitle = '';
                                        }
                                    }
                                    if (
                                        $pricetitle === ''
                                        && $stringmgr->string_exists('pluginname', 'enrol_' . $inst->enrol)
                                    ) {
                                        $pricetitle = get_string('pluginname', 'enrol_' . $inst->enrol);
                                    }
                                    $coursepricetitles[$cid] = util::clean_utf8($pricetitle);
                                }
                            }
                        }

                        $icons = [];
                        foreach ($enabledplugins as $pluginname => $plugin) {
                            if (empty($byplugin[$pluginname]) || $pluginname === $primarypaidplugin) {
                                continue;
                            }
                            try {
                                $pixicons = $plugin->get_info_icons($byplugin[$pluginname]);
                                if (!empty($pixicons) && is_array($pixicons)) {
                                    foreach ($pixicons as $pixicon) {
                                        $title = '';
                                        if ($pixicon instanceof \pix_icon) {
                                            $title = (string)(
                                                $pixicon->attributes['title']
                                                ?? $pixicon->attributes['alt']
                                                ?? ''
                                            );
                                        }
                                        if (
                                            $title === ''
                                            && $stringmgr->string_exists('pluginname', 'enrol_' . $pluginname)
                                        ) {
                                            $title = get_string('pluginname', 'enrol_' . $pluginname);
                                        }
                                        $icons[] = [
                                            'html' => util::clean_utf8($OUTPUT->render($pixicon)),
                                            'title' => util::clean_utf8($title),
                                        ];
                                    }
                                } else if (!in_array($pluginname, $noniconplugins, true)) {
                                    $firstinst = null;
                                    foreach ($byplugin[$pluginname] as $cand) {
                                        $expired = !empty($cand->enrolenddate) && (int)$cand->enrolenddate < $now;
                                        $closed = isset($cand->customint6) && (string)$cand->customint6 === '0';
                                        if (!$expired && !$closed) {
                                            $firstinst = $cand;
                                            break;
                                        }
                                    }
                                    if ($firstinst !== null) {
                                        if (!empty($firstinst->name)) {
                                            $title = util::format_mlang_string($firstinst->name, $context);
                                        } else if ($stringmgr->string_exists('pluginname', 'enrol_' . $pluginname)) {
                                            $title = get_string('pluginname', 'enrol_' . $pluginname);
                                        } else {
                                            $title = $pluginname;
                                        }
                                        if ($pluginname === 'trophy' && isset($trophyrecords[$firstinst->id])) {
                                            $trec = $trophyrecords[$firstinst->id];
                                            if (($trec->costmode ?? '') === 'medal_only') {
                                                $title .= ' (' . (int)$trec->medalrequired . ')';
                                            } else {
                                                $ptslabel = $stringmgr->string_exists('points_label', 'enrol_trophy')
                                                    ? get_string('points_label', 'enrol_trophy')
                                                    : 'Points';
                                                $title .= ' (' . (int)$trec->creditrequired . ' ' . $ptslabel . ')';
                                            }
                                        }
                                        $haspluginicon = $PAGE->theme->resolve_image_location(
                                            'icon',
                                            'enrol_' . $pluginname
                                        );
                                        if ($haspluginicon) {
                                            $fallbackhtml = $OUTPUT->render(
                                                new \pix_icon('icon', $title, 'enrol_' . $pluginname)
                                            );
                                        } else {
                                            $faclass = $enrolfaicons[$pluginname] ?? 'fa-sign-in';
                                            $fallbackhtml = '<i class="fa ' . $faclass . '" aria-hidden="true"></i>';
                                        }
                                        $icons[] = [
                                            'html' => util::clean_utf8($fallbackhtml),
                                            'title' => util::clean_utf8($title),
                                        ];
                                    }
                                }
                            } catch (\Throwable $ie) {
                                debugging(
                                    'SmartCatalog: Error rendering enrol icon for ' . $pluginname . ' - ' . $ie->getMessage(),
                                    DEBUG_DEVELOPER
                                );
                            }
                        }
                        $courseenrolicons[$cid] = $icons;
                    }
                }

                $dateformat = get_string('strftimedatefullshort', 'langconfig');
                $defaultcourseimg = $OUTPUT->image_url('i/course')->out(false);

                foreach ($visiblecourses as $course) {
                    try {
                        $coursecontext = \context_course::instance($course->id);

                        $imageurl = $courseimages[$course->id] ?? '';
                        $isfallback = false;
                        if ($imageurl === '') {
                            $imageurl = $defaultcourseimg;
                            $isfallback = true;
                        }

                        $enrolledcount = isset($enrolledcounts[$course->id]) ? (int)$enrolledcounts[$course->id] : 0;
                        $activitycount = isset($activitycounts[$course->id]) ? (int)$activitycounts[$course->id] : 0;

                        $categoryname = '';
                        if (!empty($course->categoryname)) {
                            $categoryname = util::format_mlang_string($course->categoryname, $coursecontext);
                        }

                        $lastupdated = userdate($course->timemodified, $dateformat);

                        // Process pre-fetched custom fields for filtering and skills display.
                        $skillitems = [];
                        $hasskills = false;
                        $datas = $customfieldsbycourse[$course->id] ?? [];

                        if (!empty($cffilters)) {
                            $passedallfilters = true;
                            foreach ($cffilters as $filtershortname => $filtervalues) {
                                if (empty($filtervalues)) {
                                    continue;
                                }

                                $matched = false;
                                $fieldfound = false;
                                foreach ($datas as $data) {
                                    try {
                                        if ($data->get_field()->get('shortname') === $filtershortname) {
                                            $fieldfound = true;
                                            $fieldtype = $data->get_field()->get('type');
                                            $val = '';
                                            try {
                                                $rawval = $data->get_value();
                                                if (is_scalar($rawval) || (is_object($rawval) && method_exists($rawval, '__toString'))) {
                                                    $val = (string)$rawval;
                                                }
                                            } catch (\Throwable $ve) {
                                                $val = '';
                                            }

                                            $exp = '';
                                            try {
                                                $rawexp = $data->export_value();
                                                if (is_scalar($rawexp) || (is_object($rawexp) && method_exists($rawexp, '__toString'))) {
                                                    $exp = trim(strip_tags((string)$rawexp));
                                                }
                                            } catch (\Throwable $ee) {
                                                $exp = '';
                                            }

                                            $decoded = htmlspecialchars_decode($exp, ENT_QUOTES);
                                            $valtokens = ($fieldtype === 'multivalue' && $val !== '')
                                                ? array_map('trim', explode(',', $val))
                                                : [$val];
                                            $decodedtokens = ($fieldtype === 'multivalue' && $decoded !== '')
                                                ? array_map('trim', explode(',', $decoded))
                                                : [$decoded];

                                            foreach ($filtervalues as $req) {
                                                $req = (string)$req;
                                                $reqfiltered = util::format_mlang_string($req, $coursecontext);
                                                $reqdecoded = htmlspecialchars_decode($req, ENT_QUOTES);

                                                if (
                                                    $val === $req
                                                    || $exp === $req
                                                    || $decoded === $req
                                                    || $decoded === $reqdecoded
                                                    || ($reqfiltered !== '' && ($exp === $reqfiltered || $decoded === $reqfiltered))
                                                    || in_array($req, $valtokens, true)
                                                    || in_array($req, $decodedtokens, true)
                                                    || ($reqfiltered !== '' && in_array($reqfiltered, $decodedtokens, true))
                                                    || ($fieldtype === 'checkbox' && $req === '0' && ($val === '' || $val === '0'))
                                                ) {
                                                    $matched = true;
                                                    break 2;
                                                }
                                            }
                                        }
                                    } catch (\Throwable $cfex) {
                                        continue;
                                    }
                                }
                                if (!$matched && !$fieldfound) {
                                    foreach ($filtervalues as $req) {
                                        if ((string)$req === '0') {
                                            $matched = true;
                                            break;
                                        }
                                    }
                                }
                                if (!$matched) {
                                    $passedallfilters = false;
                                    break;
                                }
                            }
                            if (!$passedallfilters) {
                                continue;
                            }
                        }

                        foreach ($datas as $data) {
                            try {
                                $field = $data->get_field();
                                $shortname = strtolower($field->get('shortname'));
                                if (
                                    strpos($shortname, 'skill') !== false
                                    || strpos($shortname, 'learn') !== false
                                    || strpos($shortname, 'objective') !== false
                                ) {
                                    $value = '';
                                    try {
                                        $rawval = $data->get_value();
                                        if (
                                            $rawval !== null
                                            && $rawval !== ''
                                            && (is_scalar($rawval) || (is_object($rawval) && method_exists($rawval, '__toString')))
                                        ) {
                                            $value = (string)$rawval;
                                        }
                                    } catch (\Throwable $ve) {
                                        $value = '';
                                    }

                                    if ($value === '') {
                                        try {
                                            $rawexp = $data->export_value();
                                            if (
                                                $rawexp !== null
                                                && $rawexp !== ''
                                                && (is_scalar($rawexp) || (is_object($rawexp) && method_exists($rawexp, '__toString')))
                                            ) {
                                                $value = (string)$rawexp;
                                            }
                                        } catch (\Throwable $ee) {
                                            $value = '';
                                        }
                                    }

                                    if (trim($value) !== '') {
                                        $rawhtml = util::format_mlang_text($value, $coursecontext, \FORMAT_HTML);
                                        if (trim($rawhtml) !== '') {
                                            $rawlines = [];
                                            if (preg_match_all('/<li[^>]*>(.*?)<\/li>/si', $rawhtml, $matches)) {
                                                $rawlines = $matches[1];
                                            } else {
                                                $prepared = preg_replace('/<\/(p|div|section|article|tr|h[1-6])\s*>/i', "\n", $rawhtml);
                                                $prepared = preg_replace('/<br\s*\/?>/i', "\n", $prepared);
                                                $rawlines = preg_split('/\r\n|\r|\n/', strip_tags($prepared), -1, PREG_SPLIT_NO_EMPTY);
                                            }

                                            foreach ($rawlines as $line) {
                                                $clean = strip_tags((string)$line);
                                                $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                                // UTF-8 safe removal of leading bullets/dashes/whitespace.
                                                $clean = preg_replace('/^[\s\x{2022}\x{00B7}\x{2013}\x{2014}\*\-]+/u', '', $clean);
                                                $clean = util::clean_utf8(trim($clean));
                                                if ($clean !== '') {
                                                    $skillitems[] = ['text' => $clean];
                                                }
                                            }
                                            $hasskills = !empty($skillitems);
                                            if ($hasskills) {
                                                break;
                                            }
                                        }
                                    }
                                }
                            } catch (\Throwable $skillerr) {
                                debugging(
                                    'SmartCatalog: Error parsing skill field on course ' . $course->id . ' - ' . $skillerr->getMessage(),
                                    DEBUG_DEVELOPER
                                );
                            }
                        }

                        $summaryhtml = '';
                        if (!empty($course->summary)) {
                            $rewrittensummary = \file_rewrite_pluginfile_urls(
                                $course->summary,
                                'pluginfile.php',
                                $coursecontext->id,
                                'course',
                                'summary',
                                null
                            );
                            $summaryhtml = util::clean_utf8(
                                util::format_mlang_text($rewrittensummary, $coursecontext, (int)($course->summaryformat ?? \FORMAT_HTML))
                            );
                        }
                        $popupcontent = $hasskills ? '' : $summaryhtml;

                        $enrolledlabel = '';
                        if ($enrolledcount === 1) {
                            $enrolledlabel = get_string('enrolled_student_one', 'local_smartcatalog');
                        } else if ($enrolledcount > 1) {
                            $enrolledlabel = get_string('enrolled_students_count', 'local_smartcatalog', $enrolledcount);
                        }
                        $activitylabel = '';
                        if ($activitycount === 1) {
                            $activitylabel = get_string('activity_one', 'local_smartcatalog');
                        } else if ($activitycount > 1) {
                            $activitylabel = get_string('activities_count', 'local_smartcatalog', $activitycount);
                        }

                        $items[] = [
                            'id' => (int)$course->id,
                            'name' => util::clean_utf8(util::format_mlang_string($course->fullname, $coursecontext)),
                            'description' => $summaryhtml,
                            'imageurl' => $imageurl,
                            'isfallback' => (bool)$isfallback,
                            'enrolledcount' => $enrolledcount,
                            'enrolledlabel' => $enrolledlabel,
                            'lastupdated' => util::clean_utf8((string)$lastupdated),
                            'activitycount' => $activitycount,
                            'activitylabel' => $activitylabel,
                            'categoryname' => util::clean_utf8((string)$categoryname),
                            'hasskills' => (bool)$hasskills,
                            'skillitems' => $skillitems,
                            'popupcontent' => $popupcontent,
                            'teachers' => $teachersbycourse[$course->id] ?? [],
                            'price' => $courseprices[$course->id] ?? '',
                            'pricetitle' => $coursepricetitles[$course->id] ?? '',
                            'hasprice' => !empty($courseprices[$course->id]),
                            'enrolicons' => $courseenrolicons[$course->id] ?? [],
                            'hasenrolicons' => !empty($courseenrolicons[$course->id]),
                        ];
                    } catch (\Throwable $courseerr) {
                        debugging(
                            'SmartCatalog: Error processing course ' . ($course->id ?? 0) . ' - ' . $courseerr->getMessage(),
                            DEBUG_DEVELOPER
                        );
                        if (!empty($course->visible)) {
                            $fallbackname = util::clean_utf8(strip_tags((string)($course->fullname ?? 'Course')));
                            $fallbackdesc = util::clean_utf8((string)($course->summary ?? ''));
                            $items[] = [
                                'id' => (int)($course->id ?? 0),
                                'name' => $fallbackname,
                                'description' => $fallbackdesc,
                                'imageurl' => $defaultcourseimg,
                                'isfallback' => true,
                                'enrolledcount' => 0,
                                'enrolledlabel' => '',
                                'lastupdated' => '',
                                'activitycount' => 0,
                                'activitylabel' => '',
                                'categoryname' => '',
                                'hasskills' => false,
                                'skillitems' => [],
                                'popupcontent' => $fallbackdesc,
                                'teachers' => [],
                                'price' => '',
                                'pricetitle' => '',
                                'hasprice' => false,
                                'enrolicons' => [],
                                'hasenrolicons' => false,
                            ];
                        }
                    }
                }

                if ($params['sort'] === 'az') {
                    \core_collator::asort_array_of_arrays_by_key($items, 'name');
                    $items = array_values($items);
                } else if ($params['sort'] === 'za') {
                    \core_collator::asort_array_of_arrays_by_key($items, 'name');
                    $items = array_values(array_reverse($items));
                } else if ($params['sort'] === 'popular') {
                    usort($items, function ($a, $b) {
                        return $b['enrolledcount'] <=> $a['enrolledcount'];
                    });
                }
            } else if ($params['type'] === 'program') {
                if (!util::is_programs_available()) {
                    return [
                        'items' => [],
                        'totalcount' => 0,
                        'hasmore' => false,
                        'page' => $page,
                        'perpage' => $perpage,
                    ];
                }

                $sql = "SELECT p.*, pa.id AS allocationid, pa.timecompleted, pa.itemscompleted
                          FROM {tool_muprog_program} p
                     LEFT JOIN {tool_muprog_allocation} pa
                            ON pa.programid = p.id
                           AND pa.userid = :userid1
                           AND pa.archived = 0
                         WHERE p.archived = 0
                           AND (p.publicaccess = 1 OR pa.id IS NOT NULL OR EXISTS (
                               SELECT cm.id
                                 FROM {cohort_members} cm
                                 JOIN {tool_muprog_cohort} pc ON pc.cohortid = cm.cohortid
                                WHERE cm.userid = :userid2 AND pc.programid = p.id
                           ))";

                $sqlparams = ['userid1' => $USER->id, 'userid2' => $USER->id];

                if (!empty($params['hideenrolled']) && isloggedin() && !isguestuser()) {
                    $sql .= " AND pa.id IS NULL";
                }

                if (!empty($params['search'])) {
                    $sql .= " AND (" . $DB->sql_like('p.fullname', ':search1', false, false)
                        . " OR " . $DB->sql_like('p.description', ':search2', false, false) . ")";
                    $escapedsearch = '%' . $DB->sql_like_escape($params['search']) . '%';
                    $sqlparams['search1'] = $escapedsearch;
                    $sqlparams['search2'] = $escapedsearch;
                }

                if ($params['sort'] === 'za') {
                    $sql .= " ORDER BY p.fullname DESC";
                } else {
                    $sql .= " ORDER BY p.fullname ASC";
                }

                $programs = $DB->get_records_sql($sql, $sqlparams);
                $defaultcourseimg = $OUTPUT->image_url('i/course')->out(false);

                foreach ($programs as $program) {
                    $imageurl = '';
                    if (!empty($program->presentationjson)) {
                        $pres = json_decode($program->presentationjson);
                        if (!empty($pres->image)) {
                            $imageurl = \moodle_url::make_pluginfile_url(
                                $context->id,
                                'tool_muprog',
                                'image',
                                $program->id,
                                '/',
                                ltrim($pres->image, '/')
                            )->out(false);
                        }
                    }

                    if ($imageurl === '') {
                        $imageurl = $defaultcourseimg;
                    }

                    $formatteddesc = util::format_mlang_text(
                        $program->description,
                        $context,
                        (int)($program->descriptionformat ?? \FORMAT_HTML)
                    );

                    $items[] = [
                        'id' => (int)$program->id,
                        'name' => util::format_mlang_string($program->fullname, $context),
                        'description' => $formatteddesc,
                        'imageurl' => $imageurl,
                        'itemscount' => (int)$program->itemscount,
                        'isallocated' => !empty($program->allocationid),
                        'allocationcompleted' => !empty($program->timecompleted),
                        'popupcontent' => $formatteddesc,
                        'hasskills' => false,
                        'skillitems' => [],
                    ];
                }
            } else if ($params['type'] === 'teacher') {
                if (!empty($CFG->forceloginforprofiles) && (!isloggedin() || isguestuser())) {
                    return [
                        'items' => [],
                        'totalcount' => 0,
                        'hasmore' => false,
                        'page' => $page,
                        'perpage' => $perpage,
                    ];
                }

                $userfields = \core_user\fields::for_userpic()->get_sql('u', false, '', '', false)->selects;
                $uctxselect = \context_helper::get_preload_record_columns_sql('uctx');
                $now = time();
                $sql = "SELECT $userfields, u.description, u.descriptionformat, $uctxselect
                          FROM {user} u
                     LEFT JOIN {context} uctx ON uctx.instanceid = u.id AND uctx.contextlevel = :contextuser
                         WHERE u.deleted = 0
                           AND u.suspended = 0
                           AND EXISTS (
                               SELECT 1
                                 FROM {role_assignments} ra
                                 JOIN {role} r ON r.id = ra.roleid
                                 JOIN {context} ctx ON ctx.id = ra.contextid
                                 JOIN {enrol} e ON e.courseid = ctx.instanceid AND e.status = :tenrolstatus
                                 JOIN {user_enrolments} ue ON ue.enrolid = e.id AND ue.userid = ra.userid
                                WHERE ra.userid = u.id
                                  AND r.archetype IN ('editingteacher', 'teacher')
                                  AND ctx.contextlevel = :contextcourse
                                  AND ue.status = :tuestatus
                                  AND ue.timestart <= :tnow1
                                  AND (ue.timeend = 0 OR ue.timeend > :tnow2)
                           )";
                $teachersqlparams = [
                    'contextuser' => CONTEXT_USER,
                    'contextcourse' => CONTEXT_COURSE,
                    'tenrolstatus' => ENROL_INSTANCE_ENABLED,
                    'tuestatus' => ENROL_USER_ACTIVE,
                    'tnow1' => $now,
                    'tnow2' => $now,
                ];

                if (!empty($params['search'])) {
                    $escapedsearch = '%' . $DB->sql_like_escape($params['search']) . '%';
                    $fullnameexpr = $DB->sql_fullname('u.firstname', 'u.lastname');
                    $sql .= " AND (" . $DB->sql_like('u.firstname', ':tsearch1', false, false)
                        . " OR " . $DB->sql_like('u.lastname', ':tsearch2', false, false)
                        . " OR " . $DB->sql_like($fullnameexpr, ':tsearch3', false, false) . ")";
                    $teachersqlparams['tsearch1'] = $escapedsearch;
                    $teachersqlparams['tsearch2'] = $escapedsearch;
                    $teachersqlparams['tsearch3'] = $escapedsearch;
                }

                if ($params['sort'] === 'za') {
                    $sql .= " ORDER BY u.firstname DESC, u.lastname DESC";
                } else {
                    $sql .= " ORDER BY u.firstname ASC, u.lastname ASC";
                }

                $users = $DB->get_records_sql($sql, $teachersqlparams);

                foreach ($users as $user) {
                    if (!empty($user->ctxid)) {
                        \context_helper::preload_from_record($user);
                    }
                    $usercontext = \context_user::instance($user->id);
                    $userpicture = new \user_picture($user);
                    $userpicture->size = 150;
                    $imageurl = $userpicture->get_url($PAGE)->out(false);

                    $desc = '';
                    if (!empty($user->description)) {
                        $rewrittendesc = \file_rewrite_pluginfile_urls(
                            $user->description,
                            'pluginfile.php',
                            $usercontext->id,
                            'user',
                            'profile',
                            null
                        );
                        $desc = util::format_mlang_text($rewrittendesc, $usercontext, (int)($user->descriptionformat ?? \FORMAT_HTML));
                    }

                    $items[] = [
                        'id' => (int)$user->id,
                        'name' => util::clean_utf8(\fullname($user)),
                        'description' => util::clean_utf8($desc),
                        'imageurl' => $imageurl,
                    ];
                }
            }

            $items = array_values($items);
            foreach ($items as &$it) {
                if (!empty($it['skillitems']) && is_array($it['skillitems'])) {
                    $it['skillitems'] = array_values($it['skillitems']);
                }
                if (!empty($it['teachers']) && is_array($it['teachers'])) {
                    $it['teachers'] = array_values($it['teachers']);
                }
                if (!empty($it['enrolicons']) && is_array($it['enrolicons'])) {
                    $it['enrolicons'] = array_values($it['enrolicons']);
                }
            }
            unset($it);

            $totalcount = count($items);
            if ($perpage > 0) {
                $items = array_slice($items, $page * $perpage, $perpage);
            }
            $hasmore = ($perpage > 0) && (($page * $perpage + count($items)) < $totalcount);

            return [
                'items' => $items,
                'totalcount' => $totalcount,
                'hasmore' => $hasmore,
                'page' => $page,
                'perpage' => $perpage,
            ];
        } finally {
            if ($oldforcelang !== null) {
                if (empty($oldforcelang)) {
                    force_current_language(null);
                    global $SESSION;
                    unset($SESSION->forcelang);
                } else {
                    force_current_language($oldforcelang);
                }
            }
        }
    }

    /**
     * Return structure definition for get_items.
     *
     * @return external_single_structure
     */
    public static function get_items_returns() {
        return new external_single_structure([
            'items' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(\PARAM_INT, 'ID of the item'),
                    'name' => new external_value(\PARAM_RAW, 'Name of the item'),
                    'description' => new external_value(\PARAM_RAW, 'Description'),
                    'imageurl' => new external_value(\PARAM_RAW, 'Image URL'),
                    'isfallback' => new external_value(\PARAM_BOOL, 'Is fallback image', \VALUE_OPTIONAL),
                    'enrolledcount' => new external_value(\PARAM_INT, 'Number of enrolled students', \VALUE_OPTIONAL),
                    'enrolledlabel' => new external_value(\PARAM_RAW, 'Formatted enrolled students label', \VALUE_OPTIONAL),
                    'lastupdated' => new external_value(\PARAM_RAW, 'Last updated date', \VALUE_OPTIONAL),
                    'activitycount' => new external_value(\PARAM_INT, 'Number of activities', \VALUE_OPTIONAL),
                    'activitylabel' => new external_value(\PARAM_RAW, 'Formatted activities label', \VALUE_OPTIONAL),
                    'itemscount' => new external_value(\PARAM_INT, 'Number of program items', \VALUE_OPTIONAL),
                    'isallocated' => new external_value(\PARAM_BOOL, 'Whether the user is enrolled', \VALUE_OPTIONAL),
                    'allocationcompleted' => new external_value(\PARAM_BOOL, 'Whether the user has completed it', \VALUE_OPTIONAL),
                    'categoryname' => new external_value(\PARAM_RAW, 'Category name', \VALUE_OPTIONAL),
                    'hasskills' => new external_value(\PARAM_BOOL, 'Whether skills/what you will learn is available', \VALUE_OPTIONAL),
                    'skillitems' => new external_multiple_structure(
                        new external_single_structure([
                            'text' => new external_value(\PARAM_RAW, 'Skill item text'),
                        ]),
                        'List of skill items',
                        \VALUE_OPTIONAL
                    ),
                    'popupcontent' => new external_value(\PARAM_RAW, 'Popup content (summary fallback)', \VALUE_OPTIONAL),
                    'teachers' => new external_multiple_structure(
                        new external_single_structure([
                            'id' => new external_value(\PARAM_INT, 'Teacher user ID'),
                            'name' => new external_value(\PARAM_RAW, 'Teacher full name'),
                            'imageurl' => new external_value(\PARAM_RAW, 'Teacher profile image URL'),
                        ]),
                        'Course teachers',
                        \VALUE_OPTIONAL
                    ),
                    'price' => new external_value(\PARAM_RAW, 'Formatted course price if paid', \VALUE_OPTIONAL),
                    'pricetitle' => new external_value(\PARAM_RAW, 'Tooltip details for paid enrolment', \VALUE_OPTIONAL),
                    'hasprice' => new external_value(\PARAM_BOOL, 'Whether the course has a price', \VALUE_OPTIONAL),
                    'enrolicons' => new external_multiple_structure(
                        new external_single_structure([
                            'html' => new external_value(\PARAM_RAW, 'Rendered enrolment icon HTML'),
                            'title' => new external_value(\PARAM_RAW, 'Enrolment icon tooltip'),
                        ]),
                        'Other course enrolment method icons',
                        \VALUE_OPTIONAL
                    ),
                    'hasenrolicons' => new external_value(\PARAM_BOOL, 'Whether the course has other enrolment icons', \VALUE_OPTIONAL),
                ])
            ),
            'totalcount' => new external_value(\PARAM_INT, 'Total matching items', \VALUE_OPTIONAL),
            'hasmore' => new external_value(\PARAM_BOOL, 'Whether more items exist', \VALUE_OPTIONAL),
            'page' => new external_value(\PARAM_INT, 'Current 0-indexed page', \VALUE_OPTIONAL),
            'perpage' => new external_value(\PARAM_INT, 'Items per page', \VALUE_OPTIONAL),
        ]);
    }

    /**
     * Parameter definition for get_subcategories.
     *
     * @return external_function_parameters
     */
    public static function get_subcategories_parameters() {
        return new external_function_parameters([
            'categoryid' => new external_value(\PARAM_INT, 'Parent category ID (0 for top-level)'),
            'lang' => new external_value(\PARAM_LANG, 'Language code', \VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Get direct subcategories and hierarchical course counts for a parent category.
     *
     * @param int $categoryid Parent category ID.
     * @param string $lang Language code.
     * @return array
     */
    public static function get_subcategories($categoryid, $lang = '') {
        global $DB, $PAGE;

        if (!$PAGE->has_set_url()) {
            $PAGE->set_url(new \moodle_url('/'));
        }

        $params = self::validate_parameters(self::get_subcategories_parameters(), [
            'categoryid' => $categoryid,
            'lang' => $lang,
        ]);

        $oldforcelang = null;
        if (!empty($params['lang'])) {
            $oldforcelang = force_current_language($params['lang']);
        }

        try {
            $context = self::validate_catalog_access();

            $subcategories = [];
            $parentinfo = null;

            $hierarchy = util::get_visible_category_hierarchy();
            $allcats = $hierarchy['categories'];
            $totalcounts = $hierarchy['totalcounts'];

            $targetcats = [];
            $parentcat = null;
            if (!empty($params['categoryid']) && isset($allcats[$params['categoryid']])) {
                $parentcat = $allcats[$params['categoryid']];
                $targetcats[$parentcat->id] = $parentcat;
            }

            $childcats = $hierarchy['children'][(int)$params['categoryid']] ?? [];
            foreach ($childcats as $cat) {
                $targetcats[$cat->id] = $cat;
            }

            $imageurls = util::get_category_image_urls($targetcats);

            if ($parentcat !== null) {
                $parentinfo = [
                    'id' => (int)$parentcat->id,
                    'name' => util::format_mlang_string($parentcat->name, $context),
                    'coursecount' => $totalcounts[(int)$parentcat->id] ?? 0,
                    'imageurl' => $imageurls[(int)$parentcat->id] ?? '',
                ];
            }

            foreach ($childcats as $cat) {
                $subcategories[] = [
                    'id' => (int)$cat->id,
                    'name' => util::format_mlang_string($cat->name, $context),
                    'coursecount' => $totalcounts[(int)$cat->id] ?? 0,
                    'imageurl' => $imageurls[(int)$cat->id] ?? '',
                ];
            }

            $result = ['categories' => $subcategories];
            if ($parentinfo !== null) {
                $result['parent'] = $parentinfo;
            }

            return $result;
        } finally {
            if ($oldforcelang !== null) {
                if (empty($oldforcelang)) {
                    force_current_language(null);
                    global $SESSION;
                    unset($SESSION->forcelang);
                } else {
                    force_current_language($oldforcelang);
                }
            }
        }
    }

    /**
     * Return structure definition for get_subcategories.
     *
     * @return external_single_structure
     */
    public static function get_subcategories_returns() {
        return new external_single_structure([
            'categories' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(\PARAM_INT, 'Category ID'),
                    'name' => new external_value(\PARAM_RAW, 'Category name'),
                    'coursecount' => new external_value(\PARAM_INT, 'Course count', \VALUE_OPTIONAL),
                    'imageurl' => new external_value(\PARAM_RAW, 'Category image URL', \VALUE_OPTIONAL),
                ])
            ),
            'parent' => new external_single_structure([
                'id' => new external_value(\PARAM_INT, 'Parent category ID'),
                'name' => new external_value(\PARAM_RAW, 'Parent category name'),
                'coursecount' => new external_value(\PARAM_INT, 'Course count', \VALUE_OPTIONAL),
                'imageurl' => new external_value(\PARAM_RAW, 'Parent category image URL', \VALUE_OPTIONAL),
            ], 'Parent category info', \VALUE_OPTIONAL),
        ]);
    }

    /**
     * Parameter definition for get_category_tree.
     *
     * @return external_function_parameters
     */
    public static function get_category_tree_parameters() {
        return new external_function_parameters([
            'categoryid' => new external_value(\PARAM_INT, 'Category ID'),
            'lang' => new external_value(\PARAM_LANG, 'Language code', \VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Get full hierarchical category tree for hover popover preview.
     *
     * @param int $categoryid Root category ID.
     * @param string $lang Language code.
     * @return array
     */
    public static function get_category_tree($categoryid, $lang = '') {
        global $PAGE;

        if (!$PAGE->has_set_url()) {
            $PAGE->set_url(new \moodle_url('/'));
        }

        $params = self::validate_parameters(self::get_category_tree_parameters(), [
            'categoryid' => $categoryid,
            'lang' => $lang,
        ]);

        $oldforcelang = null;
        if (!empty($params['lang'])) {
            $oldforcelang = force_current_language($params['lang']);
        }

        try {
            $context = self::validate_catalog_access();
            $data = util::get_category_tree($params['categoryid'], $context);

            return [
                'categoryid' => (int)($data['id'] ?? $params['categoryid']),
                'name' => (string)($data['name'] ?? ''),
                'totalcourses' => (int)($data['totalcourses'] ?? 0),
                'categoriescount' => (int)($data['categoriescount'] ?? 0),
                'hascontent' => !empty($data['hascontent']),
                'treejson' => json_encode($data['tree'] ?? null),
            ];
        } finally {
            if ($oldforcelang !== null) {
                if (empty($oldforcelang)) {
                    force_current_language(null);
                    global $SESSION;
                    unset($SESSION->forcelang);
                } else {
                    force_current_language($oldforcelang);
                }
            }
        }
    }

    /**
     * Return structure definition for get_category_tree.
     *
     * @return external_single_structure
     */
    public static function get_category_tree_returns() {
        return new external_single_structure([
            'categoryid' => new external_value(\PARAM_INT, 'Category ID'),
            'name' => new external_value(\PARAM_RAW, 'Category name'),
            'totalcourses' => new external_value(\PARAM_INT, 'Total course count across subtree'),
            'categoriescount' => new external_value(\PARAM_INT, 'Number of subcategories'),
            'hascontent' => new external_value(\PARAM_BOOL, 'Whether category has subcategories or courses'),
            'treejson' => new external_value(\PARAM_RAW, 'JSON encoded hierarchical tree of subcategories and courses'),
        ]);
    }
}
