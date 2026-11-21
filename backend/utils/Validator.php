<?php
require_once __DIR__ . '/exceptions.php';

// The common checks, written once. Each one throws a ValidationException (400)
// with a message that names the field.
class Validator
{
    // Every field must be present and not null (BaseService::clean() already turned "" into null)
    public static function required($data, $fields)
    {
        foreach ($fields as $field) {
            if (!isset($data[$field])) {
                throw new ValidationException("Field '$field' is required.");
            }
        }
    }

    // Text length in characters (mb_strlen), so "ć" counts as one character, not two bytes
    public static function length($value, $field, $min, $max)
    {
        if (!is_scalar($value) || mb_strlen((string) $value) < $min || mb_strlen((string) $value) > $max) {
            throw new ValidationException("Field '$field' must be between $min and $max characters long.");
        }
    }

    // A whole number in a range; "3" is accepted, "2.5" and "abc" are not
    public static function integer($value, $field, $min, $max)
    {
        $options = ["options" => ["min_range" => $min, "max_range" => $max]];
        if (filter_var($value, FILTER_VALIDATE_INT, $options) === false) {
            throw new ValidationException("Field '$field' must be a whole number between $min and $max.");
        }
    }

    // Any number in a range (prices, areas); "150000.50" is accepted
    public static function number($value, $field, $min, $max)
    {
        if (!is_numeric($value) || $value < $min || $value > $max) {
            throw new ValidationException("Field '$field' must be a number between $min and $max.");
        }
    }

    public static function email($value, $field = "email")
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException("Field '$field' must be a valid email address.");
        }
    }

    // One of a fixed list of values, e.g. a status
    public static function in_list($value, $field, $allowed)
    {
        if (!in_array($value, $allowed, true)) {
            throw new ValidationException("Field '$field' must be one of: " . implode(", ", $allowed) . ".");
        }
    }
}
