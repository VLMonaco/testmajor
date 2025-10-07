<?php
/**
 * Router script for PHP built-in server
 * This ensures all requests go through index.php
 */

error_log("ROUTER: Handling request " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI']);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// If it's a real file and not an API request, serve it
if ($uri !== '/' && file_exists(__DIR__ . $uri) && !preg_match('/^\/api\//', $uri)) {
    error_log("ROUTER: Serving static file: " . $uri);
    return false; // Let the server serve the file
}

// Otherwise, route through index.php
error_log("ROUTER: Routing through index.php for: " . $uri);
require_once 'index.php';