<?php
// Start session for security
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please log in.'
    ]);
    exit;
}

// Make sure the uploads directory exists
$uploadDir = 'uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Set response header
header('Content-Type: application/json');

// Check if file was uploaded
if(!isset($_FILES['file']) || empty($_FILES['file'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No file was uploaded.'
    ]);
    exit;
}

// Check file type
$type = isset($_POST['type']) ? $_POST['type'] : '';
if(!in_array($type, ['image', 'video'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid file type specified.'
    ]);
    exit;
}

// Get the uploaded file
$file = $_FILES['file'];

// Check for upload errors
if($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server limit.',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the form limit.',
        UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded.',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder.',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.'
    ];
    
    $errorMessage = isset($errors[$file['error']]) ? $errors[$file['error']] : 'Unknown upload error.';
    
    echo json_encode([
        'success' => false,
        'message' => $errorMessage
    ]);
    exit;
}

// Validate file type
$allowedTypes = [
    'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    'video' => ['video/mp4', 'video/webm', 'video/ogg']
];

if(!in_array($file['type'], $allowedTypes[$type])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid file type. Only ' . implode(', ', $allowedTypes[$type]) . ' are allowed for ' . $type . '.'
    ]);
    exit;
}

// Generate unique filename
$fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('media_') . '.' . $fileExtension;
$filePath = $uploadDir . $filename;

// Move the file to the uploads directory
if(!move_uploaded_file($file['tmp_name'], $filePath)) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save the uploaded file. Check directory permissions.'
    ]);
    exit;
}

// Create the HTML code for embedding the file
$html = '';
$mediaUrl = $filePath;

if($type === 'image') {
    $html = '<img src="' . $mediaUrl . '" alt="Uploaded image" style="max-width:100%;max-height:100%;">';
} else {
    $html = '<video autoplay loop muted style="max-width:100%;max-height:100%;">
                <source src="' . $mediaUrl . '" type="' . $file['type'] . '">
                Your browser does not support the video tag.
            </video>';
}

// Return success response
echo json_encode([
    'success' => true,
    'message' => ucfirst($type) . ' uploaded successfully.',
    'file' => $mediaUrl,
    'type' => $type,
    'html' => $html
]);
exit;
?> 