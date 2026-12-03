<?php

require_once __DIR__ . "/../../../src/database.php";

$stmt = $pdo->query(
    "SELECT * FROM incidents ORDER BY created_at DESC"
);

echo json_encode([
    "success" => true,
    "incidents" => $stmt->fetchAll()
]);
