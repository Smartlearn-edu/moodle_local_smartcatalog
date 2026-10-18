<?php
require_once(__DIR__ . '/../../config.php');

// Force display all errors to screen
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Ensure only admins can execute this for safety
require_login();
require_capability('moodle/site:config', context_system::instance());

$categoryid = optional_param('categoryid', 7, PARAM_INT);
$type = optional_param('type', 'course', PARAM_ALPHA);

echo "<div style='font-family: sans-serif; padding: 20px; max-width: 900px; margin: auto;'>";
echo "<h2>SmartCatalog Diagnostic Print Runner</h2>";
echo "<p>Testing category ID: <strong>{$categoryid}</strong> (Type: <strong>{$type}</strong>)</p>";

try {
    echo "<hr><h4>Step 1: Calling <code>external::get_items</code>...</h4>";
    $result = \local_smartcatalog\external::get_items($type, $categoryid, '', 0, 0, 'newest', '{}', 0);
    $itemcount = count($result['items'] ?? []);
    echo "<p style='color:green; font-weight: bold;'>✓ Success! Returned {$itemcount} items.</p>";

    echo "<hr><h4>Step 2: Testing Moodle <code>external_api::clean_returnvalue</code>...</h4>";
    $cleaned = \core_external\external_api::clean_returnvalue(\local_smartcatalog\external::get_items_returns(), $result);
    echo "<p style='color:green; font-weight: bold;'>✓ Success! Return structure passed Moodle external API contract validation.</p>";

    echo "<hr><h4>Step 3: Testing <code>json_encode</code> (UTF-8 check)...</h4>";
    $json = json_encode($cleaned);
    if ($json === false) {
        $jsonerror = json_last_error_msg();
        echo "<p style='color:red; font-weight: bold;'>✗ FAILED: json_encode error: {$jsonerror}</p>";
    } else {
        $jsonlen = strlen($json);
        echo "<p style='color:green; font-weight: bold;'>✓ Success! JSON encoded cleanly ({$jsonlen} bytes).</p>";
    }

    echo "<hr><h4>Step 4: Inspected Items Detail:</h4>";
    foreach ($result['items'] as $idx => $item) {
        echo "<div style='background: #f8fafc; border: 1px solid #cbd5e1; padding: 12px; margin-bottom: 12px; border-radius: 6px;'>";
        echo "<strong>#{$idx} Course ID {$item['id']}: " . htmlspecialchars($item['name']) . "</strong><br>";
        echo "<span style='color: #64748b; font-size: 13px;'>Category: " . htmlspecialchars($item['categoryname'] ?? '') . " | Has skills: " . ($item['hasskills'] ? 'YES' : 'NO') . "</span>";
        if (!empty($item['skillitems'])) {
            echo "<ul style='margin: 8px 0 0 20px; padding: 0;'>";
            foreach ($item['skillitems'] as $si) {
                echo "<li>" . htmlspecialchars($si['text']) . "</li>";
            }
            echo "</ul>";
        }
        echo "</div>";
    }

} catch (\Throwable $e) {
    echo "<div style='background:#fee2e2; border:2px solid #ef4444; padding: 15px; border-radius: 6px; margin-top: 15px;'>";
    echo "<h3 style='color: #b91c1c; margin-top: 0;'>⚠️ ERROR CAUGHT DURING RUNTIME:</h3>";
    echo "<p><strong>Exception Type:</strong> " . get_class($e) . "</p>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . $e->getFile() . " on line <strong>" . $e->getLine() . "</strong></p>";
    if (method_exists($e, 'getDebugInfo') && $e->getDebugInfo()) {
        echo "<p><strong>Debug Info:</strong> " . htmlspecialchars($e->getDebugInfo()) . "</p>";
    }
    echo "<h4>Stack trace:</h4>";
    echo "<pre style='background:#fff; padding: 10px; border: 1px solid #fca5a5; overflow-x: auto;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

echo "</div>";
