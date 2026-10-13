<?php
// Copy this file to config.php and fill in your real values.
// config.php is in .gitignore and must never be committed.

class Config
{
    public static function DB_HOST()     { return 'localhost'; }
    public static function DB_PORT()     { return 3306; }
    public static function DB_NAME()     { return 'stanplus'; }
    public static function DB_USER()     { return 'root'; }
    public static function DB_PASSWORD() { return ''; }

    public static function JWT_SECRET()  { return 'change-me-to-a-long-random-string'; }

    // Nominatim (OpenStreetMap) has no API key, but requires an identifying User-Agent
    public static function NOMINATIM_USER_AGENT() { return 'StanPlus student project (your-email@stu.ibu.edu.ba)'; }
}
