<?php
// Script to update database schema for rich_text support
require_once('db_connect.php');

// Start transaction
$conn->begin_transaction();

try {
    // Check the current content_type enum values
    $result = $conn->query("SHOW COLUMNS FROM tbl_boxes LIKE 'content_type'");
    $contentTypeColumn = $result->fetch_assoc();
    
    // Check if we need to update the enum
    if ($contentTypeColumn) {
        $typeInfo = $contentTypeColumn['Type'];
        
        // Check if rich_text is already in the enum
        if (strpos($typeInfo, 'rich_text') === false) {
            // Get current enum values
            preg_match("/^enum\((.*)\)$/", $typeInfo, $matches);
            $enumValues = $matches[1];
            
            // Add rich_text to enum
            $newEnumValues = $enumValues . ",'rich_text'";
            
            // Alter the table
            $sql = "ALTER TABLE tbl_boxes MODIFY COLUMN content_type ENUM($newEnumValues)";
            if ($conn->query($sql) !== TRUE) {
                throw new Exception("Error updating content_type enum: " . $conn->error);
            }
            
            echo "Successfully added 'rich_text' to content_type enum.<br>";
        } else {
            echo "'rich_text' is already in the content_type enum.<br>";
        }
    } else {
        // If the column doesn't exist yet, create it with rich_text support
        $sql = "ALTER TABLE tbl_boxes ADD COLUMN content_type ENUM('text', 'image', 'video', 'iframe', 'rich_text') DEFAULT 'text'";
        if ($conn->query($sql) !== TRUE) {
            throw new Exception("Error creating content_type column: " . $conn->error);
        }
        
        echo "Successfully created content_type column with 'rich_text' support.<br>";
    }
    
    // Commit if everything is successful
    $conn->commit();
    echo "Database update completed successfully.<br>";
    echo "<a href='edit_screen.php'>Return to Editor</a>";
    
} catch (Exception $e) {
    // Rollback in case of error
    $conn->rollback();
    echo "Database update failed: " . $e->getMessage() . "<br>";
    echo "<a href='edit_screen.php'>Return to Editor</a>";
}

// Close connection
$conn->close();
?> 