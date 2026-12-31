<?php
// Generates the OpenAPI document (JSON) from the attributes in doc_setup.php and paths/.
// Swagger UI (index.html) loads this file; open it directly to see the raw document.

require __DIR__ . '/../../../vendor/autoload.php';

ini_set('display_errors', '0');   // a PHP warning must not break the JSON

// The API's address, computed from this request (e.g. http://localhost:8000/backend),
// so "Try it out" works on any host. #[OA\Server] in doc_setup.php uses it.
// On the hosting platform a proxy handles HTTPS and tells PHP about it in the X-Forwarded-Proto header.
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$scheme = $is_https ? 'https' : 'http';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
define('API_BASE_URL', $scheme . '://' . $_SERVER['HTTP_HOST'] . substr($path, 0, strpos($path, '/public/v1/docs')));

// swagger-php reads the attributes through reflection, which only sees classes PHP has loaded,
// so the documentation files are required first
require_once __DIR__ . '/doc_setup.php';
foreach (glob(__DIR__ . '/paths/*.php') as $file) {
    require_once $file;
}

$openapi = (new \OpenApi\Generator())->generate([__DIR__ . '/doc_setup.php', __DIR__ . '/paths']);

header('Content-Type: application/json');
echo $openapi->toJson();
