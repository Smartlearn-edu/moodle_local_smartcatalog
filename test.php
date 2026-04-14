<?php
// We will safely include config and dump the error immediately.
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../../config.php');

ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    // Attempting to call the problem function directly mirroring the JS payload.
    $type = 'course';
    $categoryid = 1; // Assuming 1 or anything typical
    
    echo "Calling get_items($type, $categoryid)...\n";
    $result = \local_smartcatalog\external::get_items($type, $categoryid, '', 0, 0, 'newest', '{}', 0);
    echo "Success! Returned " . count($result['items']) . " items.\n";
} catch (\Throwable $e) { // Catching Throwable to grab fatals too
    echo "FATAL ERROR CAUGHT:\n";
    echo $e->getMessage() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}
