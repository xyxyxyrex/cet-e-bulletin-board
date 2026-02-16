<?php
require_once('db_connect.php');

$sql = "ALTER TABLE tbl_boxes ADD COLUMN qr_code_url VARCHAR(255) DEFAULT NULL AFTER video_url;";

if ($conn->query($sql) === TRUE) {
    echo "Column added successfully";
} else {
    echo "Error adding column: " . $conn->error;
}

$conn->close();
?> 