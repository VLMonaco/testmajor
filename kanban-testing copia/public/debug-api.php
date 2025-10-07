<?php
// Test API routing to debug 404 issue
require_once dirname(__DIR__) . '/config/config.php';

echo "Testing API routing debug\n";

$testData = json_encode([
    'column_id' => 2,
    'position' => 1,
    '_method' => 'PATCH'
]);

echo "Test data: $testData\n";

// Simulate the API call
$url = 'http://localhost:8000/api/test-cases/10/move';
echo "URL: $url\n";

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($testData)
        ],
        'content' => $testData
    ]
]);

$response = file_get_contents($url, false, $context);
echo "Response: $response\n";

if (isset($http_response_header)) {
    echo "Headers:\n";
    foreach ($http_response_header as $header) {
        echo "  $header\n";
    }
}
?>