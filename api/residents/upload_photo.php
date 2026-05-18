<?php
header('Content-Type: application/json');
require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Invalid request method');
    exit;
}

$resident_id = $_POST['resident_id'] ?? '';
$photo = $_FILES['photo'] ?? null;

if (!$resident_id || !$photo) {
    sendResponse(false, [], 'Resident ID and photo are required');
    exit;
}

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    // Create uploads directory if not exists
    $uploadDir = '../../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $ext = pathinfo($photo['name'], PATHINFO_EXTENSION);
    $filename = 'res_' . $resident_id . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . $filename;

    if (move_uploaded_file($photo['tmp_name'], $targetPath)) {
        // Update database
        $stmt = $conn->prepare("UPDATE residents SET profile_photo = ? WHERE resident_id = ?");
        $stmt->execute([$filename, $resident_id]);

        sendResponse(true, ['filename' => $filename], 'Photo uploaded successfully');
    } else {
        sendResponse(false, [], 'Failed to move uploaded file');
    }

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
