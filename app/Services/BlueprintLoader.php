<?php

declare(strict_types=1);

namespace Flux\Services;

use Flux\Core\Database;

final class BlueprintLoader
{
    public static function importDirectory(string $dir): int
    {
        $count = 0;
        if (!is_dir($dir)) {
            return 0;
        }
        foreach (glob($dir . '/*/blueprint.json') ?: [] as $file) {
            $data = json_decode(file_get_contents($file), true);
            if (!$data || empty($data['name'])) {
                continue;
            }
            self::upsert($data, dirname($file));
            $count++;
        }
        return $count;
    }

    public static function upsert(array $data, string $basePath): void
    {
        $uuid = $data['uuid'] ?? self::uuid();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT id FROM blueprints WHERE uuid = ?');
        $stmt->execute([$uuid]);
        $existing = $stmt->fetch();

        $fields = [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'author' => $data['author'] ?? 'FluxPanel',
            'docker_image' => $data['docker_image'] ?? 'none',
            'startup_command' => $data['startup'] ?? $data['startup_command'] ?? '',
            'config_files' => json_encode($data['config_files'] ?? []),
            'variables' => json_encode($data['variables'] ?? []),
            'install_script' => $data['install_script'] ?? '',
            'is_builtin' => (int)($data['builtin'] ?? false),
        ];

        if ($existing) {
            $sql = 'UPDATE blueprints SET name=?, description=?, author=?, docker_image=?, startup_command=?, config_files=?, variables=?, install_script=?, is_builtin=? WHERE uuid=?';
            $pdo->prepare($sql)->execute([...array_values($fields), $uuid]);
        } else {
            $sql = 'INSERT INTO blueprints (uuid, name, description, author, docker_image, startup_command, config_files, variables, install_script, is_builtin) VALUES (?,?,?,?,?,?,?,?,?,?)';
            $pdo->prepare($sql)->execute([$uuid, ...array_values($fields)]);
        }

        // Copy blueprint files to storage template
        $target = FLUX_STORAGE . '/blueprints/' . $uuid;
        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }
        self::copyDir($basePath, $target, ['blueprint.json']);
    }

    private static function copyDir(string $src, string $dst, array $exclude = []): void
    {
        foreach (scandir($src) ?: [] as $item) {
            if ($item === '.' || $item === '..' || in_array($item, $exclude, true)) {
                continue;
            }
            $from = $src . '/' . $item;
            $to = $dst . '/' . $item;
            if (is_dir($from)) {
                if (!is_dir($to)) {
                    mkdir($to, 0755, true);
                }
                self::copyDir($from, $to);
            } else {
                copy($from, $to);
            }
        }
    }

    private static function uuid(): string
    {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            random_int(0, 0xffff), random_int(0, 0xffff),
            random_int(0, 0xffff), random_int(0, 0x0fff) | 0x4000,
            random_int(0, 0x3fff) | 0x8000,
            random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
        );
    }
}
