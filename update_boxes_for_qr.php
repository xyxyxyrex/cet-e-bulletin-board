<?php
session_start();
require_once('db_connect.php');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    die("User not logged in");
}

try {
    // Start transaction
    $conn->begin_transaction();

    // Add qr_code_url column
    $sql1 = "ALTER TABLE tbl_boxes 
             ADD COLUMN qr_code_url VARCHAR(255) DEFAULT NULL AFTER video_url";
    
    if (!$conn->query($sql1)) {
        throw new Exception("Error adding qr_code_url column: " . $conn->error);
    }

    // Modify content_type column
    $sql2 = "ALTER TABLE tbl_boxes 
             MODIFY COLUMN content_type ENUM('text', 'image', 'video', 'qr_code') NOT NULL DEFAULT 'text'";
    
    if (!$conn->query($sql2)) {
        throw new Exception("Error modifying content_type column: " . $conn->error);
    }

    // Commit transaction
    $conn->commit();
    echo "Table structure updated successfully for QR code support";

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo "Error: " . $e->getMessage();
} finally {
    $conn->close();
}
?> 