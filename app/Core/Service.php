<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

abstract class Service
{
    protected function getPDO(): PDO
    {
        $dsn = 'mysql:host=localhost;dbname=borrowbox;charset=utf8mb4';
        $username = 'root';
        $password = '';

        $pdo = new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        return $pdo;
    }
}