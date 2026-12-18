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

// One HTTP request; $body is an array (sent as JSON) or a raw string, $token the JWT from login().
// Returns the status and the decoded JSON.
function request($method, $path, $body = null, $token = null)
{
    $headers = ["Content-Type: application/json"];
    if ($token !== null) {
        $headers[] = "Authorization: Bearer $token";
    }
    $curl = curl_init(HOST . $path);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_PATH_AS_IS => true,   // send "/../" as it is (curl would clean it up), like an attacker could
    ]);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
    }
    $text = curl_exec($curl);
    return ["status" => curl_getinfo($curl, CURLINFO_HTTP_CODE), "body" => json_decode((string) $text, true)];
}

// Logs in through the API and returns the token (null if the login failed)
function login($email, $password)
{
    return request("POST", "/backend/auth/login", ["email" => $email, "password" => $password])["body"]["token"] ?? null;
}

echo "Server and error handling\n";
$r = request("GET", "/backend/no-such-endpoint");
check("unknown endpoint -> 404 Endpoint not found.", $r["status"] === 404 && $r["body"] === ["error" => "Endpoint not found."]);
check("backend/logs/error.log is not downloadable", request("GET", "/backend/logs/error.log")["status"] === 404);
check("backend/config/config.php is not reachable", request("GET", "/backend/config/config.php")["status"] === 404);
check("database/stanplus.sql is not downloadable", request("GET", "/database/stanplus.sql")["status"] === 404);
check("'..' can't climb out of /frontend/ to the error log",
    request("GET", "/frontend/../backend/logs/error.log")["status"] === 404);
check("'..' can't climb out of /frontend/ to the SQL dump",
    request("GET", "/frontend/../database/stanplus.sql")["status"] === 404);
check("'..' can't climb out of /backend/public/ to the error log",
    request("GET", "/backend/public/../logs/error.log")["status"] === 404);
check("the frontend is served at /frontend/", request("GET", "/frontend/")["status"] === 200);
$r = request("PATCH", "/backend/cities/1");
check("a known URL with a wrong method -> 405 as JSON",
    $r["status"] === 405 && $r["body"] === ["error" => "This method is not allowed for this endpoint."]);

echo "Logging\n";

// The last line that was written to a log file (backend/logs/info.log or error.log)
function last_log_line($file)
{
    $lines = @file(__DIR__ . "/../logs/$file", FILE_IGNORE_NEW_LINES) ?: [];
    return end($lines) ?: "";
}

request("GET", "/backend/cities?log_test=1");
check("a request writes one info.log line with method, URL, status, user and time",
    preg_match('~^\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\] INFO GET /cities\?log_test=1 200 user=- role=guest \d+ms$~', last_log_line("info.log")) === 1);
request("GET", "/backend/no-such-endpoint");
check("a 404 is logged in info.log too", str_contains(last_log_line("info.log"), "GET /no-such-endpoint 404 user=- role=guest"));

echo "Swagger\n";
$swagger = request("GET", "/backend/public/v1/docs/swagger.php");
$doc = $swagger["body"];

// Is this method + path in the OpenAPI document? (OpenAPI writes ids as {id})
function documented($doc, $method, $path)
{
    return isset($doc["paths"][$path][strtolower($method)]);
}

// Every "$ref" (e.g. "#/components/schemas/City") must point to a part that exists in the document
function broken_refs($doc)
{
    preg_match_all('~"\$ref":"#/([^"]+)"~', json_encode($doc, JSON_UNESCAPED_SLASHES), $matches);
    $broken = [];
    foreach (array_unique($matches[1]) as $ref) {
        $node = $doc;
        foreach (explode("/", $ref) as $key) {
            $node = $node[$key] ?? null;
        }
        if ($node === null) {
            $broken[] = $ref;
        }
    }
    return $broken;
}

check("swagger.php returns an OpenAPI document", $swagger["status"] === 200 && isset($doc["openapi"]));
check("every \$ref in the document exists (no missing schema)", is_array($doc) && broken_refs($doc) === []);
check("the server URL is computed from the request", ($doc["servers"][0]["url"] ?? null) === HOST . "/backend");
check("the Swagger UI page is served", request("GET", "/backend/public/v1/docs/")["status"] === 200);

