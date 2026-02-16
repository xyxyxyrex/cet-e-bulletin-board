<?php
// Admin setup script - Run this once to create the admin table and default admin account

require_once('db_connect.php');

// Create the tbl_admins table if it doesn't exist
$create_table_sql = "
CREATE TABLE IF NOT EXISTS tbl_admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    role ENUM('admin', 'editor') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE
)";

if ($conn->query($create_table_sql) === TRUE) {
    echo "Admin table created successfully.<br>";
} else {
    echo "Error creating admin table: " . $conn->error . "<br>";
    exit;
}

// Check if default admin account already exists
$check_admin = $conn->query("SELECT * FROM tbl_admins WHERE username = 'admin'");

if ($check_admin->num_rows == 0) {
    // Create default admin account
    $default_username = 'admin';
    $default_password = 'admin123'; // You should change this after first login
    $default_email = 'admin@example.com';
    
    // Hash the password
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    // Insert admin account
    $stmt = $conn->prepare("INSERT INTO tbl_admins (username, password, email, role) VALUES (?, ?, ?, 'admin')");
    $stmt->bind_param("sss", $default_username, $hashed_password, $default_email);
    
    if ($stmt->execute()) {
        echo "Default admin account created successfully.<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
        echo "<strong>Please change this password after your first login!</strong><br>";
    } else {
        echo "Error creating admin account: " . $stmt->error . "<br>";
    }
    
    $stmt->close();
} else {
    echo "Admin account already exists.<br>";
}

echo "<br><a href='login.php' style='padding: 10px 15px; background: #3498db; color: white; text-decoration: none; border-radius: 4px;'>Go to Login Page</a>";

$conn->close();
?> 