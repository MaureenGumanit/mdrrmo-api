<?php
declare(strict_types=1);

/**
 * MDRRMO Emergency Reporting API
 * POST /api/incidents/create.php
 *
 * Supports:
 * - JSON requests
 * - Multipart FormData requests
 * - Optional photo validation
 * - PostgreSQL incident storage
 * - PostGIS GPS geometry
 */

// ==========================================
// 1. CORS CONFIGURATION
// ==========================================

$allowedOrigins = [
    'https://mdrrmo-constituents-rz0u.hatchable.site',
    'https://mdrrmo-constituents-q8h5.hatchable.site'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}

header('Vary: Origin');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');

// ==========================================
// 2. JSON RESPONSE FUNCTION
// ==========================================

function respond(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ==========================================
// 3. HANDLE CORS PREFLIGHT
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if (!in_array($origin, $allowedOrigins, true)) {
        respond(403, [
            'success' => false,
            'message' => 'Origin is not allowed.'
        ]);
    }

    http_response_code(204);
    exit;
}

// ==========================================
// 4. CHECK REQUEST METHOD
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST, OPTIONS');

    respond(405, [
        'success' => false,
        'message' => 'Use POST to submit an emergency report.'
    ]);
}

try {

    // ======================================
    // 5. LOAD DATABASE CONNECTION
    // ======================================

    $dbFile = dirname(__DIR__, 3) . '/src/db_connection.php';

    if (!file_exists($dbFile)) {
        throw new RuntimeException(
            'Database connection file was not found: ' . $dbFile
        );
    }

    require_once $dbFile;

    if (!function_exists('getDatabaseConnection')) {
        throw new RuntimeException(
            'Database connection helper was not loaded.'
        );
    }

    // ======================================
    // 6. READ JSON OR FORMDATA
    // ======================================

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {

        $rawBody = file_get_contents('php://input');

        $body = json_decode($rawBody, true);

        if (!is_array($body)) {
            respond(400, [
                'success' => false,
                'message' => 'Invalid JSON request.'
            ]);
        }

    } else {

        // Reads multipart/form-data sent by JavaScript FormData.
        $body = $_POST;

    }

    // ======================================
    // 7. GET FORM VALUES
    // ======================================

    $emergencyType = trim(
        (string)($body['emergency_type'] ?? '')
    );

    $description = trim(
        (string)($body['description'] ?? '')
    );

    $personsRaw = $body['persons_affected'] ?? null;

    $latitudeRaw = $body['latitude'] ?? null;

    $longitudeRaw = $body['longitude'] ?? null;

    // Accept both field names for compatibility.
    $accuracyRaw = $body['gps_accuracy']
        ?? $body['gps_accuracy_m']
        ?? null;

    // ======================================
    // 8. VALIDATE EMERGENCY TYPE
    // ======================================

    $allowedTypes = [
        'Flood',
        'Fire',
        'Landslide',
        'Road Accident',
        'Medical Emergency',
        'Storm/Typhoon',
        'Earthquake',
        'Other'
    ];

    if (!in_array($emergencyType, $allowedTypes, true)) {
        respond(422, [
            'success' => false,
            'message' => 'Please select a valid emergency type.'
        ]);
    }

    // ======================================
    // 9. VALIDATE DESCRIPTION
    // ======================================

    if ($description === '') {
        respond(422, [
            'success' => false,
            'message' => 'Please describe the emergency.'
        ]);
    }

    if (strlen($description) > 5000) {
        respond(422, [
            'success' => false,
            'message' => 'The description must not exceed 5000 characters.'
        ]);
    }

    // ======================================
    // 10. VALIDATE PERSONS AFFECTED
    // ======================================

    if (
        $personsRaw === null ||
        filter_var((string)$personsRaw, FILTER_VALIDATE_INT) === false ||
        (int)$personsRaw < 0
    ) {
        respond(422, [
            'success' => false,
            'message' => 'Enter a valid number of persons affected.'
        ]);
    }

    $personsAffected = (int)$personsRaw;

    // ======================================
    // 11. VALIDATE GPS COORDINATES
    // ======================================

    if (
        $latitudeRaw === null ||
        $longitudeRaw === null ||
        !is_numeric($latitudeRaw) ||
        !is_numeric($longitudeRaw)
    ) {
        respond(422, [
            'success' => false,
            'message' => 'Valid GPS latitude and longitude are required.'
        ]);
    }

    $latitude = (float)$latitudeRaw;
    $longitude = (float)$longitudeRaw;

    if (
        $latitude < -90 ||
        $latitude > 90 ||
        $longitude < -180 ||
        $longitude > 180
    ) {
        respond(422, [
            'success' => false,
            'message' => 'GPS coordinates are outside the valid range.'
        ]);
    }

    // ======================================
    // 12. VALIDATE GPS ACCURACY
    // ======================================

    $accuracy = null;

    if ($accuracyRaw !== null && $accuracyRaw !== '') {

        if (
            !is_numeric($accuracyRaw) ||
            (float)$accuracyRaw < 0
        ) {
            respond(422, [
                'success' => false,
                'message' => 'GPS accuracy must be a non-negative number.'
            ]);
        }

        $accuracy = (float)$accuracyRaw;
    }

    // ======================================
    // 13. VALIDATE OPTIONAL PHOTO
    // ======================================

    $photo = $_FILES['photo'] ?? null;

    if (
        $photo !== null &&
        $photo['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($photo['error'] !== UPLOAD_ERR_OK) {
            respond(422, [
                'success' => false,
                'message' => 'The photo upload failed. Please try again.'
            ]);
        }

        if ((int)$photo['size'] > 5 * 1024 * 1024) {
            respond(422, [
                'success' => false,
                'message' => 'The photo must not exceed 5 MB.'
            ]);
        }

        if (!is_uploaded_file($photo['tmp_name'])) {
            respond(422, [
                'success' => false,
                'message' => 'Invalid uploaded photo.'
            ]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($photo['tmp_name']);

        $allowedMimes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif'
        ];

        if (!in_array($mime, $allowedMimes, true)) {
            respond(422, [
                'success' => false,
                'message' => 'Upload a JPEG, PNG, WEBP, or GIF image.'
            ]);
        }
    }

    // ======================================
    // 14. CONNECT TO POSTGRESQL
    // ======================================

    $pdo = getDatabaseConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException(
            'Database connection did not return a PDO instance.'
        );
    }

    // ======================================
    // 15. INSERT EMERGENCY INCIDENT
    // ======================================

    // The Render table includes photo_path. The browser upload is validated
    // here, but no permanent file storage is configured yet, so do not save
    // a temporary PHP upload path into the database.
    $sql = "
        INSERT INTO public.emergency_incidents (
            emergency_type,
            latitude,
            longitude,
            gps_accuracy,
            geom,
            description,
            persons_affected,
            status,
            reported_at,
            updated_at
        )
        VALUES (
            :emergency_type,
            :latitude,
            :longitude,
            :gps_accuracy,
            ST_SetSRID(
                ST_MakePoint(
                    :geom_longitude,
                    :geom_latitude
                ),
                4326
            ),
            :description,
            :persons_affected,
            'reported',
            CURRENT_TIMESTAMP,
            CURRENT_TIMESTAMP
        )
        RETURNING incident_id, reported_at
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':emergency_type' => $emergencyType,
        ':latitude' => $latitude,
        ':longitude' => $longitude,
        ':gps_accuracy' => $accuracy,
        ':geom_longitude' => $longitude,
        ':geom_latitude' => $latitude,
        ':description' => $description,
        ':persons_affected' => $personsAffected
    ]);

    $incident = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$incident) {
        throw new RuntimeException(
            'The database did not return the newly created incident.'
        );
    }

    // ======================================
    // 16. NOTIFY MDRRMO COMMAND CENTER
    // ======================================

    // The emergency report is already saved. A notification failure must
    // never turn a successful resident submission into a failed submission.
    $webhookSecret = getenv('MDRRMO_COMMAND_CENTER_WEBHOOK_SECRET');

    if (is_string($webhookSecret) && $webhookSecret !== '') {
        $webhookPayload = json_encode([
            'incident_id' => (string)$incident['incident_id'],
            'emergency_type' => $emergencyType,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'gps_accuracy' => $accuracy,
            'description' => $description,
            'persons_affected' => $personsAffected,
            'status' => 'reported',
            'reported_at' => $incident['reported_at']
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $signature = 'sha256=' . hash_hmac('sha256', $webhookPayload, $webhookSecret);

        $ch = curl_init(
            'https://mdrrmo-command-3l6w.hatchable.site/api/incidents/receive'
        );

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-MDRRMO-Signature: ' . $signature
            ],
            CURLOPT_POSTFIELDS => $webhookPayload
        ]);

        $webhookResponse = curl_exec($ch);
        $webhookError = curl_error($ch);
        $webhookStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($webhookResponse === false || $webhookStatus < 200 || $webhookStatus >= 300) {
            error_log(
                'MDRRMO Command Center notification failed. HTTP ' .
                $webhookStatus . '; ' . $webhookError
            );
        }
    } else {
        error_log(
            'MDRRMO Command Center notification skipped: ' .
            'MDRRMO_COMMAND_CENTER_WEBHOOK_SECRET is not configured.'
        );
    }

    // ======================================
    // 17. SUCCESS RESPONSE
    // ======================================

    respond(201, [
        'success' => true,
        'message' => 'Emergency report submitted successfully.',
        'incident_id' => (int)$incident['incident_id'],
        'reported_at' => $incident['reported_at']
    ]);

} catch (Throwable $e) {

    // Log detailed error privately in Render logs.
    error_log(
        'MDRRMO create incident API error: ' .
        get_class($e) . ': ' . $e->getMessage()
    );

    respond(500, [
        'success' => false,
        'message' => 'Unable to save the emergency report. Check the Render server logs.'
    ]);
}
