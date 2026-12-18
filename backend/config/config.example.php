<?php
// Copy this file to config.php and fill in your real values.
// config.php is in .gitignore and must never be committed.

class Config
{
    public static function DB_HOST()     { return self::get_env('DB_HOST', '127.0.0.1'); }
    public static function DB_PORT()     { return self::get_env('DB_PORT', 3306); }
    public static function DB_NAME()     { return self::get_env('DB_NAME', 'stanplus'); }
    public static function DB_USER()     { return self::get_env('DB_USER', 'root'); }
    public static function DB_PASSWORD() { return self::get_env('DB_PASSWORD', ''); }

    // Signs the login tokens: a long random string, at least 32 characters (HS256 needs 256 bits)
    public static function JWT_SECRET()  { return self::get_env('JWT_SECRET', 'change-me-to-a-long-random-string'); }

    // Nominatim (OpenStreetMap) has no API key, but requires an identifying User-Agent
    public static function NOMINATIM_USER_AGENT() { return self::get_env('NOMINATIM_USER_AGENT', 'StanPlus student project (your-email@stu.ibu.edu.ba)'); }
    public static function NOMINATIM_URL()        { return self::get_env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'); }
    public static function NOMINATIM_TIMEOUT()    { return self::get_env('NOMINATIM_TIMEOUT', 5); }   // seconds

    // A server environment variable (e.g. on the hosting platform) wins over the default value
    private static function get_env($name, $default)
    {
        $value = getenv($name);
        return $value !== false ? $value : $default;
    }
}
