<?php
// DAO test. Run from the project root:  php backend/dao/test_dao.php
// It adds its own test rows, checks every DAO and deletes the rows again,
// so the sample data stays the same. (If it stops halfway, re-import database/stanplus.sql.)

if (php_sapi_name() !== 'cli') {
    exit("Run this file from the terminal.\n");   // never from the browser
}

require_once __DIR__ . '/UserDao.php';
require_once __DIR__ . '/CityDao.php';
require_once __DIR__ . '/ApartmentDao.php';
require_once __DIR__ . '/ApartmentImageDao.php';
require_once __DIR__ . '/InquiryDao.php';
require_once __DIR__ . '/FavoriteDao.php';

$failed = 0;

function check($label, $ok)
{
    global $failed;
    echo ($ok ? "  PASS  " : "  FAIL  ") . $label . "\n";
    if (!$ok) {
        $failed++;
    }
}

// Runs $action and returns the SQLSTATE code if the database refused it (23000 = constraint)
function db_error_code($action)
{
    try {
        $action();
        return null;
    } catch (PDOException $e) {
        return $e->getCode();
    }
}

$users = new UserDao();
$cities = new CityDao();
$apartments = new ApartmentDao();
$images = new ApartmentImageDao();
$inquiries = new InquiryDao();
$favorites = new FavoriteDao();

echo "CityDao\n";
$city = $cities->add(["name" => "Test City", "postal_code" => "00000", "hacker" => "x"]);
check("add() returns the new id and drops unknown keys", $city["id"] > 0 && !isset($city["hacker"]));
check("get_by_id() finds the new city", $cities->get_by_id($city["id"])["name"] === "Test City");
check("update() changes only the given field",
    $cities->update(["region" => "Test Region"], $city["id"]) === 1
    && $cities->get_by_id($city["id"])["postal_code"] === "00000");
check("get_by_name('Mostar') returns id 2", $cities->get_by_name("Mostar")["id"] === 2);
$counts = array_column($cities->get_all_with_apartment_count(), "apartment_count", "name");
check("get_all_with_apartment_count(): Sarajevo has 4 apartments", $counts["Sarajevo"] === 4);

echo "UserDao\n";
$user = $users->add([
    "first_name" => "Test", "last_name" => "User", "email" => "test.user@example.com",
    "password_hash" => password_hash("Test123!", PASSWORD_DEFAULT), "phone" => "+387 61 000 000",
]);
check("add() does not return password_hash", $user["id"] > 0 && !isset($user["password_hash"]));
check("get_all() never returns password_hash", !array_key_exists("password_hash", $users->get_all()[0]));
check("get_by_id() never returns password_hash", !array_key_exists("password_hash", $users->get_by_id($user["id"])));
check("new user gets the default role 'user'", $users->get_by_id($user["id"])["role"] === "user");
check("get_by_email() returns the hash for login",
    password_verify("Test123!", $users->get_by_email("test.user@example.com")["password_hash"]));
check("update() changes the phone", $users->update(["phone" => "+387 62 111 111"], $user["id"]) === 1);
check("count_by_role('admin') is 2", $users->count_by_role("admin") === 2);
check("a second account with the same email is refused", db_error_code(function () use ($users) {
    $users->add(["first_name" => "X", "last_name" => "Y", "email" => "amra.hodzic@example.com", "password_hash" => "x"]);
}) === "23000");

echo "ApartmentDao\n";
$apartment = $apartments->add([
    "title" => "Test apartment", "price" => 100000, "area_m2" => 50, "rooms" => 2, "floor" => 1,
    "year_built" => 2026, "address" => "Test street 1", "city_id" => $city["id"], "created_by" => $user["id"],
]);
check("get_by_id() includes the city name", $apartments->get_by_id($apartment["id"])["city_name"] === "Test City");
check("search(): available in Sarajevo up to 200.000 KM -> only apartment 1",
    array_column($apartments->search(["city_id" => 1, "status" => "available", "max_price" => 200000]), "id") === [1]);
check("search(): sort price_asc puts the cheapest first (89.000 KM, id 7)",
    $apartments->search(["sort" => "price_asc"])[0]["id"] === 7);
check("search(): an unknown sort key falls back to newest", count($apartments->search(["sort" => "DROP TABLE"])) === 9);
$featured = $apartments->get_featured(3);
check("get_featured(3) returns 3 available apartments",
    count($featured) === 3 && array_unique(array_column($featured, "status")) === ["available"]);
check("update_coordinates() saves latitude and longitude",
    $apartments->update_coordinates($apartment["id"], 43.8563, 18.4131) === 1
    && $apartments->get_by_id($apartment["id"])["latitude"] === "43.8563000");
check("count_by_status() adds up to count_all()",
    array_sum(array_column($apartments->count_by_status(), "total")) === $apartments->count_all());
