<?php
/**
 * Router for PHP Built-in Server
 * This file routes all requests through index.php
 */

// Get the requested URI
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Debug logging for router
error_log("ROUTER: Handling request {$_SERVER['REQUEST_METHOD']} $uri");

// For static files (CSS, JS, images, etc.), serve them directly
if (preg_match('/\.(?:css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|eot)$/', $uri)) {
    error_log("ROUTER: Serving static file: $uri");
    return false; // Let PHP serve static files directly
}

// For all other requests (including API routes), route through index.php
error_log("ROUTER: Routing through index.php for: $uri");
require_once __DIR__ . '/public/index.php';