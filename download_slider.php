<?php
// download_slider.php
include 'db.php';

if (!isset($_GET['slider_id'])) {
    http_response_code(400);
    echo "Missing slider_id";
    exit;
}

$slider_id = (int)$_GET['slider_id'];

// fetch images
$stmt = $conn->prepare("SELECT image_path, position FROM slider_images WHERE slider_id = ? ORDER BY position ASC");
$stmt->bind_param("i", $slider_id);
$stmt->execute();
$res = $stmt->get_result();

$images = [];
while ($r = $res->fetch_assoc()) {
    if (!empty($r['image_path']) && file_exists(__DIR__ . "/" . $r['image_path'])) {
        $images[] = [ 'path' => __DIR__ . "/" . $r['image_path'], 'name' => basename($r['image_path']) ];
    }
}
$stmt->close();

// get slider name for filename
$stmt2 = $conn->prepare("SELECT name FROM sliders WHERE id = ?");
$stmt2->bind_param("i", $slider_id);
$stmt2->execute();
$res2 = $stmt2->get_result();
$slider_name = "slider_" . $slider_id;
if ($row2 = $res2->fetch_assoc()) {
    $slider_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $row2['name']);
}
$stmt2->close();

if (count($images) === 0) {
    http_response_code(404);
    echo "No images to download";
    exit;
}

// create zips dir
$zipsDir = __DIR__ . "/zips/";
if (!is_dir($zipsDir)) mkdir($zipsDir, 0777, true);

$zipFile = $zipsDir . $slider_name . "_" . time() . ".zip";
$zip = new ZipArchive();
if ($zip->open($zipFile, ZipArchive::CREATE) !== TRUE) {
    http_response_code(500);
    echo "Failed to create zip";
    exit;
}

foreach ($images as $img) {
    $zip->addFile($img['path'], $img['name']);
}
$zip->close();

// serve file
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . basename($zipFile) . '"');
header('Content-Length: ' . filesize($zipFile));
readfile($zipFile);

// delete zip after sending
@unlink($zipFile);
exit;
