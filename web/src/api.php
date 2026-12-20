<?php
// Shared JSON API helpers. Keep responses consistent across /api/* endpoints.

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonSuccess($data = null, int $status = 200): void
{
    $payload = ['ok' => true];
    if (is_array($data)) {
        // For list/object payloads keep backward-compatible top-level shape.
        $payload = $data + $payload;
    } elseif ($data !== null) {
        $payload['data'] = $data;
    }
    jsonResponse($payload, $status);
}

function jsonError(string $message, int $status = 400, string $error = 'error', array $extra = []): void
{
    jsonResponse(['ok' => false, 'error' => $error, 'message' => $message] + $extra, $status);
}

function apiRequireMethod(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($method)) {
        jsonError('Требуется метод ' . strtoupper($method) . '.', 405, 'method_not_allowed');
    }
}

/**
 * Unified dictionary reader for simple reference tables.
 * @return array<int, array<string, mixed>>
 */
function getDictionaryRows(PDO $pdo, string $name): array
{
    $queries = [
        'groups' => 'SELECT id, name, course FROM groups_tbl ORDER BY course, name, id',
        'subjects' => 'SELECT id, name FROM subjects ORDER BY name, id',
        'teachers' => 'SELECT id, full_name AS name, short_name FROM teachers ORDER BY full_name, id',
        'rooms' => 'SELECT id, name FROM rooms ORDER BY name, id',
        'bells' => "SELECT lesson_num, TIME_FORMAT(time_start, '%H:%i') AS time_start, TIME_FORMAT(time_end, '%H:%i') AS time_end FROM bells ORDER BY lesson_num",
    ];

    if (!isset($queries[$name])) {
        throw new InvalidArgumentException('Unknown dictionary: ' . $name);
    }

    return $pdo->query($queries[$name])->fetchAll();
}
