<?php
require_once(__DIR__ . '/../../config.php');

// Force display all errors to screen
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Ensure only admins can execute this for safety
require_login();
require_capability('moodle/site:config', context_system::instance());

echo "<h1>SmartCatalog API Debugger</h1>";

try {
    echo "<h3>Testing Course Fetching</h3>";
    $type = 'course';
    $categoryid = 0; // Top level
    $search = '';
    
    echo "<p>Calling external::get_items ...</p>";
    $result = \local_smartcatalog\external::get_items($type, $categoryid, $search, 0, 0, 'newest', '{}', 0);
    echo "<p style='color:green'>Success! Returned " . count($result['items']) . " items.</p>";
    
} catch (\Throwable $e) { 
    // \Throwable catches EVERYTHING in PHP 7/8, including fatal TypeErrors and undefined methods!
    echo "<div style='background:#fee; border:1px solid #f00; padding: 15px;'>";
    echo "<h3>FATAL ERROR CAUGHT:</h3>";
    echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>File:</strong> " . $e->getFile() . " on line " . $e->getLine() . "</p>";
    echo "<h4>Stack trace:</h4>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    echo "</div>";
}
