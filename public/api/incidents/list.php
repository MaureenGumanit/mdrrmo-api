<?php
declare(strict_types=1);

/**
 * Authenticated incident feed for the private Hatchable Command Center.
 * GET /api/incidents/list.php
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function mdrrmoIncidentFeedResponse(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    mdrrmoIncidentFeedResponse(405, ['success'=>false,'message'=>'Use GET.']);
}

$expected = trim((string) getenv('MDRRMO_COMMAND_CENTER_API_KEY'));
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!is_string($expected) || $expected === '' ||
    !preg_match('/^Bearer\\s+(.+)$/i', $auth, $matches) ||
    !hash_equals($expected, trim($matches[1]))) {
    mdrrmoIncidentFeedResponse(401, ['success'=>false,'message'=>'Unauthorized.']);
}

try {
    $databaseFile = dirname(__DIR__, 3) . '/src/db_connection.php';
    if (!is_file($databaseFile) || !is_readable($databaseFile)) {
        throw new RuntimeException('Database connection helper unavailable.');
    }
    require_once $databaseFile;
    if (!function_exists('getDatabaseConnection')) {
        throw new RuntimeException('Database connection helper not loaded.');
    }
    $pdo = getDatabaseConnection();
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Invalid PDO connection.');
    }

    $stmt = $pdo->query(
        "SELECT incident_id, emergency_type, description, persons_affected,
                latitude, longitude, gps_accuracy, status, reported_at
         FROM public.emergency_incidents
         ORDER BY reported_at DESC NULLS LAST, incident_id DESC
         LIMIT 100"
    );
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $row['incident_id'] = (int)$row['incident_id'];
        $row['persons_affected'] = (int)$row['persons_affected'];
        foreach (['latitude','longitude','gps_accuracy'] as $field) {
            if (isset($row[$field]) && is_numeric($row[$field])) $row[$field] = (float)$row[$field];
        }
    }
    unset($row);
    mdrrmoIncidentFeedResponse(200, ['success'=>true,'count'=>count($rows),'data'=>$rows]);
} catch (Throwable $e) {
    error_log('MDRRMO incident feed error: ' . get_class($e) . ': ' . $e->getMessage());
    mdrrmoIncidentFeedResponse(500, ['success'=>false,'message'=>'Unable to retrieve incident feed.']);
}
