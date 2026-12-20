<?php
// Service test. Run from the project root:  php backend/services/test_services.php
// It checks the business rules of every service without HTTP. It adds its own test rows
// and deletes them again, so the sample data stays the same.
// (If it stops halfway, re-import database/stanplus.sql.)

if (php_sapi_name() !== 'cli') {
    exit("Run this file from the terminal.\n");   // never from the browser
}

require __DIR__ . '/../vendor/autoload.php';   // Composer libraries (firebase/php-jwt)
require_once __DIR__ . '/../utils/Logger.php';

// The test writes its log lines to a temporary folder, so the real logs only show real requests
Logger::$folder = sys_get_temp_dir();
ini_set('error_log', sys_get_temp_dir() . '/stanplus-php-error.log');

require_once __DIR__ . '/CityService.php';
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/ApartmentService.php';
require_once __DIR__ . '/NominatimService.php';
require_once __DIR__ . '/ApartmentImageService.php';
require_once __DIR__ . '/InquiryService.php';
require_once __DIR__ . '/FavoriteService.php';
require_once __DIR__ . '/AuthService.php';

use Firebase\JWT\JWT;

// No test may call the real Nominatim: an address where nothing listens, and a fake (as in lecture 4)
$offline = new NominatimService("http://127.0.0.1:9", 2);
class FakeNominatim extends NominatimService
{
    public function geocode($address, $city_name)
    {
        return ["latitude" => 43.85, "longitude" => 18.41, "display_name" => "$address, $city_name"];
    }
}

$failed = 0;

function check($label, $ok)
{
    global $failed;
    echo ($ok ? "  PASS  " : "  FAIL  ") . $label . "\n";
    if (!$ok) {
        $failed++;
    }
}

// The HTTP status of the HttpException that $action throws, or null if it throws none
function error_status($action)
{
    try {
        $action();
        return null;
    } catch (HttpException $e) {
        return $e->get_status();
    }
}

echo "CityService\n";
$cities = new CityService();
$city = $cities->add(["name" => "Test City M3", "postal_code" => "12345", "id" => 999]);
check("add() saves a valid city and ignores a client id", $city["id"] !== 999 && $city["name"] === "Test City M3");
check("name is required", error_status(fn() => $cities->add(["postal_code" => "12345"])) === 400);
check("a name of spaces only counts as missing", error_status(fn() => $cities->add(["name" => "   "])) === 400);
check("a name over 100 characters is refused", error_status(fn() => $cities->add(["name" => str_repeat("a", 101)])) === 400);
$long = $cities->add(["name" => str_repeat("ć", 100)]);
check("100 x 'ć' is 100 characters and is accepted", mb_strlen($long["name"]) === 100);
$cities->delete($long["id"]);
check("a duplicate name is refused", error_status(fn() => $cities->add(["name" => "Sarajevo"])) === 400);
check("the postal code must be 5 digits", error_status(fn() => $cities->add(["name" => "X City", "postal_code" => "71a00"])) === 400);
check("an empty postal code is saved as NULL", $cities->update($city["id"], ["postal_code" => ""])["postal_code"] === null);
check("update() may keep its own name", $cities->update($city["id"], ["name" => "Test City M3", "region" => "Test"])["region"] === "Test");
check("update() with no editable field -> 400", error_status(fn() => $cities->update($city["id"], ["hacker" => 1])) === 400);
check("get_by_id() of a missing city -> 404", error_status(fn() => $cities->get_by_id(999999)) === 404);
check("update() of a missing city -> 404", error_status(fn() => $cities->update(999999, ["name" => "X"])) === 404);
check("get_all() includes apartment_count", array_column($cities->get_all(), "apartment_count", "name")["Sarajevo"] === 4);
check("a city that has apartments can't be deleted", error_status(fn() => $cities->delete(1)) === 400);
$cities->delete($city["id"]);
check("delete() removes an empty city", error_status(fn() => $cities->get_by_id($city["id"])) === 404);

echo "UserService\n";
$users = new UserService();
$user = $users->add(["first_name" => "Test", "last_name" => "User", "email" => " Test.M3@Example.com ",
    "password" => "Secret123", "role" => "", "password_hash" => "x"]);
