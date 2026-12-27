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
 * Admin settings for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();


if ($hassiteconfig) {
    $settings = new admin_settingpage('local_smartcatalog', get_string('pluginname', 'local_smartcatalog'));

    if ($ADMIN->fulltree) {
        // Get custom fields of type select or checkbox using core API.
        $customfields = [];
        if (class_exists('\\core_customfield\\handler')) {
            try {
                $handler = \core_customfield\handler::get_handler('core_course', 'course');
                $categories = $handler->get_categories_with_fields();
                foreach ($categories as $cat) {
                    foreach ($cat->get_fields() as $field) {
                        $type = $field->get('type');
                        if (in_array($type, ['select', 'checkbox', 'multivalue'])) {
                            $customfields[$field->get('shortname')] = \local_smartcatalog\util::format_mlang_string($field->get('name')) . ' (' . $type . ')';
                        }
                    }
                }
            } catch (\Exception $e) {
                // Suppress exception.
            }
        }

        // Catalog Layout Mode.
        $settings->add(new admin_setting_configselect(
            'local_smartcatalog/layout_mode',
            get_string('layout_mode', 'local_smartcatalog'),
            get_string('layout_mode_desc', 'local_smartcatalog'),
            'ecommerce',
            [
                'ecommerce' => get_string('mode_ecommerce', 'local_smartcatalog'),
                'wizard' => get_string('mode_wizard', 'local_smartcatalog'),
            ]
        ));

        // Course & Category Image Fit.
        $settings->add(new admin_setting_configselect(
            'local_smartcatalog/image_fit',
            get_string('image_fit', 'local_smartcatalog'),
            get_string('image_fit_desc', 'local_smartcatalog'),
            'cover',
            [
                'cover' => get_string('image_fit_crop', 'local_smartcatalog'),
                'contain' => get_string('image_fit_resize', 'local_smartcatalog'),
            ]
        ));

        $settings->add(new admin_setting_heading('local_smartcatalog/filters_heading', get_string('settings_filters_heading', 'local_smartcatalog'), ''));

        $settings->add(new admin_setting_configcheckbox(
            'local_smartcatalog/show_filter_teacher',
            get_string('show_filter_teacher', 'local_smartcatalog'),
            get_string('show_filter_teacher_desc', 'local_smartcatalog'),
            1
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_smartcatalog/show_filter_program',
            get_string('show_filter_program', 'local_smartcatalog'),
            get_string('show_filter_program_desc', 'local_smartcatalog'),
            1
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_smartcatalog/show_filter_course',
            get_string('show_filter_course', 'local_smartcatalog'),
            get_string('show_filter_course_desc', 'local_smartcatalog'),
            1
        ));

        if (empty($customfields)) {
            $customfields = ['none' => get_string('no_customfields_available', 'local_smartcatalog')];
        }

        $settings->add(new admin_setting_configmultiselect(
            'local_smartcatalog/filter_customfields',
            get_string('filter_customfields', 'local_smartcatalog'),
            get_string('filter_customfields_desc', 'local_smartcatalog'),
            [],
            $customfields
        ));

        // Featured Courses & Navigation Buttons Section.
        $settings->add(new admin_setting_heading(
            'local_smartcatalog/featured_heading',
            get_string('featured_courses', 'local_smartcatalog'),
            ''
        ));

        $courselist = [];
        $courses = $DB->get_records_select('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname ASC', 'id, fullname, shortname');
        foreach ($courses as $c) {
            $courselist[$c->id] = \local_smartcatalog\util::format_mlang_string($c->fullname) . ' (' . $c->shortname . ')';
        }
        if (empty($courselist)) {
            $courselist = ['none' => get_string('no_courses_available', 'local_smartcatalog')];
        }

        $settings->add(new admin_setting_configmultiselect(
            'local_smartcatalog/featured_courses',
            get_string('featured_courses', 'local_smartcatalog'),
            get_string('featured_courses_desc', 'local_smartcatalog'),
            [],
            $courselist
        ));

        $settings->add(new admin_setting_configselect(
            'local_smartcatalog/initial_display',
            get_string('initial_display', 'local_smartcatalog'),
            get_string('initial_display_desc', 'local_smartcatalog'),
            'featured',
            [
                'featured' => get_string('initial_display_featured', 'local_smartcatalog'),
                'all' => get_string('initial_display_all', 'local_smartcatalog'),
            ]
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_smartcatalog/show_button_featured',
            get_string('show_button_featured', 'local_smartcatalog'),
            get_string('show_button_featured_desc', 'local_smartcatalog'),
            1
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_smartcatalog/show_button_all',
            get_string('show_button_all', 'local_smartcatalog'),
            get_string('show_button_all_desc', 'local_smartcatalog'),
            1
        ));

        // Category Images Section.
        $settings->add(new admin_setting_heading(
            'local_smartcatalog/category_images_heading',
            get_string('category_images_heading', 'local_smartcatalog'),
            ''
        ));

        $settings->add(new admin_setting_configtextarea(
            'local_smartcatalog/category_images',
            get_string('category_images', 'local_smartcatalog'),
            get_string('category_images_desc', 'local_smartcatalog'),
            '',
            PARAM_RAW,
            60,
            5
        ));
    }

    $ADMIN->add('localplugins', $settings);
}
