<?php
require_once __DIR__ . '/exceptions.php';

/*
 * The checks most services share, written once. Every method throws a ValidationException (400) with a message
 * naming the field, and does nothing when the value is fine. The input can come from anywhere (the form, Postman,
 * a script), so the server checks it even when the page already did.
 */
class Validator
{
    public static function required($data, $fields)
    {
        foreach ($fields as $field) {
            $value = $data[$field] ?? null;
            // 0 and false are answers ("0 kg", "not active"), so only null and blank text count as missing.
            if ($value === null || (is_string($value) && trim($value) === '')) {
                throw new ValidationException("Field '$field' is required.");
            }
        }
    }

    // JSON can send a list, a number or true where text belongs. A list cast to string is the word "Array" plus a PHP
    // warning, which ends the request as a 500, so every check looks at the type before it treats a value as text.
    public static function text($value, $field)
    {
        if (!is_string($value)) {
            throw new ValidationException("Field '$field' must be text.");
        }
    }

    public static function length($value, $field, $min, $max)
    {
        self::text($value, $field);
        $length = mb_strlen(trim($value));
        if ($length < $min || $length > $max) {
            throw new ValidationException("Field '$field' must be between $min and $max characters long.");
        }
    }

    // filter_var accepts "5" from a form but not "4.5", "five" or "5abc".
    public static function integer($value, $field, $min = null, $max = null)
    {
        if (is_bool($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new ValidationException("Field '$field' must be a whole number.");
        }
        self::range((int) $value, $field, $min, $max);
    }

    // Quantities are DECIMAL columns. Only plain digits with an optional point: is_numeric() would also accept
    // "1e3", which MySQL reads as 1000.
    public static function decimal($value, $field, $min = null, $max = null)
    {
        if (!is_scalar($value) || is_bool($value) || !preg_match('/^-?\d+(\.\d+)?$/', (string) $value)) {
            throw new ValidationException("Field '$field' must be a number.");
        }
        self::range((float) $value, $field, $min, $max);
    }

    // JSON sends true/false, a form or a query string "1"/"0". Anything else ("yes", 2) is a mistake, not a flag.
    public static function boolean($value, $field)
    {
        if (!in_array($value, [true, false, 1, 0, '1', '0'], true)) {
            throw new ValidationException("Field '$field' must be true or false.");
        }
    }

    // Strict comparison: an ENUM column only accepts the exact text.
    public static function oneOf($value, $field, $allowed)
    {
        if (!in_array($value, $allowed, true)) {
            throw new ValidationException("Field '$field' must be one of: " . implode(', ', $allowed) . '.');
        }
    }

    public static function email($value, $field = 'email')
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException("Field '$field' must be a valid email address.");
        }
    }

    // Formatting the parsed value back and comparing catches dates PHP would silently roll over (30 February).
    // The parser refuses a NUL byte with an exception instead of false, which would become a 500.
    public static function datetime($value, $field)
    {
        $parsed = is_string($value) && !str_contains($value, "\0")
            ? DateTime::createFromFormat('Y-m-d H:i:s', $value)
            : false;
        if (!$parsed || $parsed->format('Y-m-d H:i:s') !== $value) {
            throw new ValidationException("Field '$field' must be a date and time (YYYY-MM-DD HH:MM:SS).");
        }
    }

    // A day, as <input type="date"> sends it. Only the years 1900 to 2099: it catches typing mistakes, and the day after
    // 9999-12-31 would be a date MySQL does not have. \z instead of $, which would also accept a line break at the end.
    public static function date($value, $field)
    {
        if (!is_string($value)
            || !preg_match('/^((?:19|20)\d{2})-(\d{2})-(\d{2})\z/', $value, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new ValidationException("Field '$field' must be a date (YYYY-MM-DD).");
        }
    }

    /*
     * For a NEW password only, never for the one typed at login: accounts from before the 72-byte limit must still be
     * able to log in. bcrypt reads only the first 72 bytes (strlen counts bytes, mb_strlen characters), so of a longer
     * password the rest would protect nothing, and it refuses a NUL byte with an exception, which would become a 500.
     */
    public static function password($value, $field = 'password')
    {
        self::text($value, $field);
        if (str_contains($value, "\0")) {
            throw new ValidationException("Field '$field' contains a character that is not allowed.");
        }
        if (strlen($value) > 72) {
            throw new ValidationException("Field '$field' must be at most 72 bytes long (letters like č count as 2).");
        }
        if (mb_strlen($value) < 8 || !preg_match('/[A-Za-z]/', $value) || !preg_match('/\d/', $value)) {
            throw new ValidationException("Field '$field' must have at least 8 characters, including a letter and a number.");
        }
    }

    private static function range($number, $field, $min, $max)
    {
        if ($min !== null && $number < $min) {
            throw new ValidationException("Field '$field' must be at least $min.");
        }
        if ($max !== null && $number > $max) {
            throw new ValidationException("Field '$field' must be at most $max.");
        }
    }
}