check("add() returns the user without password_hash", $user["id"] > 0 && !array_key_exists("password_hash", $user));
check("the email is saved trimmed and lowercase", $user["email"] === "test.m3@example.com");
check("an empty role becomes the default role 'user'", $user["role"] === "user");
check("the password is stored as a hash", password_verify("Secret123", (new UserDao())->get_by_email("test.m3@example.com")["password_hash"]));
check("an email that differs only by spaces/capitals is a duplicate",
    error_status(fn() => $users->add(["first_name" => "A", "last_name" => "B", "email" => " AMRA.HODZIC@example.com ", "password" => "Secret123"])) === 400);
check("an invalid email is refused", error_status(fn() => $users->add(["first_name" => "A", "last_name" => "B", "email" => "not-an-email", "password" => "Secret123"])) === 400);
check("a password is required on create", error_status(fn() => $users->add(["first_name" => "A", "last_name" => "B", "email" => "a.b@example.com"])) === 400);
check("a password under 8 characters is refused", error_status(fn() => $users->update($user["id"], ["password" => "short"])) === 400);
check("an unknown role is refused", error_status(fn() => $users->update($user["id"], ["role" => "superadmin"])) === 400);
check("update() keeps the same email without a duplicate error",
    $users->update($user["id"], ["email" => "test.m3@example.com", "phone" => "+387 61 000 000"])["phone"] === "+387 61 000 000");
$users->update($user["id"], ["password" => "NewSecret1"]);
check("update() re-hashes a new password", password_verify("NewSecret1", (new UserDao())->get_by_email("test.m3@example.com")["password_hash"]));
// Last-admin rule: make Selma (2) a user for a moment, so Emir (1) is the only admin
$users->update(2, ["role" => "user"]);
check("the last admin can't become a user", error_status(fn() => $users->update(1, ["role" => "user"])) === 400);
check("the last admin can't be deleted", error_status(fn() => $users->delete(1)) === 400);
check("the last admin can't become a user with spaces around the role either",
    error_status(fn() => $users->update(1, ["role" => " user "])) === 400);
$users->update(1, ["role" => "admin"]);   // (only needed if the check above failed)
$users->update(2, ["role" => "admin"]);
$users->delete($user["id"]);
check("delete() removes the user", error_status(fn() => $users->get_by_id($user["id"])) === 404);

echo "ApartmentService\n";
$apartments = new ApartmentService(new ApartmentDao(), new CityDao(), $offline);
// What an admin form sends: numbers as text, empty optional fields, and fields the client may not set
$valid = ["title" => "Test apartment M3", "price" => "150000", "area_m2" => 55.5, "rooms" => "3", "floor" => "",
    "status" => "", "address" => "Test street 1", "city_id" => 1, "latitude" => 1, "longitude" => 1, "created_by" => 1];
$apartment = $apartments->add($valid);
check("add() accepts numbers sent as strings", $apartment["id"] > 0 && $apartment["rooms"] === 3);
check("an empty floor is saved as NULL, not an error", $apartment["floor"] === null);
check("the client can't set coordinates or created_by",
    $apartment["latitude"] === null && $apartment["longitude"] === null && $apartment["created_by"] === null);
check("an empty status becomes 'available'; the city name is included",
    $apartment["status"] === "available" && $apartment["city_name"] === "Sarajevo");
foreach ([["price" => 0], ["price" => "abc"], ["rooms" => "2.5"], ["rooms" => 21], ["floor" => -3],
          ["year_built" => 1899], ["year_built" => (int) date("Y") + 6], ["status" => "rented"],
          ["city_id" => 999999], ["title" => ""], ["address" => str_repeat("a", 256)]] as $bad) {
    check("refused: " . mb_strimwidth(json_encode($bad), 0, 40, "..."), error_status(fn() => $apartments->add(array_merge($valid, $bad))) === 400);
}
check("update() changes the status", $apartments->update($apartment["id"], ["status" => "reserved"])["status"] === "reserved");
check("update() with only an empty status changes nothing (no 500)",
    $apartments->update($apartment["id"], ["status" => ""])["status"] === "reserved");
check("search() with empty filters returns everything", count($apartments->search(["min_price" => "", "rooms" => ""])) === 9);
check("search(): available in Sarajevo up to 200.000 -> apartment 1",
    array_column($apartments->search(["city_id" => "1", "status" => "available", "max_price" => "200000"]), "id") === [1]);
