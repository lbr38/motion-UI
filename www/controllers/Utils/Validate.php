<?php

namespace Controllers\Utils;
use Exception;
use DateTime;

class Validate
{
    /**
     *  Validate a string and return it
     */
    public static function string(string|int $string): string|int
    {
        return htmlspecialchars(stripslashes(trim($string)));
    }

    /**
     *  Check that the string contains only letters and numbers, additional valid characters can be passed in argument
     */
    public static function alphaNumeric(string $string, array $additionnalValidCharacters = []): bool
    {
        // If an empty string has been passed, it's valid
        if (empty($string)) {
            return true;
        }

        // If additional valid characters have been passed as argument, we ignore them in the test by replacing them with an empty string
        if (!empty($additionnalValidCharacters)) {
            if (!ctype_alnum(str_replace($additionnalValidCharacters, '', $string))) {
                return false;
            }

        // If no additional valid characters have been passed as argument, we simply test the string with ctype_alnum
        } else {
            if (!ctype_alnum($string)) {
                return false;
            }
        }

        return true;
    }

    /**
     *  Check that the string contains only letters and numbers, hyphen and underscore, additional valid characters can be passed in argument
     */
    public static function alphaNumericHyphen(string $string, array $additionnalValidCharacters = []): bool
    {
        // Merge the default valid characters with any additional valid characters passed as argument
        $validCharacters = ['-', '_'];

        if (!empty($additionnalValidCharacters)) {
            $validCharacters = array_merge($validCharacters, $additionnalValidCharacters);
        }

        return self::alphaNumeric($string, $validCharacters);
    }

    /**
     *  Validate an email address
     */
    public static function email(string $mail): bool
    {
        if (filter_var(trim($mail), FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        return false;
    }

    /**
     *  Validate a date in specific format, otherwise throw an exception
     */
    public static function date(string $date, string $format = 'Y-m-d'): void
    {
        if (!self::isDate($date, $format)) {
            throw new Exception(sprintf(__('Invalid date format, expected %s'), $format));
        }
    }

    /**
     *  Return true if the specified time is empty or matches the HH:MM format
     */
    public static function time(string $time): bool
    {
        return ($time === '' or self::isDate($time, 'H:i'));
    }

    /**
     *  Return true if the specified date is a string matching the specified format
     *  Accepts any type, as it can be used to check user controlled values (e.g. a cookie can be an array)
     */
    public static function isDate(mixed $date, string $format = 'Y-m-d'): bool
    {
        if (!is_string($date)) {
            return false;
        }

        $d = DateTime::createFromFormat($format, $date);

        return ($d !== false && $d->format($format) === $date);
    }

    /**
     *  Returns true if string is a valid md5 hash
     */
    public static function md5(string $md5): bool
    {
        $result = preg_match('/^[a-f0-9]{32}$/', $md5);

        // preg_match returns 1 if the pattern matches given subject, 0 if it does not, or FALSE if an error occurred.
        if ($result === 1) {
            return true;
        }

        return false;
    }
}
