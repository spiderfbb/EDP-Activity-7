<?php
header('Content-Type: application/json');
require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

// Get the raw POST data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['reportData']) || !isset($data['reportTitle'])) {
    sendResponse(false, [], 'Invalid report data');
    exit;
}

$reportData = $data['reportData'];
$reportTitle = $data['reportTitle'];

// Log the export
try {
    $db = DatabaseConnection::getInstance();
    $stmt = $db->conn->prepare("INSERT INTO report_logs (report_type, export_format, generated_by) VALUES (?, 'EXCEL', ?)");
    $stmt->execute([$reportTitle, $_SESSION['user_id']]);
} catch (Exception $e) {
    // Continue even if logging fails
}

// Create unique temporary files in local temp dir
$tempDir = realpath('../../temp');
$tmpJson = $tempDir . DIRECTORY_SEPARATOR . uniqid('rpt_') . '.json';
file_put_contents($tmpJson, json_encode($reportData));

$outputExcel = $tempDir . DIRECTORY_SEPARATOR . uniqid('rpt_') . '.xlsx';

// Python configuration
$pythonScript = realpath('../../utils/export_excel.py');
$pythonPath = 'C:\\Program Files\\Python314\\python.exe';

// Execute Python script
$cmd = '"' . $pythonPath . '" ' . escapeshellarg($pythonScript) . " " . escapeshellarg($tmpJson) . " " . escapeshellarg($outputExcel) . " 2>&1";
$output = shell_exec($cmd);

$result = json_decode($output, true);

if ($result && $result['success']) {
    $friendlyName = str_replace(' ', '_', $reportTitle) . '_' . date('Y-m-d') . '.xlsx';
    $downloadDir = '../../uploads/downloads/';
    if (!is_dir($downloadDir)) mkdir($downloadDir, 0777, true);
    
    $downloadPath = $downloadDir . $friendlyName;
    if (file_exists($outputExcel)) {
        if (copy($outputExcel, $downloadPath)) {
            unlink($outputExcel);
            if (file_exists($tmpJson)) unlink($tmpJson);
            sendResponse(true, ['url' => 'uploads/downloads/' . $friendlyName], 'Excel generated via Python');
        } else {
            if (file_exists($tmpJson)) unlink($tmpJson);
            sendResponse(false, [], 'Failed to move file to download directory');
        }
    } else {
        if (file_exists($tmpJson)) unlink($tmpJson);
        sendResponse(false, [], 'Excel file was not created by Python. Output: ' . $output);
    }
} else {
    if (file_exists($tmpJson)) unlink($tmpJson);
    sendResponse(false, [], 'Python Export Error: ' . ($result['message'] ?? $output));
}
?>
