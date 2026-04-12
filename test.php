<?php
require_once('../../config.php');
global $DB;
$files = $DB->get_records_sql("SELECT id, contextid, component, filearea, itemid, filepath, filename FROM {files} WHERE component = 'tool_muprog' AND filename != '.' AND mimetype LIKE 'image/%' LIMIT 3");
echo json_encode(array_values($files), JSON_PRETTY_PRINT);
