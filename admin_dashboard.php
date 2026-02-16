<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle logout
if(isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bulletin Board</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3498db;
            --primary-color-dark: #2980b9;
            --secondary-color: #2ecc71;
            --accent-color: #f39c12;
            --danger-color: #e74c3c;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --text-color: #333;
            --text-light: #666;
            --bg-color: #f9f9f9;
            --bg-light: #fff;
            --sidebar-width: 250px;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body, html {
            width: 100%;
            height: 100%;
            font-family: 'Roboto', Arial, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            overflow: hidden;
        }

        .dashboard-container {
            display: flex;
            width: 100%;
            height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: #fff;
            height: 100%;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            z-index: 10;
        }

        .sidebar-header {
            padding: 20px;
            background: var(--primary-color);
            color: white;
            text-align: center;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }

        .user-info {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .user-name {
            font-size: 0.9rem;
            color: var(--text-color);
        }

        .sidebar-menu {
            padding: 15px 0;
            flex-grow: 1;
        }

        .menu-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .menu-item:hover, .menu-item.active {
            background: rgba(52, 152, 219, 0.1);
            border-left: 4px solid var(--primary-color);
        }

        .menu-item i {
            font-size: 1.2rem;
            color: var(--primary-color);
            width: 24px;
            text-align: center;
        }

        .menu-item span {
            font-size: 0.95rem;
        }

        .sidebar-footer {
            padding: 15px 20px;
            font-size: 0.8rem;
            color: var(--text-light);
            text-align: center;
            border-top: 1px solid rgba(0,0,0,0.05);
        }

        /* Main Content Styles */
        .main-content {
            flex-grow: 1;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .dashboard-header {
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .dashboard-title {
            font-size: 1.3rem;
            font-weight: 500;
        }

        .header-actions {
            display: flex;
            gap: 15px;
        }

        .header-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: var(--border-radius);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .header-btn:hover {
            background: var(--primary-color-dark);
        }

        .dashboard-content {
            flex-grow: 1;
            padding: 20px;
            overflow-y: auto;
        }

        .preview-container {
            background: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            height: calc(100vh - 145px);
            overflow: hidden;
        }

        .preview-iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -250px;
                transition: all 0.3s;
            }

            .sidebar.active {
                left: 0;
            }

            .menu-toggle {
                display: block;
                background: var(--primary-color);
                color: white;
                border: none;
                width: 40px;
                height: 40px;
                border-radius: 50%;
                position: fixed;
                bottom: 20px;
                right: 20px;
                z-index: 100;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 4px 10px rgba(0,0,0,0.2);
                cursor: pointer;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Bulletin Board</h2>
                <div>Admin Dashboard</div>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-name">
                    <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin'; ?>
                </div>
            </div>
            
            <div class="sidebar-menu">
                <a href="#" class="menu-item active" id="previewLink">
                    <i class="fas fa-desktop"></i>
                    <span>Website Preview</span>
                </a>
                <a href="edit_screen.php" class="menu-item">
                    <i class="fas fa-edit"></i>
                    <span>Edit Bulletin Board</span>
                </a>
                <a href="?logout=1" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
            
            <div class="sidebar-footer">
                Bulletin Board System v1.0
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="dashboard-header">
                <div class="dashboard-title">Website Preview</div>
                <div class="header-actions">
                    <button class="header-btn" onclick="window.location.href='edit_screen.php'">
                        <i class="fas fa-edit"></i> Edit Layout
                    </button>
                </div>
            </div>
            
            <div class="dashboard-content">
                <div class="preview-container">
                    <iframe src="index.php" class="preview-iframe" id="previewFrame"></iframe>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mobile menu toggle -->
    <button class="menu-toggle" id="menuToggle" style="display: none;">
        <i class="fas fa-bars"></i>
    </button>
    
    <script>
        // For mobile responsive menu toggle
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.querySelector('.sidebar');
        
        if (window.innerWidth <= 768) {
            menuToggle.style.display = 'flex';
        }
        
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
        
        // Resize event handler
        window.addEventListener('resize', () => {
            if (window.innerWidth <= 768) {
                menuToggle.style.display = 'flex';
            } else {
                menuToggle.style.display = 'none';
                sidebar.classList.remove('active');
            }
        });
        
        // Menu item click handlers
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
                this.classList.add('active');
                
                if (this.id === 'previewLink') {
                    document.querySelector('.dashboard-title').textContent = 'Website Preview';
                }
            });
        });
        
        // Handle iframe refresh
        document.querySelector('.header-btn').addEventListener('click', function() {
            document.getElementById('previewFrame').src = document.getElementById('previewFrame').src;
        });
    </script>
</body>
</html> 