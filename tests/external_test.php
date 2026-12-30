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

namespace local_smartcatalog;

use core_external\external_api;
use externallib_advanced_testcase;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/tests/helpers.php');

/**
 * External API tests for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_smartcatalog\external
 */
final class external_test extends externallib_advanced_testcase {
    /**
     * Test get_items returns only visible courses in visible categories for standard users.
     */
    public function test_get_items_courses_visibility(): void {
        $this->resetAfterTest();

        $cat = $this->getDataGenerator()->create_category(['name' => 'Public Category', 'visible' => 1]);
        $hiddencat = $this->getDataGenerator()->create_category(['name' => 'Hidden Category', 'visible' => 0]);

        $visiblecourse = $this->getDataGenerator()->create_course([
            'fullname' => 'Visible Course',
            'category' => $cat->id,
            'visible' => 1,
        ]);
        $this->getDataGenerator()->create_course([
            'fullname' => 'Hidden Course',
            'category' => $cat->id,
            'visible' => 0,
        ]);
        $this->getDataGenerator()->create_course([
            'fullname' => 'Course In Hidden Category',
            'category' => $hiddencat->id,
            'visible' => 1,
        ]);

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);

        $result = external::get_items('course', 0);
        $result = external_api::clean_returnvalue(external::get_items_returns(), $result);

