<?php
// Setup script to create the tbl_media table for storing uploaded media files

require_once('db_connect.php');

// Create the tbl_media table if it doesn't exist
$create_media_table = "
CREATE TABLE IF NOT EXISTS tbl_media (
    media_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_type ENUM('image', 'video') NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_url VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
)";

if ($conn->query($create_media_table) === TRUE) {
    echo "Media table created successfully.<br>";
} else {
    echo "Error creating media table: " . $conn->error . "<br>";
}

// Check if templates table has sample data
$check_templates = $conn->query("SELECT COUNT(*) as count FROM tbl_templates");
$row = $check_templates->fetch_assoc();

if ($row['count'] == 0) {
    // Insert default templates
    $insert_templates = "
    INSERT INTO tbl_templates (template_name, template_code, grid_layout, description, max_boxes)
    VALUES 
    ('2x2 Grid', 'template-grid-4', 'repeat(2, 1fr) / repeat(2, 1fr)', 'Default grid layout with 4 equally sized boxes', 4),
    ('2 Columns', 'template-2col', '1fr / repeat(2, 1fr)', 'Two equal columns layout', 2),
    ('2 Rows', 'template-2row', 'repeat(2, 1fr) / 1fr', 'Two equal rows layout', 2),
    ('Main + Side', 'template-main-side', '1fr / 2fr 1fr', 'Main content with sidebar layout', 2),
    ('Mosaic', 'template-mosaic', 'repeat(2, 1fr) / repeat(3, 1fr)', 'Mosaic layout with varied box sizes', 3)
    ";

    if ($conn->query($insert_templates) === TRUE) {
        echo "Default templates added successfully.<br>";
    } else {
        echo "Error adding default templates: " . $conn->error . "<br>";
    }
}

echo "<br><a href='admin_dashboard.php' style='padding: 10px 15px; background: #3498db; color: white; text-decoration: none; border-radius: 4px;'>Go to Dashboard</a>";

$conn->close();
?> 