<?php

declare(strict_types=1);

namespace Flux\Services;

use Flux\Core\Database;

final class NodeClient
{
    public static function request(int $nodeId, string $endpoint, string $method = 'GET', ?array $body = null): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM nodes WHERE id = ?');
        $stmt->execute([$nodeId]);
        $node = $stmt->fetch();
        if (!$node) {
            return ['success' => false, 'error' => 'Node not found'];
        }

        $url = sprintf(
            'http://%s:%d/api/%s',
            $node['ip_address'],
            $node['daemon_port'],
            ltrim($endpoint, '/')
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $node['daemon_token'],
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body ?? []));
        }

        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return ['success' => false, 'error' => 'Node unreachable'];
        }

        $data = json_decode($response, true) ?? [];
        $data['http_code'] = $code;
        return $data;
    }
}
