<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_smartcatalog', get_string('pluginname', 'local_smartcatalog'));
    
    // Get custom fields of type select or checkbox
    $customfields = [];
    global $DB;
    if ($DB->get_manager()->table_exists('customfield_field')) {
        $sql = "SELECT f.id, f.name, f.shortname, f.type 
                FROM {customfield_field} f
                JOIN {customfield_category} c ON c.id = f.categoryid
                WHERE c.component = 'core_course' AND c.area = 'course'
                AND f.type IN ('select', 'checkbox')";
        if ($fields = $DB->get_records_sql($sql)) {
            foreach ($fields as $field) {
                $customfields[$field->shortname] = format_string($field->name) . ' (' . $field->type . ')';
            }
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
