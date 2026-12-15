<?php
declare(strict_types=1);

final class Validator
{
    // Vérifier le format de l'adresse e-mail.
    public static function email(string $email): bool
    {
        return strlen($email) <= 150
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    // Vérifier la longueur d'un champ textuel.
    public static function text(mixed $value, int $min, int $max): bool
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return false;
        }

        $length = mb_strlen(trim($value), 'UTF-8');

        return $length >= $min && $length <= $max;
    }

    // Vérifier le mot de passe : minimum 8 caractères.
    public static function password(mixed $value): bool
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return false;
        }

        return mb_strlen($value, 'UTF-8') >= 8
            && strlen($value) <= 72
            && !str_contains($value, "\0");
    }

    // Vérifier le format du numéro de téléphone.
    public static function phone(string $phone): bool
    {
        return preg_match('/^\+?[0-9]{8,15}$/', $phone) === 1;
    }

    // Vérifier la validité d'une date.
    public static function date(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);

        return $d && $d->format('Y-m-d') === $date;
    }

    public static function time(string $time): bool
    {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $time) === 1;
    }

    // Vérifier qu'une valeur appartient aux choix autorisés.
    public static function enum(string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    // Vérifier qu'un nombre est strictement positif.
    public static function positiveNumber(mixed $value): bool
    {
        return is_numeric($value) && (float) $value > 0;
    }
}