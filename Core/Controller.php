<?php
declare(strict_types=1);

// Base commune : chaque contrôleur reçoit la même connexion PDO.
abstract class Controller
{
    public function __construct(protected PDO $db) {}

    abstract public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void;
}