        $ids = array_column($result['items'], 'id');
        $this->assertContains((int)$visiblecourse->id, $ids);
        $this->assertCount(1, $ids);
    }

    /**
     * Test get_items respects forcelogin when unauthenticated.
     */
    public function test_get_items_respects_forcelogin(): void {
        global $CFG;
        $this->resetAfterTest();

        $CFG->forcelogin = 1;
        $this->setUser(null);

        $this->expectException(\require_login_exception::class);
        external::get_items('course', 0);
    }

    /**
     * Test get_items respects forceloginforprofiles for teacher directory.
     */
    public function test_get_items_teacher_respects_forceloginforprofiles(): void {
        global $CFG;
        $this->resetAfterTest();

        $CFG->forcelogin = 0;
        $CFG->forceloginforprofiles = 1;

        $cat = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $cat->id]);
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');

        $this->setGuestUser();

        $result = external::get_items('teacher', 0);
        $result = external_api::clean_returnvalue(external::get_items_returns(), $result);
        $this->assertEmpty($result['items']);
    }

    /**
     * Test get_subcategories returns direct children with hierarchical course counts.
     */
    public function test_get_subcategories(): void {
        $this->resetAfterTest();

        $parent = $this->getDataGenerator()->create_category(['name' => 'Parent']);
        $child = $this->getDataGenerator()->create_category(['name' => 'Child', 'parent' => $parent->id]);
        $this->getDataGenerator()->create_course(['category' => $child->id, 'visible' => 1]);

        $this->setGuestUser();

        $result = external::get_subcategories($parent->id);
        $result = external_api::clean_returnvalue(external::get_subcategories_returns(), $result);

        $this->assertSame((int)$parent->id, $result['parent']['id']);
        $this->assertSame(1, $result['parent']['coursecount']);
        $this->assertCount(1, $result['categories']);
        $this->assertSame((int)$child->id, $result['categories'][0]['id']);
        $this->assertSame(1, $result['categories'][0]['coursecount']);
    }

    /**
     * Test get_subcategories excludes courses under hidden intermediate categories.
     */
    public function test_get_subcategories_excludes_hidden_ancestors(): void {
        $this->resetAfterTest();

        $root = $this->getDataGenerator()->create_category(['name' => 'Root', 'visible' => 1]);
        $visiblesub = $this->getDataGenerator()->create_category(['name' => 'Visible Sub', 'parent' => $root->id, 'visible' => 1]);
        $hiddensub = $this->getDataGenerator()->create_category(['name' => 'Hidden Sub', 'parent' => $root->id, 'visible' => 0]);
        $nested = $this->getDataGenerator()->create_category(['name' => 'Nested', 'parent' => $hiddensub->id, 'visible' => 1]);

        $this->getDataGenerator()->create_course(['category' => $visiblesub->id, 'visible' => 1]);
        $this->getDataGenerator()->create_course(['category' => $nested->id, 'visible' => 1]);

        $this->setGuestUser();

        $result = external::get_subcategories($root->id);
        $result = external_api::clean_returnvalue(external::get_subcategories_returns(), $result);

        $this->assertSame(1, $result['parent']['coursecount']);
        $this->assertCount(1, $result['categories']);
        $this->assertSame((int)$visiblesub->id, $result['categories'][0]['id']);
    }

    /**
     * Test get_items('course') omits teachers when forceloginforprofiles is enabled for guests.
     */
    public function test_get_items_course_respects_forceloginforprofiles(): void {
        global $CFG;
        $this->resetAfterTest();

        $CFG->forcelogin = 0;
        $CFG->forceloginforprofiles = 1;

        $cat = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $cat->id, 'visible' => 1]);
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');

        $this->setGuestUser();
        $guestres = external::get_items('course', 0);
        $guestres = external_api::clean_returnvalue(external::get_items_returns(), $guestres);
        $this->assertCount(1, $guestres['items']);
        $this->assertEmpty($guestres['items'][0]['teachers']);

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);
        $authres = external::get_items('course', 0);
        $authres = external_api::clean_returnvalue(external::get_items_returns(), $authres);
        $this->assertCount(1, $authres['items'][0]['teachers']);
    }

    /**
     * Test get_items('course') pagination parameters and metadata.
     */
    public function test_get_items_course_pagination(): void {
        $this->resetAfterTest();

        $cat = $this->getDataGenerator()->create_category(['visible' => 1]);
        $this->getDataGenerator()->create_course(['fullname' => 'Course A', 'category' => $cat->id, 'visible' => 1]);
        $this->getDataGenerator()->create_course(['fullname' => 'Course B', 'category' => $cat->id, 'visible' => 1]);
        $this->getDataGenerator()->create_course(['fullname' => 'Course C', 'category' => $cat->id, 'visible' => 1]);

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);

        $page0 = external::get_items('course', 0, '', 0, 0, 'az', '', 0, 0, '', 0, 0, 2);
        $page0 = external_api::clean_returnvalue(external::get_items_returns(), $page0);
        $this->assertSame(3, $page0['totalcount']);
        $this->assertTrue($page0['hasmore']);
        $this->assertCount(2, $page0['items']);
        $this->assertSame('Course A', $page0['items'][0]['name']);

        $page1 = external::get_items('course', 0, '', 0, 0, 'az', '', 0, 0, '', 0, 1, 2);
        $page1 = external_api::clean_returnvalue(external::get_items_returns(), $page1);
        $this->assertSame(3, $page1['totalcount']);
        $this->assertFalse($page1['hasmore']);
        $this->assertCount(1, $page1['items']);
        $this->assertSame('Course C', $page1['items'][0]['name']);
    }

    /**
     * Test get_items('teacher') supports search and sorting.
     */
    public function test_get_items_teacher_search_and_sort(): void {
        global $CFG;
        $this->resetAfterTest();

        $CFG->forceloginforprofiles = 0;

        $cat = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $cat->id]);
        $t1 = $this->getDataGenerator()->create_user(['firstname' => 'Alice', 'lastname' => 'Zephyr']);
        $t2 = $this->getDataGenerator()->create_user(['firstname' => 'Bob', 'lastname' => 'Alpha']);
        $this->getDataGenerator()->enrol_user($t1->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->enrol_user($t2->id, $course->id, 'teacher');

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);

        $searchres = external::get_items('teacher', 0, 'Alice');
        $searchres = external_api::clean_returnvalue(external::get_items_returns(), $searchres);
        $this->assertCount(1, $searchres['items']);
        $this->assertSame((int)$t1->id, $searchres['items'][0]['id']);

        $sortres = external::get_items('teacher', 0, '', 0, 0, 'za');
        $sortres = external_api::clean_returnvalue(external::get_items_returns(), $sortres);
        $this->assertCount(2, $sortres['items']);
        $this->assertSame((int)$t2->id, $sortres['items'][0]['id']);
    }

    /**
     * Test get_items('course') returns formatted price, deduplicates paid plugin icon, and includes other icons.
     */
    public function test_get_items_course_price_and_enrol_icons(): void {
        global $DB;
        $this->resetAfterTest();

        $cat = $this->getDataGenerator()->create_category(['visible' => 1]);
        $paidcourse = $this->getDataGenerator()->create_course(['category' => $cat->id, 'visible' => 1]);
        $selfpaidcourse = $this->getDataGenerator()->create_course(['category' => $cat->id, 'visible' => 1]);
        $freecourse = $this->getDataGenerator()->create_course(['category' => $cat->id, 'visible' => 1]);

        // Course 1: paid fee instance (25.00 USD -> "25 $") plus enabled self enrolment icon.
        $DB->insert_record('enrol', (object)[
            'enrol' => 'fee',
            'status' => ENROL_INSTANCE_ENABLED,
            'courseid' => $paidcourse->id,
            'sortorder' => 1,
            'cost' => '25.00',
            'currency' => 'USD',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $self1 = $DB->get_record('enrol', ['courseid' => $paidcourse->id, 'enrol' => 'self']);
        if ($self1) {
            $self1->status = ENROL_INSTANCE_ENABLED;
            $DB->update_record('enrol', $self1);
        } else {
            $DB->insert_record('enrol', (object)[
                'enrol' => 'self',
                'status' => ENROL_INSTANCE_ENABLED,
                'courseid' => $paidcourse->id,
                'sortorder' => 2,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }

        // Course 2: only self enrolment enabled and paid -> price shown, self icon deduplicated.
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['courseid' => $selfpaidcourse->id]);
        $self2 = $DB->get_record('enrol', ['courseid' => $selfpaidcourse->id, 'enrol' => 'self']);
        if ($self2) {
            $self2->status = ENROL_INSTANCE_ENABLED;
            $self2->cost = '25.00';
            $self2->currency = 'USD';
            $DB->update_record('enrol', $self2);
        } else {
            $DB->insert_record('enrol', (object)[
                'enrol' => 'self',
                'status' => ENROL_INSTANCE_ENABLED,
                'courseid' => $selfpaidcourse->id,
                'sortorder' => 1,
                'cost' => '25.00',
                'currency' => 'USD',
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }

        // Course 3: all enrolment instances disabled -> neither price nor icons.
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['courseid' => $freecourse->id]);

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);

        $result = external::get_items('course', 0);
        $result = external_api::clean_returnvalue(external::get_items_returns(), $result);

        $byid = [];
        foreach ($result['items'] as $item) {
            $byid[(int)$item['id']] = $item;
        }

        $this->assertTrue($byid[(int)$paidcourse->id]['hasprice']);
        $this->assertSame('25 $', $byid[(int)$paidcourse->id]['price']);
        $this->assertTrue($byid[(int)$paidcourse->id]['hasenrolicons']);
        $this->assertNotEmpty($byid[(int)$paidcourse->id]['enrolicons'][0]['html']);
        $this->assertNotEmpty($byid[(int)$paidcourse->id]['enrolicons'][0]['title']);

        $this->assertTrue($byid[(int)$selfpaidcourse->id]['hasprice']);
        $this->assertSame('25 $', $byid[(int)$selfpaidcourse->id]['price']);
        $this->assertFalse($byid[(int)$selfpaidcourse->id]['hasenrolicons']);
        $this->assertEmpty($byid[(int)$selfpaidcourse->id]['enrolicons']);

        $this->assertFalse($byid[(int)$freecourse->id]['hasprice']);
        $this->assertSame('', $byid[(int)$freecourse->id]['price']);
        $this->assertFalse($byid[(int)$freecourse->id]['hasenrolicons']);
        $this->assertEmpty($byid[(int)$freecourse->id]['enrolicons']);
    }

    /**
     * Test that teacher queries exclude unenrolled, suspended, expired, future, and disabled-enrol teachers.
     */
    public function test_get_items_excludes_unenrolled_and_inactive_teachers(): void {
        global $CFG, $DB;
        $this->resetAfterTest();

        $CFG->forceloginforprofiles = 0;

        $cat = $this->getDataGenerator()->create_category(['visible' => 1]);
        $course = $this->getDataGenerator()->create_course(['category' => $cat->id, 'visible' => 1]);
        $disabledcourse = $this->getDataGenerator()->create_course(['category' => $cat->id, 'visible' => 1]);
        $coursecontext = \context_course::instance($course->id);
        $teacherrole = $DB->get_record('role', ['shortname' => 'editingteacher'], '*', MUST_EXIST);

        $activeteacher = $this->getDataGenerator()->create_user(['firstname' => 'Active', 'lastname' => 'Teacher']);
        $orphanteacher = $this->getDataGenerator()->create_user(['firstname' => 'Orphan', 'lastname' => 'Teacher']);
        $suspendedteacher = $this->getDataGenerator()->create_user(['firstname' => 'Suspended', 'lastname' => 'Teacher']);
        $expiredteacher = $this->getDataGenerator()->create_user(['firstname' => 'Expired', 'lastname' => 'Teacher']);
        $futureteacher = $this->getDataGenerator()->create_user(['firstname' => 'Future', 'lastname' => 'Teacher']);
        $disabledteacher = $this->getDataGenerator()->create_user(['firstname' => 'Disabled', 'lastname' => 'Teacher']);

        $this->getDataGenerator()->enrol_user($activeteacher->id, $course->id, 'editingteacher');
        role_assign($teacherrole->id, $orphanteacher->id, $coursecontext->id);
        $this->getDataGenerator()->enrol_user(
            $suspendedteacher->id,
            $course->id,
            'editingteacher',
            'manual',
            0,
            0,
            ENROL_USER_SUSPENDED
        );
        $this->getDataGenerator()->enrol_user(
            $expiredteacher->id,
            $course->id,
            'editingteacher',
            'manual',
            time() - 7200,
            time() - 3600,
            ENROL_USER_ACTIVE
        );
        $this->getDataGenerator()->enrol_user(
            $futureteacher->id,
            $course->id,
            'editingteacher',
            'manual',
            time() + 3600,
            0,
            ENROL_USER_ACTIVE
        );
        $this->getDataGenerator()->enrol_user($disabledteacher->id, $disabledcourse->id, 'editingteacher');
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['courseid' => $disabledcourse->id]);

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);

        // Course cards should only include the actively enrolled teacher.
        $coursesres = external::get_items('course', 0);
        $coursesres = external_api::clean_returnvalue(external::get_items_returns(), $coursesres);
        $byid = [];
        foreach ($coursesres['items'] as $item) {
            $byid[(int)$item['id']] = $item;
        }
        $this->assertSame([(int)$activeteacher->id], array_column($byid[(int)$course->id]['teachers'], 'id'));
        $this->assertEmpty($byid[(int)$disabledcourse->id]['teachers']);

        // Course filtering by teacherid should only match the actively enrolled teacher.
        $activefilter = external::get_items('course', 0, '', $activeteacher->id);
        $activefilter = external_api::clean_returnvalue(external::get_items_returns(), $activefilter);
        $this->assertSame([(int)$course->id], array_column($activefilter['items'], 'id'));

        foreach ([$orphanteacher, $suspendedteacher, $expiredteacher, $futureteacher, $disabledteacher] as $inactiveteacher) {
            $filtered = external::get_items('course', 0, '', $inactiveteacher->id);
            $filtered = external_api::clean_returnvalue(external::get_items_returns(), $filtered);
            $this->assertEmpty($filtered['items']);
        }

        // Teacher directory should only include the actively enrolled teacher.
        $teachersres = external::get_items('teacher', 0);
        $teachersres = external_api::clean_returnvalue(external::get_items_returns(), $teachersres);
        $this->assertSame([(int)$activeteacher->id], array_column($teachersres['items'], 'id'));
    }
}
