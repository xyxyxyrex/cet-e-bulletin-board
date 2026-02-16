<?php
// Connect to database
require_once('db_connect.php');

// Get active layout
$layout = null;
$boxes = [];
$marquee = null;

$result = $conn->query("SELECT * FROM tbl_layouts WHERE is_active = 1 LIMIT 1");
if ($result && $result->num_rows > 0) {
    $layout = $result->fetch_assoc();
    
    // Get boxes for this layout
    $boxes_result = $conn->query("
        SELECT * FROM tbl_boxes 
        WHERE layout_id = {$layout['layout_id']} 
        ORDER BY pos_z ASC
    ");
    
    if ($boxes_result) {
        while ($box = $boxes_result->fetch_assoc()) {
            $boxes[] = $box;
        }
    }
    
    // Get marquee if exists
    $marquee_result = $conn->query("
        SELECT * FROM tbl_marquee 
        WHERE layout_id = {$layout['layout_id']} 
        LIMIT 1
    ");
    
    if ($marquee_result && $marquee_result->num_rows > 0) {
        $marquee = $marquee_result->fetch_assoc();
    }
}

// Close connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulletin Board</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3498db;
            --background-color: #f4f4f4;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body, html {
            width: 100%;
            height: 100%;
            font-family: 'Arial', sans-serif;
            background-image: url('data:image/svg+xml,%3Csvg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"%3E%3Cpath d="M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0.1-9h5zm-9 1c0-8zM30 37c7z4-9zm-2-6c0c0-8zM39 19c2.76-5-5 2.24-5 5zm-7 1c0c0-8 2.zM42,66s0s-.89 20-M11 97c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-1-67c3.76 0 7-3.24 7-7s-3.24-7-7-7-7 3.24-7 7 3.24 7 7 7zm25" fill="%233498db" fill-opacity="0.2" fill-rule="evenodd"/%3E%3C/svg%3E');
            background-color: #e9f2fa;
            overflow: hidden;
        }
        
        .container {
            width: 100vw;
            height: 100vh;
            position: relative;
            background: transparent;
        }

        .marquee-logo {
    padding: 0 20px;
    display: flex;
    align-items: center;
}

.marquee-logo img {
    height: 30px;
    width: auto;
}
        
        .box {
            position: absolute;
            background: rgba(255, 255, 255, 0.281);
            color: #333;
            overflow: hidden;
            border: 1px solid #e0e0e0;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: overflow 0.3s;
        }
        
        .box:hover {
            overflow: auto;
        }
        
        /* Make scrollbars less intrusive */
        .box::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        
        .box::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .box::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 3px;
        }
        
        /* For Firefox */
        .box {
            scrollbar-width: thin;
            scrollbar-color: rgba(0, 0, 0, 0.2) transparent;
        }
        
        /* Rich text content styles */
        .box.has-rich-text {
            padding: 10px;
            white-space: normal;
            overflow: hidden;
            display: block;
            word-wrap: break-word;
            font-family: Arial, sans-serif;
            line-height: 1.5;
        }
        
        .box.has-rich-text:hover {
            overflow: auto;
        }
        
        .box.has-rich-text h1, 
        .box.has-rich-text h2, 
        .box.has-rich-text h3, 
        .box.has-rich-text h4, 
        .box.has-rich-text h5, 
        .box.has-rich-text h6 {
            margin-top: 0;
            margin-bottom: 10px;
            font-weight: bold;
            line-height: 1.2;
        }
        
        .box.has-rich-text h1 { font-size: 1.8em; }
        .box.has-rich-text h2 { font-size: 1.5em; }
        .box.has-rich-text h3 { font-size: 1.3em; }
        .box.has-rich-text h4 { font-size: 1.2em; }
        .box.has-rich-text h5 { font-size: 1.1em; }
        .box.has-rich-text h6 { font-size: 1em; }
        
        .box.has-rich-text p {
            margin-top: 0;
            margin-bottom: 10px;
            white-space: pre-wrap;
        }
        
        .box.has-rich-text *:last-child {
            margin-bottom: 0;
        }
        
        .box.has-rich-text ul, 
        .box.has-rich-text ol {
            padding-left: 20px;
            margin-bottom: 10px;
        }
        
        .box.has-rich-text li {
            margin-bottom: 5px;
        }
        
        .box.has-rich-text pre {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 4px;
            white-space: pre-wrap;
            font-family: monospace;
            overflow-x: auto;
        }
        
        .box.has-rich-text code {
            font-family: monospace;
            background: #f5f5f5;
            padding: 2px 4px;
            border-radius: 3px;
        }
        
        .box.has-rich-text blockquote {
            border-left: 3px solid #ddd;
            padding-left: 10px;
            margin-left: 0;
            margin-right: 0;
            color: #666;
            font-style: italic;
        }
        
        .box.has-rich-text a {
            color: var(--primary-color);
            text-decoration: underline;
        }
        
        .box.has-rich-text img {
            max-width: 100%;
            height: auto;
        }
        
        .box.has-rich-text table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 10px;
        }
        
        .box.has-rich-text th,
        .box.has-rich-text td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        
        .box.has-rich-text th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        
        .box.has-rich-text tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        /* Marquee styles */
        .marquee-container {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 10px 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            overflow: hidden;
        }
        
        .marquee-content {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
        }
        
        .marquee-text {
            display: inline-block;
            animation: scroll-left 20s linear infinite;
            padding: 0 20px;
        }
        
        .marquee-time {
            padding: 0 20px;
            font-family: monospace;
        }
        
        @keyframes scroll-left {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        
        /* Admin link */
        .admin-link {
            position: fixed;
            top: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.1);
            color: #333;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.8em;
            z-index: 1000;
            opacity: 0.5;
            transition: opacity 0.3s;
        }
        
        .admin-link:hover {
            opacity: 1;
        }
        
        /* No layout message */
        .no-layout {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            text-align: center;
            padding: 20px;
        }
        
        .no-layout h1 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .no-layout p {
            max-width: 600px;
            margin-bottom: 20px;
            color: #666;
            line-height: 1.6;
        }
        
        .no-layout a {
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .no-layout a:hover {
            background: #2980b9;
        }
    </style>
</head>
<body style="background-image: url('assets/bg.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat;">
    <a href="edit_screen.php" class="admin-link">Admin</a>
    
    <?php if ($layout): ?>
        <div class="container">
            <?php foreach ($boxes as $box): ?>
                <div class="box <?php echo $box['content_type'] === 'rich_text' ? 'has-rich-text' : ''; ?>" 
                    style="left: <?php echo $box['pos_x']; ?>px;    
                           top: <?php echo $box['pos_y']; ?>px; 
                           width: <?php echo $box['width']; ?>px; 
                           height: <?php echo $box['height']; ?>px;
                                                      background-color: <?php echo $box['background_color'] ?? 'transparent'; ?>;
                           border: <?php echo $box['border_style'] ?? 'none'; ?>;">
                    <?php echo $box['content']; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($marquee): ?>
            <div class="marquee-container" style="<?php echo $marquee['position'] === 'top' ? 'top: 0; bottom: auto;' : 'bottom: 0; top: auto;'; ?>">
            <div class="marquee-logo">
            <img src="assets/logo.png" alt="Logo">
        </div>
                <div class="marquee-content">
                    <div class="marquee-text"><?php echo $marquee['marquee_text']; ?></div>
                </div>
                <div class="marquee-time" id="marqueeTime"></div>
            </div>
            
            <script>
                // Update marquee time
                function updateMarqueeTime() {
                    const timeElement = document.getElementById('marqueeTime');
                    if (timeElement) {
                        const now = new Date();
                        timeElement.textContent = now.toLocaleTimeString();
                    }
                }
                
                // Initialize time
                updateMarqueeTime();
                setInterval(updateMarqueeTime, 1000);
                
                // Auto-refresh every 5 minutes to get updated content
                setTimeout(function() {
                    window.location.reload();
                }, 5 * 60 * 1000);
            </script>
        <?php endif; ?>
    <?php else: ?>
        <div class="no-layout">
            <h1>No Active Layout</h1>
            <p>There is currently no active layout to display. Please create and activate a layout in the admin dashboard.</p>
            <a href="edit_screen.php">Go to Admin Dashboard</a>
        </div>
    <?php endif; ?>
</body>
</html> 