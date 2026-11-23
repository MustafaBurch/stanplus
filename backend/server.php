<?php
// Router for PHP's built-in server; it does the job that .htaccess does under Apache.
// Start it from the project root:  php -S localhost:8000 backend/server.php

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = __DIR__ . '/..' . $path;

if ($path === '/') {                       // the site itself lives in /frontend/
    header('Location: /frontend/');
    return true;
}

// ".." could climb out of an allowed folder (/frontend/../backend/logs/error.log)
if (str_contains($path, '..')) {
    http_response_code(404);
    return true;
}

// Only the frontend and the Swagger page are served as files; logs, config and SQL never are
if ((str_starts_with($path, '/frontend/') || str_starts_with($path, '/backend/public/')) && file_exists($file)) {
    return false;                          // php -S serves the file (or the folder's index.html)
}

// Every other /backend/... URL is an API request
if (str_starts_with($path, '/backend/')) {
    $_SERVER['SCRIPT_NAME'] = '/backend/index.php';   // as under Apache, so Flight strips "/backend"
    require __DIR__ . '/index.php';
    return true;
}

http_response_code(404);
return true;
