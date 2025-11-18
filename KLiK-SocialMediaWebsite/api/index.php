<?php
/**
 * Vercel Serverless Function Entry Point
 * This file routes all requests to the appropriate PHP files
 */

// Get the request path
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH);

// Remove leading slash and query string
$requestPath = ltrim($requestPath, '/');

// Remove 'api/' prefix if present (Vercel routing)
$requestPath = preg_replace('#^api/#', '', $requestPath);

// If no path or root, default to index.php
if (empty($requestPath) || $requestPath === '/') {
    $requestPath = 'index.php';
}

// Security: Prevent directory traversal
$requestPath = str_replace('..', '', $requestPath);

// Construct the full file path
$filePath = __DIR__ . '/../' . $requestPath;

// Check if the requested file exists
if (file_exists($filePath) && is_file($filePath) && pathinfo($filePath, PATHINFO_EXTENSION) === 'php') {
    // Change to the project root directory for proper includes
    chdir(__DIR__ . '/..');
    
    // Include the requested PHP file
    require $filePath;
} else {
    // File not found - try index.php as fallback
    if (file_exists(__DIR__ . '/../index.php')) {
        chdir(__DIR__ . '/..');
        require __DIR__ . '/../index.php';
    } else {
        // 404 Not Found
        http_response_code(404);
        header('Content-Type: text/html');
        echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>404 - Page Not Found</h1><p>The requested page could not be found.</p></body></html>';
    }
}

