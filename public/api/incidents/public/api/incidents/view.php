<?php

require_once __DIR__ . "/../../../src/database.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid incident ID"]);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT * FROM incidents WHERE id = ?"
);

$stmt->execute([$id]);

$incident = $stmt->fetch();

if (!$incident) {
    http_response_code(404);
    echo json_encode(["error" => "Incident not found"]);
    exit;
}

echo json_encode([
    "success" => true,
    "incident" => $incident
]);
