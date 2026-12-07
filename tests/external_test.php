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
}
