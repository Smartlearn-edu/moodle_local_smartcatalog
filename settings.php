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

    $settings->add(new admin_setting_configmultiselect(
        'local_smartcatalog/filter_customfields',
        get_string('filter_customfields', 'local_smartcatalog'),
        get_string('filter_customfields_desc', 'local_smartcatalog'),
        [],
        $customfields
    ));
    
    $ADMIN->add('localplugins', $settings);
}
