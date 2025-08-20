<?php
// get_sliders.php
header('Content-Type: application/json');
include 'db.php';

$sliders = [];
$res = $conn->query("SELECT * FROM sliders ORDER BY created_at DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $slider = $row;
        $images = [];
        $imgStmt = $conn->prepare("SELECT id, image_path, position FROM slider_images WHERE slider_id = ? ORDER BY position ASC");
        $imgStmt->bind_param("i", $slider['id']);
        $imgStmt->execute();
        $imgRes = $imgStmt->get_result();
        while ($img = $imgRes->fetch_assoc()) {
            $images[] = $img;
        }
        $imgStmt->close();
        $slider['images'] = $images;
        $sliders[] = $slider;
    }
}
echo json_encode($sliders);
