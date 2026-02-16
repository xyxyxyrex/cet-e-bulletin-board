<?php
// DEBUGGING MODE - Comment this out in production
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('memory_limit', '256M'); // Increase memory limit

// Ensure no output before headers
ob_start();

session_start();
require_once('db_connect.php');

// Function to log errors to a file instead of outputting them
function logError($message) {
    $log_file = 'layout_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    ob_end_clean(); // Clear any previous output
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get JSON data from POST request
$input = file_get_contents('php://input');
logError("Raw input received: " . substr($input, 0, 300) . "..."); // Log the first 300 chars

try {
    $data = json_decode($input, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("JSON decode error: " . json_last_error_msg());
    }
    
    // Check if required data exists
    if (!isset($data['boxes']) || !is_array($data['boxes'])) {
        throw new Exception("Missing or invalid boxes data");
    }
    
    // Log the layout name for debugging
    logError("Layout name: " . ($data['layout_name'] ?? 'Not provided'));
    
    // Begin transaction
    $conn->autocommit(FALSE);
    
    // Check if layout exists
    $layout_id = isset($data['layout_id']) ? intval($data['layout_id']) : null;
    $layout_name = $data['layout_name'] ?? 'Default Layout';
    $template_id = $data['template_id'] ?? null;
    
    if ($layout_id) {
        // Update existing layout
        $stmt = $conn->prepare("
            UPDATE tbl_layouts 
            SET layout_name = ?, template_id = ?, is_active = 1, last_modified = NOW() 
            WHERE layout_id = ?
        ");
        
        if (!$stmt) {
            throw new Exception("Failed to prepare statement: " . $conn->error);
        }
        
        $stmt->bind_param("sii", $layout_name, $template_id, $layout_id);
        if (!$stmt->execute()) {
            throw new Exception("Failed to update layout: " . $stmt->error);
        }
    } else {
        // Create new layout
        $user_id = $_SESSION['user_id'] ?? 1; // Default to user 1 if not set
        $stmt = $conn->prepare("
            INSERT INTO tbl_layouts (user_id, layout_name, template_id, is_active, last_modified) 
            VALUES (?, ?, ?, 1, NOW())
        ");
        
        if (!$stmt) {
            throw new Exception("Failed to prepare statement: " . $conn->error);
        }
        
        $stmt->bind_param("isi", $user_id, $layout_name, $template_id);
        if (!$stmt->execute()) {
            throw new Exception("Failed to create layout: " . $stmt->error);
        }
        $layout_id = $conn->insert_id;
    }
    
    // Set all other layouts to inactive
    $stmt = $conn->prepare("
        UPDATE tbl_layouts 
        SET is_active = 0 
        WHERE layout_id != ?
    ");
    
    if (!$stmt) {
        throw new Exception("Failed to prepare inactive statement: " . $conn->error);
    }
    
    $stmt->bind_param("i", $layout_id);
    if (!$stmt->execute()) {
        throw new Exception("Failed to set other layouts inactive: " . $stmt->error);
    }
    
    // Delete existing boxes for this layout
    $stmt = $conn->prepare("DELETE FROM tbl_boxes WHERE layout_id = ?");
    
    if (!$stmt) {
        throw new Exception("Failed to prepare delete statement: " . $conn->error);
    }
    
    $stmt->bind_param("i", $layout_id);
    if (!$stmt->execute()) {
        throw new Exception("Failed to delete existing boxes: " . $stmt->error);
    }
    
    // Save boxes
    $errors = [];
    
    // Check if the box table has all needed columns
    $checkColumns = $conn->query("SHOW COLUMNS FROM tbl_boxes LIKE 'content_type'");
    $hasContentType = $checkColumns->num_rows > 0;
    logError("Content type column exists: " . ($hasContentType ? 'Yes' : 'No'));

    // Check for background_color column
    $checkBgColorColumn = $conn->query("SHOW COLUMNS FROM tbl_boxes LIKE 'background_color'");
    $hasBgColorColumn = $checkBgColorColumn->num_rows > 0;
    logError("Background color column exists: " . ($hasBgColorColumn ? 'Yes' : 'No'));

    // Check for border_style column
    $checkBorderStyleColumn = $conn->query("SHOW COLUMNS FROM tbl_boxes LIKE 'border_style'");
    $hasBorderStyleColumn = $checkBorderStyleColumn->num_rows > 0;
    logError("Border style column exists: " . ($hasBorderStyleColumn ? 'Yes' : 'No'));

    // Add content_type column if it doesn't exist
    if (!$hasContentType) {
        $addColumn = $conn->query("ALTER TABLE tbl_boxes ADD COLUMN content_type ENUM('text', 'image', 'video', 'iframe', 'rich_text') NOT NULL DEFAULT 'text'");
        logError("Added content_type column: " . ($addColumn ? 'Yes' : 'No - ' . $conn->error));
        $hasContentType = $addColumn;
    }

    // Add background_color column if it doesn't exist
    if (!$hasBgColorColumn) {
        $addBgColorColumn = $conn->query("ALTER TABLE tbl_boxes ADD COLUMN background_color VARCHAR(50) DEFAULT NULL");
        logError("Added background_color column: " . ($addBgColorColumn ? 'Yes' : 'No - ' . $conn->error));
        $hasBgColorColumn = $addBgColorColumn;
    }

    // Add border_style column if it doesn't exist
    if (!$hasBorderStyleColumn) {
        $addBorderStyleColumn = $conn->query("ALTER TABLE tbl_boxes ADD COLUMN border_style VARCHAR(100) DEFAULT NULL");
        logError("Added border_style column: " . ($addBorderStyleColumn ? 'Yes' : 'No - ' . $conn->error));
        $hasBorderStyleColumn = $addBorderStyleColumn;
    }

    if ($hasContentType && $hasBgColorColumn && $hasBorderStyleColumn) {
        // Use all columns including color and border styles
        $stmt = $conn->prepare("
            INSERT INTO tbl_boxes (layout_id, box_name, content, content_type, pos_x, pos_y, width, height, pos_z, background_color, border_style) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            throw new Exception("Failed to prepare box insert statement: " . $conn->error);
        }
        
        foreach ($data['boxes'] as $index => $box) {
            $box_name = isset($box['id']) ? substr($box['id'], 0, 100) : "Box " . ($index + 1);
            $content = isset($box['content']) ? $box['content'] : "";
            $content_type = isset($box['content_type']) ? $box['content_type'] : "text";
            $pos_x = isset($box['position']['left']) ? intval($box['position']['left']) : 0;
            $pos_y = isset($box['position']['top']) ? intval($box['position']['top']) : 0;
            $width = isset($box['position']['width']) ? intval($box['position']['width']) : 200;
            $height = isset($box['position']['height']) ? intval($box['position']['height']) : 200;
            $pos_z = $index;
            $bg_color = isset($box['background_color']) ? $box['background_color'] : null;
            $border_style = isset($box['border_style']) ? $box['border_style'] : null;
            
            // Log the content length
            logError("Box $index content length: " . strlen($content));
            
            // Truncate content if too long
            if (strlen($content) > 65000) {
                logError("Content too long, truncating to 65000 chars");
                $content = substr($content, 0, 65000);
            }
            
            $stmt->bind_param("isssiiiiiss", $layout_id, $box_name, $content, $content_type, $pos_x, $pos_y, $width, $height, $pos_z, $bg_color, $border_style);
            
            if (!$stmt->execute()) {
                $errorMsg = "Error saving box $box_name: " . $stmt->error;
                $errors[] = $errorMsg;
                logError($errorMsg);
                
                // Don't throw an exception here, try to continue with other boxes
            }
        }
    } else {
        throw new Exception("Cannot save boxes: required columns are missing");
    }
    
    // Save marquee if present
    if (isset($data['marquee'])) {
        // First check if marquee exists for this layout
        $check = $conn->prepare("SELECT marquee_id FROM tbl_marquee WHERE layout_id = ?");
        
        if (!$check) {
            throw new Exception("Failed to prepare marquee check statement: " . $conn->error);
        }
        
        $check->bind_param("i", $layout_id);
        if (!$check->execute()) {
            throw new Exception("Failed to check for existing marquee: " . $check->error);
        }
        
        $result = $check->get_result();
        
        $marquee_text = $data['marquee']['text'] ?? '';
        $marquee_position = isset($data['marquee']['position']) && $data['marquee']['position'] == 'top' ? 'top' : 'bottom';
        
        if ($result->num_rows > 0) {
            // Update existing marquee
            $row = $result->fetch_assoc();
            $marquee_id = $row['marquee_id'];
            
            $stmt = $conn->prepare("
                UPDATE tbl_marquee 
                SET marquee_text = ?, position = ? 
                WHERE marquee_id = ?
            ");
            
            if (!$stmt) {
                throw new Exception("Failed to prepare marquee update statement: " . $conn->error);
            }
            
            $stmt->bind_param("ssi", $marquee_text, $marquee_position, $marquee_id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to update marquee: " . $stmt->error);
            }
        } else {
            // Create new marquee
            $stmt = $conn->prepare("
                INSERT INTO tbl_marquee 
                (layout_id, marquee_text, position) 
                VALUES (?, ?, ?)
            ");
            
            if (!$stmt) {
                throw new Exception("Failed to prepare marquee insert statement: " . $conn->error);
            }
            
            $stmt->bind_param("iss", $layout_id, $marquee_text, $marquee_position);
            if (!$stmt->execute()) {
                throw new Exception("Failed to create marquee: " . $stmt->error);
            }
        }
    }
    
    // Commit transaction
    if (!$conn->commit()) {
        throw new Exception("Failed to commit transaction: " . $conn->error);
    }
    
    // Clear any previous output before sending JSON
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'message' => 'Layout saved successfully', 
        'layout_id' => $layout_id
    ]);
    
} catch (Exception $e) {
    // Rollback transaction if started
    if (isset($conn) && $conn->ping()) {
        $conn->rollback();
    }
    
    // Log the error
    logError("Exception: " . $e->getMessage());
    
    // Clear any previous output before sending JSON
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Error saving layout: ' . $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?> 