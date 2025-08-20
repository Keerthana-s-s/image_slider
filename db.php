<?php
// db.php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "image_slider";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}
$conn->set_charset("utf8mb4");
?>
