<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Input validation helper. Each method returns an error string or null.
 */
final class Validator
{
    public static function required(mixed $value): ?string
    {
        return trim((string) $value) === '' ? 'This field is required.' : null;
    }

    public static function email(mixed $value, bool $required = true): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $required ? 'E-mail address is required.' : null;
        }
        return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid e-mail address.';
    }

    public static function mobile(mixed $value, bool $required = true): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';
        if ($digits === '') {
            return $required ? 'Mobile number is required.' : null;
        }
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }
        return preg_match('/^[6-9][0-9]{9}$/', $digits) ? null : 'Enter a valid 10-digit Indian mobile number.';
    }

    public static function length(mixed $value, int $min, int $max, string $label = 'Field'): ?string
    {
        $len = mb_strlen(trim((string) $value));
        if ($len < $min || $len > $max) {
            return sprintf('%s must be between %d and %d characters.', $label, $min, $max);
        }
        return null;
    }

    public static function date(mixed $value): ?string
    {
        $value = (string) $value;
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts === false ? 'Enter a valid date.' : null;
    }

    public static function in(mixed $value, array $allowed): ?string
    {
        return in_array((string) $value, array_map('strval', $allowed), true) ? null : 'Select a valid option.';
    }

    public static function intRange(mixed $value, int $min, int $max): ?string
    {
        if (!is_numeric($value)) {
            return 'Enter a number.';
        }
        $number = (int) $value;
        return ($number < $min || $number > $max) ? sprintf('Enter a value between %d and %d.', $min, $max) : null;
    }

    public static function pincode(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        return preg_match('/^[1-9][0-9]{5}$/', $value) ? null : 'Enter a valid 6-digit PIN code.';
    }

    /**
     * Collect non-null errors for a rules map.
     *
     * @param array<string, array<int, mixed>> $rules
     * @return array<string, string>
     */
    public static function make(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $checks) {
            $value = $data[$field] ?? null;
            foreach ($checks as $check) {
                $error = is_array($check)
                    ? match ($check[0]) {
                        'length' => self::length($value, $check[1], $check[2], $check[3] ?? ucfirst($field)),
                        'in' => self::in($value, $check[1]),
                        'same' => (string) $value !== (string) ($data[$check[1]] ?? '') ? ($check[2] ?? 'Values do not match.') : null,
                        default => null,
                    }
                    : self::{$check}($value);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
        }
        return $errors;
    }
}
