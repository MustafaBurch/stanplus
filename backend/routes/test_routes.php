<?php
// API test: sends real HTTP requests to the running backend and checks the answers.
// 1. Start the server from the project root:   php -S localhost:8000 backend/server.php
// 2. In a second terminal, from the project root: php backend/routes/test_routes.php
// It adds its own test rows through the API and deletes them again, so the sample data stays the same.
// (If it stops halfway, re-import database/stanplus.sql.)

if (php_sapi_name() !== 'cli') {
    exit("Run this file from the terminal.\n");   // never from the browser
}

const HOST = "http://localhost:8000";

$failed = 0;

function check($label, $ok)
{
    global $failed;
    echo ($ok ? "  PASS  " : "  FAIL  ") . $label . "\n";
    if (!$ok) {
        $failed++;
    }
}

// One HTTP request; $body is an array (sent as JSON) or a raw string. Returns the status and the decoded JSON.
function request($method, $path, $body = null)
{
    $curl = curl_init(HOST . $path);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    ]);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
    }
    $text = curl_exec($curl);
    return ["status" => curl_getinfo($curl, CURLINFO_HTTP_CODE), "body" => json_decode((string) $text, true)];
}

echo "Server and error handling\n";
$r = request("GET", "/backend/no-such-endpoint");
check("unknown endpoint -> 404 Endpoint not found.", $r["status"] === 404 && $r["body"] === ["error" => "Endpoint not found."]);
check("backend/logs/error.log is not downloadable", request("GET", "/backend/logs/error.log")["status"] === 404);
check("backend/config/config.php is not reachable", request("GET", "/backend/config/config.php")["status"] === 404);
check("database/stanplus.sql is not downloadable", request("GET", "/database/stanplus.sql")["status"] === 404);
check("the frontend is served at /frontend/", request("GET", "/frontend/")["status"] === 200);

echo $failed === 0 ? "\nAll checks passed.\n" : "\n$failed check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
