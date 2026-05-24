<?php

declare(strict_types=1);

namespace Flux\Services;

use Flux\Core\Database;

final class ServerManager
{
    public static function find(int $id, ?int $userId = null): ?array
    {
        $sql = 'SELECT s.*, n.name AS node_name, n.fqdn, n.ip_address AS node_ip, n.daemon_port, n.daemon_token,
                b.name AS blueprint_name, b.uuid AS blueprint_uuid
                FROM servers s
                JOIN nodes n ON n.id = s.node_id
                JOIN blueprints b ON b.id = s.blueprint_id
                WHERE s.id = ?';
        $params = [$id];
        if ($userId !== null) {
            $sql .= ' AND s.user_id = ?';
            $params[] = $userId;
        }
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        $server = $stmt->fetch();
        if ($server) {
            $server['variables'] = json_decode($server['variables'] ?? '{}', true) ?: [];
        }
        return $server ?: null;
    }

    public static function uptime(array $server): string
    {
        if (empty($server['started_at']) || $server['status'] !== 'running') {
            return '0h 0m 0s';
        }
        $start = strtotime($server['started_at']);
        $diff = max(0, time() - $start);
        $h = intdiv($diff, 3600);
        $m = intdiv($diff % 3600, 60);
        $s = $diff % 60;
        return sprintf('%dh %dm %ds', $h, $m, $s);
    }

    public static function power(int $serverId, string $action, int $userId): array
    {
        $server = self::find($serverId, $userId);
        if (!$server) {
            return ['success' => false, 'error' => 'Szerver nem található'];
        }
        if ((int)$server['suspended']) {
            return ['success' => false, 'error' => 'A szerver fel van függesztve: ' . ($server['suspend_reason'] ?? '')];
        }

        $result = NodeClient::request((int)$server['node_id'], 'servers/' . $server['uuid'] . '/power', 'POST', [
            'action' => $action,
        ]);

        if (!empty($result['success'])) {
            $status = match ($action) {
                'start' => 'running',
                'stop' => 'offline',
                'restart' => 'running',
                default => $server['status'],
            };
            $pdo = Database::pdo();
            if ($action === 'start' || $action === 'restart') {
                $pdo->prepare('UPDATE servers SET status = ?, started_at = datetime("now") WHERE id = ?')
                    ->execute([$status, $serverId]);
            } else {
                $pdo->prepare('UPDATE servers SET status = ?, started_at = NULL WHERE id = ?')
                    ->execute([$status, $serverId]);
            }
            self::logActivity($userId, $serverId, 'power_' . $action);
        }

        return $result;
    }

    public static function logActivity(?int $userId, ?int $serverId, string $action, ?string $details = null): void
    {
        Database::pdo()->prepare('INSERT INTO activity_log (user_id, server_id, action, details) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $serverId, $action, $details]);
    }

    public static function appendLog(int $serverId, string $line): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO server_logs (server_id, line) VALUES (?, ?)')->execute([$serverId, $line]);
        $pdo->prepare('DELETE FROM server_logs WHERE server_id = ? AND id NOT IN (SELECT id FROM server_logs WHERE server_id = ? ORDER BY id DESC LIMIT 500)')
            ->execute([$serverId, $serverId]);
    }
}
