<?php
session_start();
require_once('db_connect.php');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get layout ID from query string
$layout_id = isset($_GET['id']) ? intval($_GET['id']) : null;

// Get active layout if no ID specified
if (!$layout_id) {
    $result = $conn->query("SELECT layout_id FROM tbl_layouts WHERE is_active = 1 LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $layout_id = $row['layout_id'];
    }
}

// If still no layout ID, return error
if (!$layout_id) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'No layout found',
        'data' => [
            'layout_id' => null,
            'layout_name' => 'Default Layout',
            'template_id' => null,
            'boxes' => [],
            'marquee' => null
        ]
    ]);
    exit;
}

try {
    // Get layout details
    $stmt = $conn->prepare("
        SELECT l.*, t.template_code, t.grid_layout
        FROM tbl_layouts l
        LEFT JOIN tbl_templates t ON l.template_id = t.template_id
        WHERE l.layout_id = ?
    ");
    $stmt->bind_param("i", $layout_id);
    $stmt->execute();
    $layout_result = $stmt->get_result();
    
    if ($layout_result->num_rows === 0) {
        throw new Exception("Layout not found");
    }
    
    $layout = $layout_result->fetch_assoc();
    
    // Get boxes for this layout
    $stmt = $conn->prepare("
        SELECT * FROM tbl_boxes 
        WHERE layout_id = ? 
        ORDER BY pos_z ASC
    ");
    $stmt->bind_param("i", $layout_id);
    $stmt->execute();
    $boxes_result = $stmt->get_result();
    
    $boxes = [];
    while ($box = $boxes_result->fetch_assoc()) {
        $boxes[] = [
            'id' => $box['box_name'],
            'box_id' => $box['box_id'],
            'position' => [
                'left' => $box['pos_x'],
                'top' => $box['pos_y'],
                'width' => $box['width'],
                'height' => $box['height']
            ],
            'content' => $box['content'],
            'content_type' => $box['content_type'],
            'image_url' => $box['image_url'],
            'video_url' => $box['video_url'],
            'background_color' => $box['background_color'],
            'border_style' => $box['border_style']
        ];
    }
    
    // Get marquee data
    $stmt = $conn->prepare("
        SELECT * FROM tbl_marquee 
        WHERE layout_id = ?
    ");
    $stmt->bind_param("i", $layout_id);
    $stmt->execute();
    $marquee_result = $stmt->get_result();
    
    $marquee = null;
    if ($marquee_result->num_rows > 0) {
        $marquee_data = $marquee_result->fetch_assoc();
        $marquee = [
            'text' => $marquee_data['marquee_text'],
            'position' => $marquee_data['position'],
            'scroll_speed' => $marquee_data['scroll_speed'],
            'background_color' => $marquee_data['background_color'],
            'text_color' => $marquee_data['text_color']
        ];
    }
    
    // Get all available templates
    $templates_result = $conn->query("
        SELECT template_id, template_name, template_code 
        FROM tbl_templates 
        WHERE is_active = 1
    ");
    
    $templates = [];
    while ($template = $templates_result->fetch_assoc()) {
        $templates[] = $template;
    }
    
    // Get all available layouts
    $layouts_result = $conn->query("
        SELECT layout_id, layout_name, is_active
        FROM tbl_layouts
        ORDER BY is_active DESC, last_modified DESC
    ");
    
    $layouts = [];
    while ($layout_item = $layouts_result->fetch_assoc()) {
        $layouts[] = $layout_item;
    }
    
    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'layout_id' => $layout_id,
            'name' => $layout['layout_name'] ?? '',
            'template_code' => $layout['template_code'] ?? null,
            'template_id' => $layout['template_id'] ?? null,
            'grid_layout' => $layout['grid_layout'] ?? null,
        ],
        'boxes' => $boxes,
        'marquee' => $marquee ?? null,
        'layouts' => $layouts
    ];
    
    // Send the response
    header('Content-Type: application/json');
    echo json_encode($response);
    
} catch (Exception $e) {
    // Handle error
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?> 