check("search() refuses a negative price", error_status(fn() => $apartments->search(["min_price" => "-5"])) === 400);
check("search() refuses an unknown status", error_status(fn() => $apartments->search(["status" => "x"])) === 400);
check("search() refuses an unknown sort", error_status(fn() => $apartments->search(["sort" => "DROP TABLE"])) === 400);
check("get_featured() returns 3 by default", count($apartments->get_featured()) === 3);
check("get_featured(13) is refused", error_status(fn() => $apartments->get_featured(13)) === 400);
$apartments->delete($apartment["id"]);
check("delete() removes the apartment", error_status(fn() => $apartments->get_by_id($apartment["id"])) === 404);

echo "NominatimService\n";
check("Nominatim unreachable -> 503", error_status(fn() => $offline->geocode("Zagrebačka 12", "Sarajevo")) === 503);
$error_log = file(sys_get_temp_dir() . "/error.log", FILE_IGNORE_NEW_LINES);
check("the failure is in error.log with the real reason and the address",
    str_contains(end($error_log), "ERROR Nominatim: no answer") && str_contains(end($error_log), "Zagrebačka 12, Sarajevo"));

$with_map = new ApartmentService(new ApartmentDao(), new CityDao(), new FakeNominatim());
$apartment = $with_map->add($valid);   // $valid from the ApartmentService section
check("add() saves the coordinates Nominatim found", $apartment["latitude"] === "43.8500000");
$without_map = new ApartmentService(new ApartmentDao(), new CityDao(), $offline);
check("a price change keeps the coordinates (no new lookup)",
    $without_map->update($apartment["id"], ["price" => 160000])["latitude"] === "43.8500000");
check("an address change while Nominatim is down clears the old coordinates, but saves",
    $without_map->update($apartment["id"], ["address" => "Other street 2"])["latitude"] === null);
$saved = $without_map->add($valid);
check("add() while Nominatim is down still saves the apartment", $saved["id"] > 0 && $saved["latitude"] === null);
check("find_location() needs an address", error_status(fn() => $with_map->find_location("", 1)) === 400);
check("find_location() needs an existing city", error_status(fn() => $with_map->find_location("Titova 1", 999999)) === 400);
check("find_location() returns the location", $with_map->find_location("Titova 1", 1)["display_name"] === "Titova 1, Sarajevo");
check("find_location() while Nominatim is down -> 503", error_status(fn() => $without_map->find_location("Titova 1", 1)) === 503);
$owned = $with_map->add_for_user($valid, ["id" => 1, "role" => "admin"]);
check("add_for_user() sets created_by to the admin who saves it", $owned["created_by"] === 1);
$with_map->delete($owned["id"]);
$with_map->delete($apartment["id"]);
$with_map->delete($saved["id"]);

echo "ApartmentImageService\n";
// A test apartment made with the DAO directly (no geocoding needed here)
$fixture = (new ApartmentDao())->add(["title" => "Image test", "price" => 1, "area_m2" => 1, "rooms" => 1, "address" => "X", "city_id" => 1]);
$images = new ApartmentImageService();
$first = $images->add(["apartment_id" => $fixture["id"], "image_url" => "assets/img/apartment-1.jpg", "is_primary" => 0]);
$second = $images->add(["apartment_id" => $fixture["id"], "image_url" => "https://example.com/photo.webp"]);
check("the first image becomes the main image", $first["is_primary"] === 1);
check("the second image is not the main image", $second["is_primary"] === 0);
foreach (["javascript:alert(1)", "photo.gif", ""] as $bad_url) {
    check("refused image_url: '$bad_url'", error_status(fn() => $images->add(["apartment_id" => $fixture["id"], "image_url" => $bad_url])) === 400);
}
check("an image for a missing apartment is refused", error_status(fn() => $images->add(["apartment_id" => 999999, "image_url" => "a.jpg"])) === 400);
check("set_primary() moves the main image",
    $images->set_primary($second["id"])["is_primary"] === 1 && $images->get_by_id($first["id"])["is_primary"] === 0);
check("update() changes only the URL",
    $images->update($first["id"], ["image_url" => "b.png", "is_primary" => 1])["is_primary"] === 0);
check("get_all(apartment_id) lists 2 images", count($images->get_all($fixture["id"])) === 2);
check("get_all('abc') is refused", error_status(fn() => $images->get_all("abc")) === 400);
check("set_primary() of a missing image -> 404", error_status(fn() => $images->set_primary(999999)) === 404);
(new ApartmentDao())->delete($fixture["id"]);   // CASCADE removes the images

