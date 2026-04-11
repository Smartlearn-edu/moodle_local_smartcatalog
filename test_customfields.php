<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../../config.php');

$handler = \core_customfield\handler::get_handler('core_course', 'course');
$courses = $DB->get_records('course', [], '', 'id, fullname');

foreach ($courses as $c) {
    if ($c->id == SITEID) continue;
    echo "Course: {$c->fullname} (ID: {$c->id})\n";
    $datas = $handler->get_instance_data($c->id, true);
    foreach ($datas as $data) {
        $field = $data->get_field();
        $shortname = $field->get('shortname');
        $value = $data->export_value();
        echo "  Field: {$shortname} => Value: {$value}\n";
    }
}
