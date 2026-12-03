<?php

require_once __DIR__ . "/../../../src/database.php";

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (
    empty($data["reporter_name"]) ||
    empty($data["incident_type"]) ||
    empty($data["description"])
) {
    http_response_code(400);
    echo json_encode(["error" => "Missing required fields"]);
    exit;
}

$stmt = $pdo->prepare(
    "INSERT INTO incidents
    (reporter_name, incident_type, description)
    VALUES (?, ?, ?)
    RETURNING id"
);

$stmt->execute([
    $data["reporter_name"],
    $data["incident_type"],
    $data["description"]
]);

http_response_code(201);

echo json_encode([
    "success" => true,
    "incident_id" => $stmt->fetchColumn()
]);