echo "Auth\n";
$admin = login("emir.kovacevic@stanplus.ba", "Admin123!");
$amra = login("amra.hodzic@example.com", "User123!");
check("POST /auth/login -> 200 with a token for both roles", is_string($admin) && is_string($amra));
$r = request("POST", "/backend/auth/login", ["email" => "amra.hodzic@example.com", "password" => "wrong-pass"]);
check("wrong password -> 401 Invalid email or password.", $r["status"] === 401 && $r["body"] === ["error" => "Invalid email or password."]);
$error_log = @file_get_contents(__DIR__ . "/../logs/error.log") ?: "";
check("a failed login is in error.log with the email", str_contains($error_log, "Failed login: email=amra.hodzic@example.com"));
check("a successful login is in info.log", str_contains(@file_get_contents(__DIR__ . "/../logs/info.log") ?: "", "Login: user=3 role=user"));
check("POST /auth/login without a password -> 400",
    request("POST", "/backend/auth/login", ["email" => "amra.hodzic@example.com"])["status"] === 400);
check("GET /auth/me without a token -> 401 JSON", request("GET", "/backend/auth/me")["body"] === ["error" => "Please log in first."]);
check("GET /auth/me with a broken token -> 401", request("GET", "/backend/auth/me", null, "abc.def.ghi")["status"] === 401);
check("GET /auth/me -> Amra", (request("GET", "/backend/auth/me", null, $amra)["body"]["email"] ?? null) === "amra.hodzic@example.com");
$r = request("POST", "/backend/auth/register", ["first_name" => "Reg", "last_name" => "Test", "email" => "reg.test@example.com",
    "password" => "Secret123", "role" => "admin"]);
check("POST /auth/register -> 201 with a token and role user",
    $r["status"] === 201 && isset($r["body"]["token"]) && $r["body"]["user"]["role"] === "user");
$reg_id = $r["body"]["user"]["id"] ?? 0;
$reg_token = $r["body"]["token"] ?? null;
check("POST /auth/register with a used email -> 400",
    request("POST", "/backend/auth/register", ["first_name" => "Reg", "last_name" => "Test", "email" => "reg.test@example.com",
        "password" => "Secret123"])["status"] === 400);
$me = request("PUT", "/backend/auth/me", ["first_name" => "Ćamil", "role" => "admin"], $reg_token)["body"];
check("PUT /auth/me -> new token, new name, role unchanged",
    isset($me["token"]) && ($me["user"]["first_name"] ?? null) === "Ćamil" && $me["user"]["role"] === "user");
check("PUT /auth/me/password with a wrong current password -> 400",
    request("PUT", "/backend/auth/me/password", ["current_password" => "x", "new_password" => "NewSecret1"], $reg_token)["status"] === 400);
check("PUT /auth/me/password -> 200 Password changed.",
    request("PUT", "/backend/auth/me/password", ["current_password" => "Secret123", "new_password" => "NewSecret1"], $reg_token)["body"]
    === ["message" => "Password changed."]);
request("DELETE", "/backend/users/$reg_id");   // Task 3 adds the admin token to this call
check("Swagger documents the auth endpoints with bearerAuth on /auth/me",
    documented($doc, "POST", "/auth/login") && documented($doc, "POST", "/auth/register") && documented($doc, "PUT", "/auth/me/password")
    && isset($doc["components"]["securitySchemes"]["bearerAuth"]) && isset($doc["paths"]["/auth/me"]["get"]["security"]));

