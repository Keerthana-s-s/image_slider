<?php
// replace_image.php
header('Content-Type: application/json');
include 'db.php';

function respond($success, $message = "", $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

if (!isset($_POST['image_id']) || !isset($_FILES['image'])) {
    respond(false, "Missing parameters");
}

$image_id = (int)$_POST['image_id'];

$allowed_ext = ['jpg','jpeg','png','gif','webp'];
$max_size = 5 * 1024 * 1024; // 5MB

// fetch current
$stmt = $conn->prepare("SELECT image_path FROM slider_images WHERE id = ?");
$stmt->bind_param("i", $image_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    respond(false, "Image slot not found");
}
$current = $res->fetch_assoc();
$stmt->close();

// handle upload
if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    respond(false, "File upload error");
}
$origName = basename($_FILES['image']['name']);
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
if (!in_array($ext, $allowed_ext)) respond(false, "Invalid file type");
if ($_FILES['image']['size'] > $max_size) respond(false, "File too large");

$upload_dir = __DIR__ . "/uploads/";
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$newName = time() . "_" . bin2hex(random_bytes(6)) . "." . $ext;
$target = $upload_dir . $newName;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
    respond(false, "Failed to move uploaded file");
}

$relative = "uploads/" . $newName;

// update DB
$update = $conn->prepare("UPDATE slider_images SET image_path = ? WHERE id = ?");
$update->bind_param("si", $relative, $image_id);
if (!$update->execute()) {
    // remove uploaded file if DB update fails
    @unlink($target);
    respond(false, "DB update failed: " . $update->error);
}
$update->close();

// remove old file if exists and different
if (!empty($current['image_path'])) {
    $old = __DIR__ . "/" . $current['image_path'];
    if (file_exists($old)) @unlink($old);
}

respond(true, "Image replaced", ["image_path" => $relative]);
