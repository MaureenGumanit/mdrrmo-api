
<?php
header("Content-Type: application/json");

$pdo = require_once __DIR__ . "/../../src/db_connection.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "POST method required"
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["title"]) || !isset($data["description"])) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Title and description are required"
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO incidents (title, description)
         VALUES (:title, :description)
         RETURNING id"
    );

    $stmt->execute([
        ":title" => $data["title"],
        ":description" => $data["description"]
    ]);

    $id = $stmt->fetchColumn();

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Incident created",
        "id" => $id
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to create incident"
    ]);
}
?>