echo "InquiryService\n";
// Sample data: user 3 is Amra Hodžić, 4 Kenan Begić, 1 Emir (admin); apartment 7 is sold; inquiry 1 is Lejla's (user 5).
// The users as AuthMiddleware gives them to the routes (from the token):
$amra = ["id" => 3, "role" => "user"];
$kenan = ["id" => 4, "role" => "user"];
$emir = ["id" => 1, "role" => "admin"];
$inquiries = new InquiryService();
$inquiry = $inquiries->add_for_user(["user_id" => 5, "apartment_id" => 1, "message" => "Is parking included?",
    "status" => "closed", "admin_reply" => "x"], $amra);
check("a new inquiry is 'new' without a reply, whatever the client sends",
    $inquiry["status"] === "new" && $inquiry["admin_reply"] === null && $inquiry["user_name"] === "Amra Hodžić");
check("add_for_user() takes user_id from the user, not the body", $inquiry["user_id"] === 3);
check("an inquiry about a sold apartment is refused",
    error_status(fn() => $inquiries->add_for_user(["apartment_id" => 7, "message" => "Is it still available?"], $amra)) === 400);
check("a message under 10 characters is refused",
    error_status(fn() => $inquiries->add_for_user(["apartment_id" => 1, "message" => "Hi"], $amra)) === 400);
check("a user that no longer exists is refused",
    error_status(fn() => $inquiries->add_for_user(["apartment_id" => 1, "message" => "A real question"], ["id" => 999999, "role" => "user"])) === 400);
check("the message can be edited while new",
    $inquiries->update_for_user($inquiry["id"], ["message" => "Is parking included in the price?"], $amra)["message"] === "Is parking included in the price?");
check("a user can't edit another user's inquiry -> 403",
    error_status(fn() => $inquiries->update_for_user($inquiry["id"], ["message" => "Changed question"], $kenan)) === 403);
check("a user can't read another user's inquiry (1 is Lejla's) -> 403", error_status(fn() => $inquiries->get_by_id_for_user(1, $amra)) === 403);
check("an admin can read any inquiry", $inquiries->get_by_id_for_user(1, $emir)["id"] === 1);
check("a user's list ignores another user_id", count($inquiries->get_all_for_user($kenan, 3)) === 1);
check("an admin's list can be filtered by user", count($inquiries->get_all_for_user($emir, 3)) === 4);
check("an admin's list without a filter has all inquiries", count($inquiries->get_all_for_user($emir)) === 7);
check("a reply needs text", error_status(fn() => $inquiries->reply($inquiry["id"], ["admin_reply" => ""])) === 400);
check("a reply can't set the status back to new", error_status(fn() => $inquiries->reply($inquiry["id"], ["admin_reply" => "Yes.", "status" => "new"])) === 400);
check("reply() saves the answer as 'answered'", $inquiries->reply($inquiry["id"], ["admin_reply" => "Yes, it is."])["status"] === "answered");
check("an answered inquiry can't be edited",
    error_status(fn() => $inquiries->update_for_user($inquiry["id"], ["message" => "Changed my question"], $amra)) === 400);
check("reply() to a missing inquiry -> 404", error_status(fn() => $inquiries->reply(999999, ["admin_reply" => "x"])) === 404);
check("a user can't delete another user's inquiry -> 403", error_status(fn() => $inquiries->delete_for_user($inquiry["id"], $kenan)) === 403);
check("a user can't delete an answered inquiry -> 400", error_status(fn() => $inquiries->delete_for_user($inquiry["id"], $amra)) === 400);
check("an admin can delete an answered inquiry", error_status(fn() => $inquiries->delete_for_user($inquiry["id"], $emir)) === null);
$new_inquiry = $inquiries->add_for_user(["apartment_id" => 1, "message" => "Can I see it on Saturday?"], $amra);
$inquiries->delete_for_user($new_inquiry["id"], $amra);
check("delete_for_user() deletes the own new inquiry", count($inquiries->get_all(3)) === 3);

echo "FavoriteService\n";
$favorites = new FavoriteService();
$favorite = $favorites->add_for_user(["user_id" => 5, "apartment_id" => 2], $amra);
check("add_for_user() saves a favorite of the user, not of the body's user_id", $favorite["id"] > 0 && $favorite["user_id"] === 3);
check("the same apartment twice is refused with a message, not a 500",
    error_status(fn() => $favorites->add_for_user(["apartment_id" => 1], $amra)) === 400);
