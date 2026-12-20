<?php
// Front controller: every API request enters here (through server.php or .htaccess).

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/utils/exceptions.php';
require_once __DIR__ . '/utils/Logger.php';
require_once __DIR__ . '/middleware/RequestLogMiddleware.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';

// PHP errors go to the error log, never into a JSON answer
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/error.log');
date_default_timezone_set('Europe/Sarajevo');   // the time in the log lines

// ===== Middleware =====

// Request logging: after every answer (also errors and 404), one line in info.log
Flight::onEvent('flight.response.sent', [new RequestLogMiddleware(), 'log']);

// Authentication (401) and the admin role check (403): created once here, attached to route groups
// in the route files: Flight::group('', function () { ... }, [Flight::auth_middleware(), Flight::admin_middleware()]);
Flight::register('auth_middleware', 'AuthMiddleware');
Flight::register('admin_middleware', 'RoleMiddleware', ['admin']);

// ===== Services: one object per request, used in routes as Flight::<name>() =====

require_once __DIR__ . '/services/CityService.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/ApartmentService.php';
require_once __DIR__ . '/services/ApartmentImageService.php';
require_once __DIR__ . '/services/InquiryService.php';
require_once __DIR__ . '/services/FavoriteService.php';
require_once __DIR__ . '/services/AuthService.php';

Flight::register('city_service', 'CityService');
Flight::register('user_service', 'UserService');
Flight::register('apartment_service', 'ApartmentService');
Flight::register('apartment_image_service', 'ApartmentImageService');
Flight::register('inquiry_service', 'InquiryService');
Flight::register('favorite_service', 'FavoriteService');
Flight::register('auth_service', 'AuthService');

// ===== Routes =====

require_once __DIR__ . '/routes/auth_routes.php';
require_once __DIR__ . '/routes/city_routes.php';
require_once __DIR__ . '/routes/user_routes.php';
require_once __DIR__ . '/routes/apartment_routes.php';
require_once __DIR__ . '/routes/geocode_routes.php';
require_once __DIR__ . '/routes/apartment_image_routes.php';
require_once __DIR__ . '/routes/inquiry_routes.php';
require_once __DIR__ . '/routes/favorite_routes.php';

// ===== Error handling middleware: every exception becomes {"error": "..."} with the right status =====

Flight::map('error', function (Throwable $e) {
    $status = $e instanceof HttpException ? $e->get_status() : 500;
    // A 500 is our bug or a database problem: the client gets a generic message,
    // the details (class, message, file, line) go only to the error log.
    $message = $status === 500 ? 'Something went wrong on the server.' : $e->getMessage();
    if ($status === 500) {
        $where = basename($e->getFile()) . ":" . $e->getLine();
        Logger::error(Logger::request_summary(500) . " " . get_class($e) . ": " . $e->getMessage() . " ($where)");
    }
    // A rejected request (no or bad token, wrong role, another user's data)
    if ($status === 401 || $status === 403) {
        Logger::error(Logger::request_summary($status) . " " . $message);
    }

    Flight::response()->clearBody()->status($status)->header('Content-Type', 'application/json')
        ->write(json_encode(['error' => $message]))->send();
});

// A URL that matches no route
Flight::map('notFound', function () {
    Flight::json(['error' => 'Endpoint not found.'], 404);
});

// A known URL with a method it doesn't have (e.g. PUT /favorites/1); Flight's default answer is plain text
Flight::map('methodNotFound', function () {
    Flight::json(['error' => 'This method is not allowed for this endpoint.'], 405);
});

Flight::start();
