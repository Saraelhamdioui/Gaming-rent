<?php
declare(strict_types=1);

final class Validator
{
    public static function email(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function date(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    public static function enum(string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    public static function positiveNumber(mixed $value): bool
    {
        return is_numeric($value) && (float)$value > 0;
    }
}
