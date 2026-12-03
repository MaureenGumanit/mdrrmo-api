
<?php
header("Content-Type: application/json");

$pdo = require_once __DIR__ . "/../../src/db_connection.php";

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Valid incident ID is required"
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT * FROM incidents WHERE id = :id"
    );

    $stmt->execute([
        ":id" => (int) $_GET["id"]
    ]);

    $incident = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$incident) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Incident not found"
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "data" => $incident
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve incident"
    ]);
}
?>