echo "Cities\n";
$r = request("GET", "/backend/cities");
check("GET /cities -> 200 with apartment_count", $r["status"] === 200 && isset($r["body"][0]["apartment_count"]));
$r = request("POST", "/backend/cities", ["name" => "Route Test City"]);
check("POST /cities -> 201 with the new city", $r["status"] === 201 && $r["body"]["name"] === "Route Test City");
$id = $r["body"]["id"];
check("GET /cities/{id} -> 200", request("GET", "/backend/cities/$id")["status"] === 200);
check("PUT /cities/{id} -> 200 with the change", request("PUT", "/backend/cities/$id", ["region" => "R"])["body"]["region"] === "R");
$r = request("POST", "/backend/cities", []);
check("POST /cities without a name -> 400 with an error", $r["status"] === 400 && isset($r["body"]["error"]));
check("POST /cities with broken JSON -> 400, not 500", request("POST", "/backend/cities", "{bad json")["status"] === 400);
check("POST /cities with a list as postal_code -> 400, not 500",
    request("POST", "/backend/cities", ["name" => "Probe City", "postal_code" => ["1"]])["status"] === 400);
check("GET /cities/999999 -> 404", request("GET", "/backend/cities/999999")["status"] === 404);
check("GET /cities/abc -> 404 (no route)", request("GET", "/backend/cities/abc")["body"] === ["error" => "Endpoint not found."]);
check("DELETE /cities/1 (has apartments) -> 400", request("DELETE", "/backend/cities/1")["status"] === 400);
check("DELETE /cities/{id} -> 200 City deleted.", request("DELETE", "/backend/cities/$id")["body"] === ["message" => "City deleted."]);
check("Swagger documents all city endpoints",
    documented($doc, "GET", "/cities") && documented($doc, "POST", "/cities") && documented($doc, "GET", "/cities/{id}")
    && documented($doc, "PUT", "/cities/{id}") && documented($doc, "DELETE", "/cities/{id}"));

echo "Users\n";
$r = request("GET", "/backend/users");
check("GET /users -> 200 and no row has password_hash",
    $r["status"] === 200 && count($r["body"]) >= 6 && !array_filter($r["body"], fn($u) => array_key_exists("password_hash", $u)));
$new_user = ["first_name" => "Route", "last_name" => "Test", "email" => "route.test@example.com", "password" => "Secret123"];
$r = request("POST", "/backend/users", $new_user);
check("POST /users -> 201 without password_hash", $r["status"] === 201 && !array_key_exists("password_hash", $r["body"]));
$id = $r["body"]["id"];
check("POST /users with a used email -> 400",
    request("POST", "/backend/users", array_merge($new_user, ["email" => "amra.hodzic@example.com"]))["status"] === 400);
check("GET /users/{id} -> 200", request("GET", "/backend/users/$id")["status"] === 200);
check("PUT /users/{id} -> 200 with the new phone",
    request("PUT", "/backend/users/$id", ["phone" => "+387 61 111 111"])["body"]["phone"] === "+387 61 111 111");
check("GET /users/999999 -> 404", request("GET", "/backend/users/999999")["status"] === 404);
check("DELETE /users/{id} -> 200 User deleted.", request("DELETE", "/backend/users/$id")["body"] === ["message" => "User deleted."]);
check("Swagger documents all user endpoints",
    documented($doc, "GET", "/users") && documented($doc, "POST", "/users") && documented($doc, "GET", "/users/{id}")
    && documented($doc, "PUT", "/users/{id}") && documented($doc, "DELETE", "/users/{id}"));

echo "Apartments\n";
$r = request("GET", "/backend/apartments?city_id=1&status=available&max_price=200000");
check("GET /apartments with filters -> only apartment 1", $r["status"] === 200 && array_column($r["body"], "id") === [1]);
$r = request("GET", "/backend/apartments?min_price=&rooms=");
check("GET /apartments with empty filters -> all 8", $r["status"] === 200 && count($r["body"]) === 8);
check("GET /apartments?status=x -> 400", request("GET", "/backend/apartments?status=x")["status"] === 400);
check("GET /apartments/featured -> 3 apartments", count(request("GET", "/backend/apartments/featured")["body"]) === 3);
check("GET /apartments/1 -> 200 with the city name", request("GET", "/backend/apartments/1")["body"]["city_name"] === "Sarajevo");
$new_apartment = ["title" => "Route test apartment", "price" => 99000, "area_m2" => 40, "rooms" => 1, "address" => "Titova 1", "city_id" => 1];
$r = request("POST", "/backend/apartments", $new_apartment);
check("POST /apartments -> 201", $r["status"] === 201 && $r["body"]["title"] === "Route test apartment");
$id = $r["body"]["id"];
check("POST /apartments with price 0 -> 400",
    request("POST", "/backend/apartments", array_merge($new_apartment, ["price" => 0]))["status"] === 400);
