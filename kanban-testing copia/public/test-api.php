<?php
header('Content-Type: application/json');
echo json_encode([
    'message' => 'Test API endpoint working',
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'timestamp' => date('Y-m-d H:i:s')
]);
?>