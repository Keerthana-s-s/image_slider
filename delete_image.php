<?php
// delete_image.php
header('Content-Type: application/json');
include 'db.php';

function respond($success, $message = "") {
    echo json_encode(["success" => $success, "message" => $message]);
    exit;
}

if (!isset($_POST['image_id'])) {
    respond(false, "Missing image_id");
}
$image_id = (int)$_POST['image_id'];

$stmt = $conn->prepare("SELECT image_path FROM slider_images WHERE id = ?");
$stmt->bind_param("i", $image_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    respond(false, "Image not found");
}
$row = $res->fetch_assoc();
$stmt->close();

// remove file
if (!empty($row['image_path'])) {
    $file = __DIR__ . "/" . $row['image_path'];
    if (file_exists($file)) @unlink($file);
}

// clear image_path (preserve slot)
$upd = $conn->prepare("UPDATE slider_images SET image_path = NULL WHERE id = ?");
$upd->bind_param("i", $image_id);
$upd->execute();
$upd->close();

respond(true, "Image removed");