check("PUT /apartments/{id} -> 200 with the change", request("PUT", "/backend/apartments/$id", ["status" => "sold"])["body"]["status"] === "sold");
check("GET /apartments/999999 -> 404", request("GET", "/backend/apartments/999999")["status"] === 404);
check("DELETE /apartments/{id} -> 200 Apartment deleted.",
    request("DELETE", "/backend/apartments/$id")["body"] === ["message" => "Apartment deleted."]);
check("Swagger documents all apartment endpoints",
    documented($doc, "GET", "/apartments") && documented($doc, "POST", "/apartments") && documented($doc, "GET", "/apartments/featured")
    && documented($doc, "GET", "/apartments/{id}") && documented($doc, "PUT", "/apartments/{id}") && documented($doc, "DELETE", "/apartments/{id}"));

// The live Nominatim answer is checked by hand (its policy allows one request per second)
echo "Geocoding\n";
check("GET /geocode without an address -> 400", request("GET", "/backend/geocode")["status"] === 400);
check("GET /geocode with a city that doesn't exist -> 400",
    request("GET", "/backend/geocode?address=Titova%201&city_id=999999")["status"] === 400);
check("Swagger documents GET /geocode", documented($doc, "GET", "/geocode"));

echo "Apartment images\n";
$r = request("GET", "/backend/apartment-images?apartment_id=1");
$listed = $r["status"] === 200 ? $r["body"] : [];
$old_main = array_values(array_filter($listed, fn($image) => $image["is_primary"] === 1))[0]["id"] ?? null;
check("GET /apartment-images?apartment_id=1 -> only apartment 1's images, one of them the main image",
    array_unique(array_column($listed, "apartment_id")) === [1] && $old_main !== null);
$r = request("POST", "/backend/apartment-images", ["apartment_id" => 1, "image_url" => "assets/img/route-test.jpg"]);
check("POST /apartment-images -> 201, not the main image", $r["status"] === 201 && $r["body"]["is_primary"] === 0);
$id = $r["body"]["id"];
check("PUT /apartment-images/{id} -> 200 with the new URL",
    request("PUT", "/backend/apartment-images/$id", ["image_url" => "assets/img/route-test-2.jpg"])["body"]["image_url"] === "assets/img/route-test-2.jpg");
check("PUT /apartment-images/{id}/primary -> 200, now the main image",
    request("PUT", "/backend/apartment-images/$id/primary")["body"]["is_primary"] === 1);
check("PUT /apartment-images/{old main}/primary -> 200 (restores the sample data)",
    request("PUT", "/backend/apartment-images/$old_main/primary")["body"]["is_primary"] === 1);
check("PUT /apartment-images/999999/primary -> 404", request("PUT", "/backend/apartment-images/999999/primary")["status"] === 404);
check("POST /apartment-images with a .gif -> 400",
    request("POST", "/backend/apartment-images", ["apartment_id" => 1, "image_url" => "x.gif"])["status"] === 400);
check("DELETE /apartment-images/{id} -> 200 Apartment image deleted.",
    request("DELETE", "/backend/apartment-images/$id")["body"] === ["message" => "Apartment image deleted."]);
check("Swagger documents all apartment image endpoints",
    documented($doc, "GET", "/apartment-images") && documented($doc, "POST", "/apartment-images")
    && documented($doc, "GET", "/apartment-images/{id}") && documented($doc, "PUT", "/apartment-images/{id}")
    && documented($doc, "DELETE", "/apartment-images/{id}") && documented($doc, "PUT", "/apartment-images/{id}/primary"));

