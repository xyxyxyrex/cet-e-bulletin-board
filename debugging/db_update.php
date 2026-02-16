<?php
// Database Update Script
// Visit this file in your browser to update your database structure

require_once('db_connect.php');

// Function to output HTML for better browser display
function outputHTML($message, $isError = false) {
    static $initialized = false;
    
    if (!$initialized) {
        echo '<!DOCTYPE html>
<html>
<head>
    <title>Database Structure Update</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .error { color: red; background: #ffeeee; padding: 10px; border-radius: 5px; }
        .success { color: green; background: #eeffee; padding: 10px; border-radius: 5px; }
        .info { background: #f5f5f5; padding: 10px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f9f9f9; padding: 10px; overflow: auto; }
    </style>
</head>
<body>
    <h1>Database Structure Update</h1>
    <div class="info">
        This script will check and update your database structure for the bulletin board application.
    </div>
    <h2>Update Log:</h2>
';
        $initialized = true;
    }
    
    $class = $isError ? 'error' : 'success';
    echo "<div class='$class'>$message</div>";
}

// Start the update process
try {
    // Connect to database
    $conn = new mysqli($db_host, $db_user, $db_password, $db_name);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    outputHTML("Connected to database successfully");
    
    // Check if tbl_boxes exists
    $result = $conn->query("SHOW TABLES LIKE 'tbl_boxes'");
    
    if ($result->num_rows == 0) {
        outputHTML("tbl_boxes table does not exist! Creating it now...", true);
        
        // Create the table
        $createTable = "CREATE TABLE tbl_boxes (
            box_id INT AUTO_INCREMENT PRIMARY KEY,
            layout_id INT NOT NULL,
            box_name VARCHAR(100) NOT NULL,
            content TEXT,
            content_type ENUM('text', 'image', 'video', 'iframe', 'rich_text') NOT NULL DEFAULT 'text',
            pos_x INT NOT NULL DEFAULT 0,
            pos_y INT NOT NULL DEFAULT 0,
            width INT NOT NULL DEFAULT 200,
            height INT NOT NULL DEFAULT 200,
            pos_z INT NOT NULL DEFAULT 0,
            background_color VARCHAR(20) DEFAULT '#FFFFFF',
            border_style VARCHAR(100) DEFAULT '2px solid #e0e0e0',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB";
        
        if ($conn->query($createTable)) {
            outputHTML("Successfully created tbl_boxes table");
        } else {
            throw new Exception("Error creating tbl_boxes table: " . $conn->error);
        }
    } else {
        outputHTML("tbl_boxes table exists");
        
        // Check for content_type column
        $result = $conn->query("SHOW COLUMNS FROM tbl_boxes LIKE 'content_type'");
        
        if ($result->num_rows == 0) {
            outputHTML("content_type column does not exist in tbl_boxes. Adding it now...");
            
            // Try to add the column
            $alter = $conn->query("ALTER TABLE tbl_boxes 
                ADD COLUMN content_type ENUM('text', 'image', 'video', 'iframe', 'rich_text') NOT NULL DEFAULT 'text'");
            
            if ($alter) {
                outputHTML("Successfully added content_type column");
            } else {
                throw new Exception("Error adding content_type column: " . $conn->error);
            }
        } else {
            $column = $result->fetch_assoc();
            outputHTML("content_type column exists: " . json_encode($column));
            
            // Check if rich_text is in the enum values
            if (strpos($column['Type'], 'rich_text') === false) {
                outputHTML("rich_text is not in the enum values. Updating column definition...");
                
                $alter = $conn->query("ALTER TABLE tbl_boxes 
                    MODIFY COLUMN content_type ENUM('text', 'image', 'video', 'iframe', 'rich_text') NOT NULL DEFAULT 'text'");
                
                if ($alter) {
                    outputHTML("Successfully updated content_type column to include rich_text");
                } else {
                    throw new Exception("Error updating content_type column: " . $conn->error);
                }
            } else {
                outputHTML("rich_text is already in the enum values");
            }
        }
        
        // Show all columns in tbl_boxes
        $result = $conn->query("SHOW COLUMNS FROM tbl_boxes");
        outputHTML("Columns in tbl_boxes:");
        echo "<pre>";
        while ($row = $result->fetch_assoc()) {
            echo $row['Field'] . " - " . $row['Type'] . "\n";
        }
        echo "</pre>";
    }
    
    // Check if we need to update the save_layout.php file
    outputHTML("Database structure is up to date!");
    outputHTML("Please try saving your layout again now.");
    
    $conn->close();
    
} catch (Exception $e) {
    outputHTML("ERROR: " . $e->getMessage(), true);
}

echo '</body></html>';
?> 