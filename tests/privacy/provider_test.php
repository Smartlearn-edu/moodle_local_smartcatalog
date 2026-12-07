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

namespace local_smartcatalog\privacy;

use core_privacy\local\metadata\null_provider;
use core_privacy\tests\provider_testcase;

/**
 * Privacy provider tests for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_smartcatalog\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Test that provider implements null_provider and returns expected reason string key.
     */
    public function test_get_reason(): void {
        $this->assertTrue(is_subclass_of(provider::class, null_provider::class));
        $this->assertSame('privacy:metadata', provider::get_reason());
    }
}