echo "Inquiries\n";
check("GET /inquiries -> all 6", count(request("GET", "/backend/inquiries")["body"] ?? []) === 6);
check("GET /inquiries?user_id=3 -> Amra's 3", count(request("GET", "/backend/inquiries?user_id=3")["body"] ?? []) === 3);
$r = request("POST", "/backend/inquiries", ["user_id" => 3, "apartment_id" => 2, "message" => "Is there a parking space?"]);
check("POST /inquiries -> 201 with status new", $r["status"] === 201 && $r["body"]["status"] === "new");
$id = $r["body"]["id"];
check("PUT /inquiries/{id} -> 200 with the new message",
    request("PUT", "/backend/inquiries/$id", ["message" => "Is there a garage space?"])["body"]["message"] === "Is there a garage space?");
check("PUT /inquiries/{id}/reply -> 200 answered",
    request("PUT", "/backend/inquiries/$id/reply", ["admin_reply" => "Yes, one per apartment."])["body"]["status"] === "answered");
check("PUT /inquiries/{id} after the reply -> 400",
    request("PUT", "/backend/inquiries/$id", ["message" => "One more question"])["status"] === 400);
check("POST /inquiries about the sold apartment 7 -> 400",
    request("POST", "/backend/inquiries", ["user_id" => 3, "apartment_id" => 7, "message" => "Is it still for sale?"])["status"] === 400);
check("GET /inquiries/999999 -> 404", request("GET", "/backend/inquiries/999999")["status"] === 404);
check("DELETE /inquiries/{id} -> 200 Inquiry deleted.", request("DELETE", "/backend/inquiries/$id")["body"] === ["message" => "Inquiry deleted."]);
check("Swagger documents all inquiry endpoints",
    documented($doc, "GET", "/inquiries") && documented($doc, "POST", "/inquiries") && documented($doc, "GET", "/inquiries/{id}")
    && documented($doc, "PUT", "/inquiries/{id}") && documented($doc, "DELETE", "/inquiries/{id}") && documented($doc, "PUT", "/inquiries/{id}/reply"));

echo "Favorites\n";
$r = request("GET", "/backend/favorites?user_id=3");
check("GET /favorites?user_id=3 -> Amra's 3 saved apartments with their city",
    $r["status"] === 200 && count($r["body"]) === 3 && isset($r["body"][0]["city_name"]));
$r = request("POST", "/backend/favorites", ["user_id" => 3, "apartment_id" => 2]);
check("POST /favorites -> 201", $r["status"] === 201);
$id = $r["body"]["id"];
check("POST /favorites again (same apartment) -> 400", request("POST", "/backend/favorites", ["user_id" => 3, "apartment_id" => 2])["status"] === 400);
check("GET /favorites/{id} -> 200", request("GET", "/backend/favorites/$id")["status"] === 200);
$r = request("PUT", "/backend/favorites/$id", ["apartment_id" => 4]);
check("PUT /favorites/{id} -> 405: a favorite has nothing to edit",
    $r["status"] === 405 && $r["body"] === ["error" => "This method is not allowed for this endpoint."]);
check("DELETE /favorites/{id} -> 200 Favorite deleted.", request("DELETE", "/backend/favorites/$id")["body"] === ["message" => "Favorite deleted."]);
check("Swagger documents the favorite endpoints, and no PUT",
    documented($doc, "GET", "/favorites") && documented($doc, "POST", "/favorites") && documented($doc, "GET", "/favorites/{id}")
    && documented($doc, "DELETE", "/favorites/{id}") && !documented($doc, "PUT", "/favorites/{id}"));

echo "Sample data\n";
$counts = [];
foreach (["users", "cities", "apartments", "inquiries", "favorites", "apartment-images"] as $list) {
    $counts[] = count(request("GET", "/backend/$list")["body"] ?? []);
}
check("still 6 users, 5 cities, 8 apartments, 6 inquiries, 3 favorites, 16 images", $counts === [6, 5, 8, 6, 3, 16]);

echo $failed === 0 ? "\nAll checks passed.\n" : "\n$failed check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