check("a missing apartment is refused", error_status(fn() => $favorites->add_for_user(["apartment_id" => 999999], $amra)) === 400);
check("a user's list is always their own saved apartments", count($favorites->get_all_for_user($amra, 4)) === 4);
check("a user can't read another user's favorite -> 403", error_status(fn() => $favorites->get_by_id_for_user($favorite["id"], $kenan)) === 403);
check("a user can't delete another user's favorite -> 403", error_status(fn() => $favorites->delete_for_user($favorite["id"], $kenan)) === 403);
$favorites->delete_for_user($favorite["id"], $amra);
check("delete_for_user() removes the own favorite", count($favorites->get_all(3)) === 3);

echo "AuthService\n";
$auth = new AuthService();
$result = $auth->register(["first_name" => "Auth", "last_name" => "Test", "email" => "auth.test@example.com",
    "password" => "Secret123", "role" => "admin"]);
check("register() ignores the role and returns a token", $result["user"]["role"] === "user" && is_string($result["token"]));
check("register() never returns password_hash", !array_key_exists("password_hash", $result["user"]));
check("the token holds the user", $auth->verify_token($result["token"])["email"] === "auth.test@example.com");
check("login() with the right password -> token",
    isset($auth->login(["email" => "auth.test@example.com", "password" => "Secret123"])["token"]));
check("login() with a wrong password -> 401",
    error_status(fn() => $auth->login(["email" => "auth.test@example.com", "password" => "Wrong1234"])) === 401);
check("login() with an unknown email -> 401",
    error_status(fn() => $auth->login(["email" => "nobody@example.com", "password" => "Secret123"])) === 401);
check("login() without a password -> 400", error_status(fn() => $auth->login(["email" => "auth.test@example.com"])) === 400);
$error_log = file_get_contents(sys_get_temp_dir() . "/error.log");
check("a failed login is in error.log with the email, never the password",
    str_contains($error_log, "Failed login: email=auth.test@example.com") && !str_contains($error_log, "Wrong1234"));
$expired = JWT::encode(["exp" => time() - 10, "user" => ["id" => 1]], Config::JWT_SECRET(), "HS256");
check("an expired token -> 401", error_status(fn() => $auth->verify_token($expired)) === 401);
$forged = JWT::encode(["exp" => time() + 60, "user" => ["id" => 1, "role" => "admin"]], str_repeat("wrong-secret", 4), "HS256");
check("a token signed with another secret -> 401", error_status(fn() => $auth->verify_token($forged)) === 401);
check("a broken token -> 401", error_status(fn() => $auth->verify_token("abc.def.ghi")) === 401);
$users = new UserService();
$id = $result["user"]["id"];
check("update_profile() can't change the role",
    $users->update_profile($id, ["phone" => "+387 61 000 000", "role" => "admin"])["role"] === "user");
check("AuthService::update_profile() returns a new token with the new name",
    $auth->verify_token($auth->update_profile($id, ["first_name" => "Ćamil"])["token"])["first_name"] === "Ćamil");
check("change_password() with a wrong current password -> 400",
    error_status(fn() => $users->change_password($id, ["current_password" => "Nope12345", "new_password" => "NewSecret1"])) === 400);
check("change_password() with a too short new password -> 400",
    error_status(fn() => $users->change_password($id, ["current_password" => "Secret123", "new_password" => "short"])) === 400);
$users->change_password($id, ["current_password" => "Secret123", "new_password" => "NewSecret1"]);
check("after change_password() the new password logs in",
    isset($auth->login(["email" => "auth.test@example.com", "password" => "NewSecret1"])["token"]));
$users->delete($id);

echo "Sample data\n";
check("still 6 users, 5 cities, 8 apartments, 16 images, 6 inquiries, 3 favorites",
    [count((new UserDao())->get_all()), count((new CityDao())->get_all()), (new ApartmentDao())->count_all(),
     (new ApartmentImageDao())->count_all(), (new InquiryDao())->count_all(), (new FavoriteDao())->count_all()] === [6, 5, 8, 16, 6, 3]);

echo $failed === 0 ? "\nAll checks passed.\n" : "\n$failed check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
