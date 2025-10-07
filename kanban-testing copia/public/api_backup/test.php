<?php
header('Content-Type: application/json');
echo json_encode([
    'message' => 'Simple test API endpoint working',
    'timestamp' => date('Y-m-d H:i:s')
]);
?>