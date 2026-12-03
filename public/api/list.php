
<?php
header("Content-Type: application/json");

$pdo = require_once __DIR__ . "/../../src/db_connection.php";

try {
    $stmt = $pdo->query("SELECT * FROM incidents ORDER BY id DESC");
    $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "data" => $incidents
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Failed to retrieve incidents"
    ]);
}
?>