check("count_by_city() counts the test apartment", $apartments->count_by_city($city["id"]) === 1);

echo "ApartmentImageDao\n";
$image1 = $images->add(["apartment_id" => $apartment["id"], "image_url" => "test-1.jpg", "is_primary" => 1]);
$image2 = $images->add(["apartment_id" => $apartment["id"], "image_url" => "test-2.jpg", "is_primary" => 0]);
check("get_by_apartment() returns 2 images, main image first",
    array_column($images->get_by_apartment($apartment["id"]), "id") === [$image1["id"], $image2["id"]]);
check("get_by_id() of the apartment includes the main image",
    $apartments->get_by_id($apartment["id"])["primary_image"] === "test-1.jpg");
check("set_primary() makes image 2 the only main image",
    $images->set_primary($apartment["id"], $image2["id"]) === true
    && array_column($images->get_by_apartment($apartment["id"]), "is_primary", "id") === [$image2["id"] => 1, $image1["id"] => 0]);
check("set_primary() refuses an image of another apartment and changes nothing",
    $images->set_primary($apartment["id"], 1) === false
    && $images->get_by_apartment($apartment["id"])[0]["id"] === $image2["id"]);

echo "InquiryDao\n";
$inquiry = $inquiries->add(["user_id" => $user["id"], "apartment_id" => $apartment["id"], "message" => "Test question"]);
$saved = $inquiries->get_by_id($inquiry["id"]);
check("a new inquiry gets the default status 'new'", $saved["status"] === "new");
check("get_by_id() includes user and apartment names",
    $saved["user_name"] === "Test User" && $saved["apartment_title"] === "Test apartment");
check("reply() saves the answer and the status",
    $inquiries->reply($inquiry["id"], "Test answer") === 1
    && $inquiries->get_by_id($inquiry["id"])["status"] === "answered");
check("get_by_user(3): Amra has 3 inquiries", count($inquiries->get_by_user(3)) === 3);
check("count_by_status('new') is 2", $inquiries->count_by_status("new") === 2);

echo "FavoriteDao\n";
$favorites->add(["user_id" => $user["id"], "apartment_id" => $apartment["id"]]);
check("exists() is true after add()", $favorites->exists($user["id"], $apartment["id"]));
check("saving the same apartment twice is refused", db_error_code(function () use ($favorites, $user, $apartment) {
    $favorites->add(["user_id" => $user["id"], "apartment_id" => $apartment["id"]]);
}) === "23000");
check("get_by_user() returns the saved apartment", $favorites->get_by_user($user["id"])[0]["id"] === $apartment["id"]);
check("get_by_user(3): Amra has 3 favorites", count($favorites->get_by_user(3)) === 3);
check("delete_by_user_and_apartment() removes it",
    $favorites->delete_by_user_and_apartment($user["id"], $apartment["id"]) === 1
    && !$favorites->exists($user["id"], $apartment["id"]));
$favorites->add(["user_id" => $user["id"], "apartment_id" => $apartment["id"]]);  // again, for the CASCADE check

echo "Foreign keys and delete rules\n";
check("RESTRICT: a city that has apartments cannot be deleted", db_error_code(function () use ($cities, $city) {
    $cities->delete($city["id"]);
}) === "23000");
check("FK: an apartment in a city that doesn't exist is refused", db_error_code(function () use ($apartments) {
    $apartments->add(["title" => "X", "price" => 1, "area_m2" => 1, "rooms" => 1, "address" => "X", "city_id" => 999]);
}) === "23000");

$second = $apartments->add([
    "title" => "Second test apartment", "price" => 1, "area_m2" => 1, "rooms" => 1,
    "address" => "Test street 2", "city_id" => $city["id"], "created_by" => $user["id"],
]);
check("CASCADE: deleting an apartment also deletes its images, inquiries and favorites",
    $apartments->delete($apartment["id"]) === 1
    && $images->get_by_apartment($apartment["id"]) === []
    && $inquiries->get_by_id($inquiry["id"]) === null
    && !$favorites->exists($user["id"], $apartment["id"]));
check("SET NULL: deleting a user keeps their apartment, created_by becomes NULL",
    $users->delete($user["id"]) === 1
    && $apartments->get_by_id($second["id"])["created_by"] === null);

// Clean up the rest of the test data
$apartments->delete($second["id"]);
check("the empty test city can now be deleted", $cities->delete($city["id"]) === 1);

echo "Sample data\n";
check("still 6 users, 5 cities, 8 apartments, 16 images, 6 inquiries, 3 favorites",
    [$users->count_all(), $cities->count_all(), $apartments->count_all(),
     $images->count_all(), $inquiries->count_all(), $favorites->count_all()] === [6, 5, 8, 16, 6, 3]);

echo $failed === 0 ? "\nAll checks passed.\n" : "\n$failed check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
