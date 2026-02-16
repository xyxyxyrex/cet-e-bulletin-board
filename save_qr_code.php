<?php
// Start output buffering to prevent any unwanted output
ob_start();

session_start();
require_once('db_connect.php');

// Set proper JSON content type
header('Content-Type: application/json');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Check if required parameters are present
if(!isset($_POST['box_id']) || !isset($_POST['url'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

$box_id = intval($_POST['box_id']);
$url = $_POST['url'];

// Validate URL
if(!filter_var($url, FILTER_VALIDATE_URL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid URL format']);
    exit;
}

try {
    // Update the box with QR code URL
    $sql = "UPDATE tbl_boxes SET qr_code_url = ?, content_type = 'qr_code' WHERE box_id = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Failed to prepare statement: " . $conn->error);
    }
    
    $stmt->bind_param("si", $url, $box_id);

    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'QR code saved successfully']);
    } else {
        throw new Exception("Failed to execute statement: " . $stmt->error);
    }

    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error saving QR code: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
    // End output buffering and send response
    ob_end_flush();
}
?> 