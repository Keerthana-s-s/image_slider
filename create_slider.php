<?php
// create_slider.php



ini_set('display_errors', 0); // Don't output errors to browser
ini_set('log_errors', 1);
error_reporting(E_ALL); // Log all errors



header('Content-Type: application/json');
include 'db.php';

function respond($success, $message = "", $extra = []) {
    echo json_encode(array_merge(["success" => $success, "message" => $message], $extra));
    exit;
}

// Basic validation
$slider_name = isset($_POST['slider_name']) ? trim($_POST['slider_name']) : "";
$slide_count = isset($_POST['slide_count']) ? (int)$_POST['slide_count'] : 4;
if ($slide_count <= 0) $slide_count = 4;
if ($slider_name === "") respond(false, "Slider name is required");

// Insert slider
$stmt = $conn->prepare("INSERT INTO sliders (name) VALUES (?)");
$stmt->bind_param("s", $slider_name);
if (!$stmt->execute()) respond(false, "DB error inserting slider: " . $stmt->error);
$slider_id = $stmt->insert_id;
$stmt->close();

$upload_dir = __DIR__ . "/uploads/";
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$allowed_ext = ['jpg','jpeg','png','gif','webp'];
$max_size = 5 * 1024 * 1024; // 5MB

// Insert slots and save files if provided. We'll preserve order by position.
for ($i = 0; $i < $slide_count; $i++) {
    $image_path = null;
    // Check if an uploaded file exists for this index
    if (isset($_FILES['images']) && isset($_FILES['images']['tmp_name'][$i]) && $_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['images']['tmp_name'][$i];
        $origName = basename($_FILES['images']['name'][$i]);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) {
            // skip this file, leave null slot
            $image_path = null;
        } elseif ($_FILES['images']['size'][$i] > $max_size) {
            // skip oversized
            $image_path = null;
        } else {
            // create unique name
            $newName = time() . "_" . bin2hex(random_bytes(6)) . "." . $ext;
            $target = $upload_dir . $newName;
            if (move_uploaded_file($tmp, $target)) {
                // store relative path
                $image_path = "uploads/" . $newName;
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO slider_images (slider_id, image_path, position) VALUES (?,?,?)");
    $stmt->bind_param("isi", $slider_id, $image_path, $i);
    $stmt->execute();
    $stmt->close();
}

respond(true, "Slider created", ["slider_id" => $slider_id]);
