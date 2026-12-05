<?php

$publicPath = __DIR__ . '/public';

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// Debugging: Check if the file exists
if ($uri !== '/' && file_exists($publicPath . $uri)) {
    return false;
}

// Require the main index.php file
require_once $publicPath . '/index.php';
