<?php
/**
 * Debug login process
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/middleware/SecurityMiddleware.php';
require_once __DIR__ . '/src/models/Database.php';
require_once __DIR__ . '/src/models/User.php';
require_once __DIR__ . '/src/controllers/AuthController.php';

// Start session
SecurityMiddleware::configureSession();

echo "<pre>";
echo "=== LOGIN DEBUG ===\n\n";

// Simulate POST data
$_POST['username'] = 'admin';
$_POST['password'] = 'admin123';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

echo "POST data:\n";
echo "Username: " . $_POST['username'] . "\n";
echo "Password: " . $_POST['password'] . "\n\n";

try {
    echo "1. Creating AuthController...\n";
    $auth = new AuthController();

    echo "2. Testing processLogin method...\n";

    // Capture output
    ob_start();
    $auth->processLogin();
    $output = ob_get_clean();

    echo "3. Output captured: " . strlen($output) . " bytes\n";
    if (!empty($output)) {
        echo "Output content:\n" . htmlspecialchars($output) . "\n";
    }

    echo "4. Session after login:\n";
    foreach ($_SESSION as $key => $value) {
        if (is_array($value)) {
            echo "  $key: " . json_encode($value) . "\n";
        } else {
            echo "  $key: $value\n";
        }
    }

    echo "\n5. Headers sent: " . (headers_sent() ? 'Yes' : 'No') . "\n";

    if (headers_sent()) {
        echo "Headers list:\n";
        foreach (headers_list() as $header) {
            echo "  $header\n";
        }
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>";
?>