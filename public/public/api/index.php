<?php

header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'message' => 'MDRRMO API endpoints',
    'endpoints' => [
        '/api/incidents'
    ]
]);

?>
