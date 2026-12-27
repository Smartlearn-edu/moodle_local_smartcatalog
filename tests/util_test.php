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

use advanced_testcase;

/**
 * Unit tests for local_smartcatalog\util.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_smartcatalog\util
 */
final class util_test extends advanced_testcase {
    /**
     * Test URL validation helper rejects unsafe schemes and placeholders.
     */
    public function test_is_safe_url(): void {
        $this->assertTrue(util::is_safe_url('https://example.com/image.png'));
        $this->assertTrue(util::is_safe_url('http://example.com/image.png'));
        $this->assertTrue(util::is_safe_url('/pluginfile.php/1/course/overviewfiles/test.png'));

        $this->assertFalse(util::is_safe_url(''));
        $this->assertFalse(util::is_safe_url('javascript:alert(1)'));
        $this->assertFalse(util::is_safe_url('//evil.example.com/x.png'));
        $this->assertFalse(util::is_safe_url('@@PLUGINFILE@@/image.png'));
    }

    /**
     * Test bulk category image resolution from settings and embedded description img tags.
     */
    public function test_get_category_image_urls(): void {
        $this->resetAfterTest();

        $cat1 = $this->getDataGenerator()->create_category(['name' => 'Cat One']);
        $cat2 = $this->getDataGenerator()->create_category([
            'name' => 'Cat Two',
            'description' => '<p><img src="https://example.com/cat2.jpg" alt="Cat 2"></p>',
        ]);
        $cat3 = $this->getDataGenerator()->create_category([
            'name' => 'Cat Three',
            'description' => '<p><img src="javascript:alert(1)" alt="Unsafe"></p>',
        ]);

        set_config('category_images', $cat1->id . "=https://example.com/cat1.png\n", 'local_smartcatalog');

        $urls = util::get_category_image_urls([$cat1, $cat2, $cat3]);
        $this->assertSame('https://example.com/cat1.png', $urls[$cat1->id]);
        $this->assertSame('https://example.com/cat2.jpg', $urls[$cat2->id]);
        $this->assertSame('', $urls[$cat3->id]);
    }

    /**
     * Test get_category_tree prunes hidden intermediate categories and returns visible courses.
     */
    public function test_get_category_tree_prunes_hidden_ancestors(): void {
        $this->resetAfterTest();

        $root = $this->getDataGenerator()->create_category(['name' => 'Root', 'visible' => 1]);
        $visiblesub = $this->getDataGenerator()->create_category(['name' => 'Visible Sub', 'parent' => $root->id, 'visible' => 1]);
        $hiddensub = $this->getDataGenerator()->create_category(['name' => 'Hidden Sub', 'parent' => $root->id, 'visible' => 0]);
        $nestedunderhidden = $this->getDataGenerator()->create_category([
            'name' => 'Nested Under Hidden',
            'parent' => $hiddensub->id,
            'visible' => 1,
        ]);

        $c1 = $this->getDataGenerator()->create_course(['category' => $visiblesub->id, 'visible' => 1]);
        $this->getDataGenerator()->create_course(['category' => $nestedunderhidden->id, 'visible' => 1]);

        $tree = util::get_category_tree($root->id);
        $this->assertSame(1, $tree['totalcourses']);
        $this->assertSame(1, $tree['categoriescount']);
        $this->assertCount(1, $tree['tree']['subcategories']);
        $this->assertSame((int)$c1->id, $tree['tree']['subcategories'][0]['courses'][0]['id']);
    }

    /**
     * Test get_visible_category_hierarchy prunes hidden intermediate parents and sums counts accurately.
     */
    public function test_get_visible_category_hierarchy_prunes_hidden_ancestors(): void {
        $this->resetAfterTest();

        $root = $this->getDataGenerator()->create_category(['name' => 'Root', 'visible' => 1]);
        $visiblesub = $this->getDataGenerator()->create_category(['name' => 'Visible Sub', 'parent' => $root->id, 'visible' => 1]);
        $hiddensub = $this->getDataGenerator()->create_category(['name' => 'Hidden Sub', 'parent' => $root->id, 'visible' => 0]);
        $nestedunderhidden = $this->getDataGenerator()->create_category([
            'name' => 'Nested Under Hidden',
            'parent' => $hiddensub->id,
            'visible' => 1,
        ]);

        $this->getDataGenerator()->create_course(['category' => $root->id, 'visible' => 1]);
        $this->getDataGenerator()->create_course(['category' => $visiblesub->id, 'visible' => 1]);
        $this->getDataGenerator()->create_course(['category' => $visiblesub->id, 'visible' => 0]);
        $this->getDataGenerator()->create_course(['category' => $nestedunderhidden->id, 'visible' => 1]);

        $hierarchy = util::get_visible_category_hierarchy();
        $this->assertArrayHasKey((int)$root->id, $hierarchy['categories']);
        $this->assertArrayHasKey((int)$visiblesub->id, $hierarchy['categories']);
        $this->assertArrayNotHasKey((int)$hiddensub->id, $hierarchy['categories']);
        $this->assertArrayNotHasKey((int)$nestedunderhidden->id, $hierarchy['categories']);

        $this->assertSame(1, $hierarchy['directcounts'][(int)$root->id]);
        $this->assertSame(1, $hierarchy['directcounts'][(int)$visiblesub->id]);
        $this->assertSame(2, $hierarchy['totalcounts'][(int)$root->id]);
        $this->assertSame(1, $hierarchy['totalcounts'][(int)$visiblesub->id]);
        $this->assertSame(2, $hierarchy['allcoursescount']);
    }

    /**
     * Test category_images static cache invalidates when plugin config changes.
     */
    public function test_get_category_image_urls_cache_invalidation(): void {
        $this->resetAfterTest();

        $cat = $this->getDataGenerator()->create_category(['name' => 'Cached Cat']);
        set_config('category_images', $cat->id . "=https://example.com/first.png\n", 'local_smartcatalog');
        $first = util::get_category_image_urls([$cat]);
        $this->assertSame('https://example.com/first.png', $first[$cat->id]);

        set_config('category_images', $cat->id . "=https://example.com/second.png\n", 'local_smartcatalog');
        $second = util::get_category_image_urls([$cat]);
        $this->assertSame('https://example.com/second.png', $second[$cat->id]);
    }
}
