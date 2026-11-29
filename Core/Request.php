<?php
declare(strict_types=1);

final class Request
{
    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        if (!$raw) return $_POST;
        $data = json_decode($raw, true);
        return is_array($data) ? $data : $_POST;
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function input(string $key, mixed $default = null): mixed
    {
        $data = self::body();
        return $data[$key] ?? $_GET[$key] ?? $default;
    }

    public static function requireFields(array $data, array $fields): void
    {
        $missing = [];
        foreach ($fields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') $missing[] = $field;
        }
        if ($missing) Response::error('Champs obligatoires manquants.', 422, $missing);
    }
}
