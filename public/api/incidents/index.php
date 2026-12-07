<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

http_response_code(200);

echo json_encode([
    'success' => true,
    'message' => 'Tomas Oppus MDRRMO API is running.',
    'service' => 'MDRRMO Emergency Reporting API',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
