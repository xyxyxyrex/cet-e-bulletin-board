<?php
// Simple test script to check database connectivity and PHP execution

// Enable error display for testing
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Start output buffering
ob_start();

echo "PHP Test Script<br>";
echo "PHP Version: " . phpversion() . "<br>";

// Try database connection
try {
    echo "Testing database connection...<br>";
    require_once('db_connect.php');
    
    echo "Database connection successful!<br>";
    
    // Check if tbl_boxes exists
    $result = $conn->query("SHOW TABLES LIKE 'tbl_boxes'");
    if ($result->num_rows > 0) {
        echo "tbl_boxes table exists<br>";
        
        // Check column structure
        $columns = $conn->query("SHOW COLUMNS FROM tbl_boxes");
        echo "Columns in tbl_boxes:<br>";
        echo "<pre>";
        $columnList = [];
        while ($column = $columns->fetch_assoc()) {
            echo "- " . $column['Field'] . " (" . $column['Type'] . ")<br>";
            $columnList[] = $column['Field'];
        }
        echo "</pre>";
        
        // Check for content_type column
        if (in_array('content_type', $columnList)) {
            echo "content_type column exists<br>";
            
            // Check if it has rich_text enum value
            $typeResult = $conn->query("SHOW COLUMNS FROM tbl_boxes LIKE 'content_type'");
            $typeInfo = $typeResult->fetch_assoc();
            echo "content_type definition: " . $typeInfo['Type'] . "<br>";
            
            if (strpos($typeInfo['Type'], 'rich_text') !== false) {
                echo "rich_text enum value exists<br>";
            } else {
                echo "<strong>rich_text enum value is missing!</strong><br>";
                
                // Try to add it
                echo "Attempting to add rich_text enum value...<br>";
                $alter = $conn->query("ALTER TABLE tbl_boxes MODIFY COLUMN content_type ENUM('text', 'image', 'video', 'iframe', 'rich_text') NOT NULL DEFAULT 'text'");
                
                if ($alter) {
                    echo "Successfully added rich_text enum value<br>";
                } else {
                    echo "Failed to add rich_text enum value: " . $conn->error . "<br>";
                }
            }
        } else {
            echo "<strong>content_type column is missing!</strong><br>";
            
            // Try to add it
            echo "Attempting to add content_type column...<br>";
            $alter = $conn->query("ALTER TABLE tbl_boxes ADD COLUMN content_type ENUM('text', 'image', 'video', 'iframe', 'rich_text') NOT NULL DEFAULT 'text'");
            
            if ($alter) {
                echo "Successfully added content_type column<br>";
            } else {
                echo "Failed to add content_type column: " . $conn->error . "<br>";
            }
        }
    } else {
        echo "<strong>tbl_boxes table does not exist!</strong><br>";
    }
    
    // Test content insertion with prepared statement
    echo "<br>Testing prepared statement...<br>";
    $stmt = $conn->prepare("INSERT INTO tbl_layouts (user_id, layout_name, template_id) VALUES (?, ?, ?)");
    if ($stmt) {
        echo "Prepared statement created successfully<br>";
        
        $user_id = 1;
        $layout_name = "Test Layout " . date("Y-m-d H:i:s");
        $template_id = 1;
        
        $stmt->bind_param("isi", $user_id, $layout_name, $template_id);
        
        if ($stmt->execute()) {
            $layout_id = $conn->insert_id;
            echo "Successfully inserted test layout with ID: $layout_id<br>";
            
            // Clean up the test
            $conn->query("DELETE FROM tbl_layouts WHERE layout_id = $layout_id");
            echo "Test layout deleted<br>";
        } else {
            echo "Failed to insert test layout: " . $stmt->error . "<br>";
        }
    } else {
        echo "Failed to create prepared statement: " . $conn->error . "<br>";
    }
    
    $conn->close();
    echo "Database connection closed<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

echo "<br><br>Test complete!";
// End output buffering and display
$output = ob_get_clean();
echo $output;
?> 