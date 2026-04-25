<?php
defined('MOODLE_INTERNAL') || die();


if ($hassiteconfig) {
    $settings = new admin_settingpage('local_smartcatalog', get_string('pluginname', 'local_smartcatalog'));
    
    // Get custom fields of type select or checkbox using core API
    $customfields = [];
    if (class_exists('\\core_customfield\\handler')) {
        try {
            $handler = \core_customfield\handler::get_handler('core_course', 'course');
            $categories = $handler->get_categories_with_fields();
            foreach ($categories as $cat) {
                foreach ($cat->get_fields() as $field) {
                    $type = $field->get('type');
                    if (in_array($type, ['select', 'checkbox', 'multivalue'])) {
                        $customfields[$field->get('shortname')] = format_string($field->get('name')) . ' (' . $type . ')';
                    }
                }
            }
        } catch (\Exception $e) {
            // Suppress exception
        }
    }

    // Catalog Layout Mode
    $settings->add(new admin_setting_configselect(
        'local_smartcatalog/layout_mode',
        get_string('layout_mode', 'local_smartcatalog'),
        get_string('layout_mode_desc', 'local_smartcatalog'),
        'ecommerce',
        [
            'ecommerce' => get_string('mode_ecommerce', 'local_smartcatalog'),
            'wizard' => get_string('mode_wizard', 'local_smartcatalog')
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
        $customfields = ['none' => 'No custom fields available'];
    }

    $settings->add(new admin_setting_configmultiselect(
        'local_smartcatalog/filter_customfields',
        get_string('filter_customfields', 'local_smartcatalog'),
        get_string('filter_customfields_desc', 'local_smartcatalog'),
        [],
        $customfields
    ));
    
    $ADMIN->add('localplugins', $settings);
}

