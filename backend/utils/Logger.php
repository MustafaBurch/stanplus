<?php
// Writes the two log files of the backend, one line per event:
//   logs/info.log   every request, logins, registrations, external API calls
//   logs/error.log  unhandled exceptions, failed logins, 401/403, external API failures
// Example: [2026-12-18 14:05:12] INFO GET /apartments 200 user=3 role=user 35ms
// Never pass a password or a token to these methods.
class Logger
{
    // The folder of the log files; test_services.php points it to a temporary folder
    public static $folder = __DIR__ . '/../logs';

    public static function info($message)
    {
        self::write("info.log", "INFO", $message);
    }

    public static function error($message)
    {
        self::write("error.log", "ERROR", $message);
    }

    // "GET /cities?x=1 200 user=3 role=user": who asked for what, and the answer's status.
    // The user comes from the token (AuthMiddleware); without one it is a guest.
    public static function request_summary($status)
    {
        $request = Flight::request();
        $user = Flight::get('user');
        $who = $user === null ? "user=- role=guest" : "user={$user['id']} role={$user['role']}";
        return "{$request->method} {$request->url} $status $who";
    }

    // LOCK_EX: two requests at the same time can't mix their lines
    private static function write($file, $level, $message)
    {
        $line = "[" . date("Y-m-d H:i:s") . "] $level $message" . PHP_EOL;
        file_put_contents(self::$folder . "/$file", $line, FILE_APPEND | LOCK_EX);
    }
}
