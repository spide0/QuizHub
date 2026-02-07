<?php
require_once 'config.php';

$materialId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($materialId == 0) {
    die('Invalid material ID');
}

$conn = getDBConnection();

// Get material details
$stmt = $conn->prepare("SELECT * FROM materials WHERE id = ?");
$stmt->bind_param("i", $materialId);
$stmt->execute();
$material = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$material) {
    die('Material not found');
}

// Check if user is authorized (teacher or enrolled student)
$userId = getUserId();
$userRole = getUserRole();
$authorized = false;

if ($userRole === 'admin' || $userRole === 'teacher') {
    $authorized = true;
} elseif ($userRole === 'student') {
    // Check if student is enrolled in the course
    $stmt = $conn->prepare("
        SELECT * FROM enrollments 
        WHERE student_id = ? AND course_id = ?
    ");
    $stmt->bind_param("ii", $userId, $material['course_id']);
    $stmt->execute();
    $enrolled = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($enrolled) {
        $authorized = true;
    }
}

if (!$authorized) {
    die('You are not authorized to download this material');
}

// Update download count
$stmt = $conn->prepare("UPDATE materials SET download_count = download_count + 1 WHERE id = ?");
$stmt->bind_param("i", $materialId);
$stmt->execute();
$stmt->close();

// Log activity
logActivity($conn, $userId, 'download_material', "Downloaded material: {$material['title']}");

$conn->close();

// Send file for download
$filePath = $material['file_path'];

if (!file_exists($filePath)) {
    die('File not found on server');
}

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($material['file_name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit;
?>
