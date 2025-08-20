<?php
// delete_slider.php
header('Content-Type: application/json');
include 'db.php';

function respond($success, $message = "") {
    echo json_encode(["success" => $success, "message" => $message]);
    exit;
}

if (!isset($_POST['slider_id'])) {
    respond(false, "Missing slider_id");
}
$slider_id = (int)$_POST['slider_id'];

// fetch image paths to delete files
$stmt = $conn->prepare("SELECT image_path FROM slider_images WHERE slider_id = ?");
$stmt->bind_param("i", $slider_id);
$stmt->execute();
$res = $stmt->get_result();
$files = [];
while ($r = $res->fetch_assoc()) {
    if (!empty($r['image_path'])) $files[] = $r['image_path'];
}
$stmt->close();

// delete slider (will cascade to images)
$del = $conn->prepare("DELETE FROM sliders WHERE id = ?");
$del->bind_param("i", $slider_id);
if (!$del->execute()) {
    respond(false, "Failed to delete slider: " . $del->error);
}
$del->close();

// attempt to delete files
foreach ($files as $f) {
    $path = __DIR__ . "/" . $f;
    if (file_exists($path)) @unlink($path);
}

respond(true, "Slider deleted");
