<?php

declare(strict_types=1);

namespace Flux\Services;

use Flux\Core\Database;

final class Settings
{
    private static array $cache = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        $stmt = Database::pdo()->prepare('SELECT value FROM settings WHERE key_name = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $val = $row ? $row['value'] : $default;
        self::$cache[$key] = $val;
        return $val;
    }

    public static function set(string $key, string $value): void
    {
        $pdo = Database::pdo();
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $stmt = $pdo->prepare('INSERT INTO settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
        } else {
            $stmt = $pdo->prepare('INSERT OR REPLACE INTO settings (key_name, value) VALUES (?, ?)');
        }
        $stmt->execute([$key, $value]);
        self::$cache[$key] = $value;
    }
}
