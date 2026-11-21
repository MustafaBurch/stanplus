<?php
// Service test. Run from the project root:  php backend/services/test_services.php
// It checks the business rules of every service without HTTP. It adds its own test rows
// and deletes them again, so the sample data stays the same.
// (If it stops halfway, re-import database/stanplus.sql.)

if (php_sapi_name() !== 'cli') {
    exit("Run this file from the terminal.\n");   // never from the browser
}

// Log to the same file as the web app (index.php), not to the terminal
ini_set('error_log', __DIR__ . '/../logs/error.log');

require_once __DIR__ . '/CityService.php';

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

// (later tasks add their service sections above this line)
echo "Sample data\n";
check("still 5 cities", count($cities->get_all()) === 5);

echo $failed === 0 ? "\nAll checks passed.\n" : "\n$failed check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
