<?php
session_start();
require_once('db_connect.php');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get active layout ID
$active_layout_id = null;
$result = $conn->query("SELECT layout_id FROM tbl_layouts WHERE is_active = 1 LIMIT 1");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $active_layout_id = $row['layout_id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Electronic Bulletin Board - CECS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/interactjs/dist/interact.min.js"></script>
    <!-- Add Quill.js CSS and JS -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <!-- Add QR code library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <link rel="stylesheet" href="styles/edit_screen.css">
</head>
<body>
    <!-- Add layout selector and name editor -->
    <div class="layout-selector">
        <select id="layoutSelector">
            <option value="new">Create New Layout</option>
            <!-- Will be populated dynamically -->
        </select>
        <button class="header-btn" onclick="loadSelectedLayout()">
            <i class="fas fa-sync-alt"></i> Load
        </button>
    </div>
    
    <div class="layout-name-editor">
        <input type="text" id="layoutName" placeholder="Layout Name">
    </div>

    <!-- Keep existing hamburger menu button -->
    <button class="hamburger" onclick="togglePanel()">
        <i class="fas fa-bars"></i>
    </button>

    <button class="save-changes" onclick="saveChanges()">
        <i class="fas fa-save"></i>
        <span>Save Changes</span>
    </button>

    <!-- Add marquee container back -->
    <div class="marquee-container" id="marqueeContainer">
        <div class="marquee-logo">
            <img src="assets/logo.png" alt="Logo">
        </div>
        <div class="marquee-content">
            <div class="marquee-text" id="marqueeText">Welcome to our website! This is a scrolling marquee text that you can edit.</div>
        </div>
        <div class="marquee-time" id="marqueeTime"></div>
    </div>

    <!-- Add notification div -->
    <div class="notification" id="notification">
        <i class="fas fa-check-circle"></i>
        <span id="notificationText">Operation completed successfully</span>
    </div>

    <!-- Keep existing context menus and other UI elements -->
    <div class="context-menu" id="boxContextMenu">
        <div class="context-menu-item" onclick="showSubmenu('content')">
            <i class="fas fa-edit"></i> Content
            <i class="fas fa-chevron-right" style="margin-left: auto;"></i>
        </div>
        <div class="context-menu-item" onclick="showSubmenu('media')">
            <i class="fas fa-photo-video"></i> Media
            <i class="fas fa-chevron-right" style="margin-left: auto;"></i>
        </div>
        <div class="context-menu-item" onclick="showSubmenu('colors')">
            <i class="fas fa-palette"></i> Colors
            <i class="fas fa-chevron-right" style="margin-left: auto;"></i>
        </div>
        <div class="context-menu-divider"></div>
        <div class="context-menu-item" onclick="replaceBox('Box 1')">
            <i class="fas fa-exchange-alt"></i> Replace with Box 1
        </div>
        <div class="context-menu-item" onclick="replaceBox('Box 2')">
            <i class="fas fa-exchange-alt"></i> Replace with Box 2
        </div>
        <div class="context-menu-item" onclick="replaceBox('Box 3')">
            <i class="fas fa-exchange-alt"></i> Replace with Box 3
        </div>
        <div class="context-menu-item" onclick="replaceBox('Box 4')">
            <i class="fas fa-exchange-alt"></i> Replace with Box 4
        </div>
        <div class="context-menu-divider"></div>
        <div class="context-menu-item" onclick="deleteBox()">
            <i class="fas fa-trash"></i> Delete Box
        </div>
    </div>

    <!-- Subcontext menus -->
    <div class="subcontext-menu" id="contentSubmenu">
        <div class="subcontext-menu-item" onclick="editText()">
            <i class="fas fa-font"></i> Edit Text
        </div>
        <div class="subcontext-menu-item" onclick="embedLink()">
            <i class="fas fa-link"></i> Embed Link
        </div>
        <div class="subcontext-menu-item" onclick="generateQRCode()">
            <i class="fas fa-qrcode"></i> Generate QR Code
        </div>
    </div>

    <div class="subcontext-menu" id="mediaSubmenu">
        <div class="subcontext-menu-item" onclick="uploadImage()">
            <i class="fas fa-image"></i> Upload Image
        </div>
        <div class="subcontext-menu-item" onclick="uploadVideo()">
            <i class="fas fa-video"></i> Upload Video
        </div>
    </div>

    <!-- Add new submenu for colors -->
    <div class="subcontext-menu" id="colorsSubmenu">
        <div class="context-menu-header">Box Colors</div>
        <div class="context-menu-item" onclick="changeBoxColor('#FFFFFF')">
            <div class="color-preview" style="background-color: #FFFFFF;"></div>
            White
        </div>
        <div class="context-menu-item" onclick="changeBoxColor('#F8F9FA')">
            <div class="color-preview" style="background-color: #F8F9FA;"></div>
            Light Gray
        </div>
        <div class="context-menu-item" onclick="changeBoxColor('#E9ECEF')">
            <div class="color-preview" style="background-color: #E9ECEF;"></div>
            Gray
        </div>
        <div class="context-menu-item" onclick="changeBoxColor('transparent')">
            <div class="color-preview" style="background: transparent; border: 1px dashed #ccc;"></div>
            Transparent
        </div>
        <div class="color-picker-item">
            <label for="boxColorPicker">Custom Color:</label>
            <input type="color" id="boxColorPicker" onchange="changeBoxColor(this.value)">
        </div>
        <div class="context-menu-divider"></div>
        <div class="context-menu-header">Border Styles</div>
        <div class="context-menu-item" onclick="changeBorderStyle('none')">
            <i class="fas fa-square"></i> No Border
        </div>
        <div class="context-menu-item" onclick="changeBorderStyle('1px solid #e0e0e0')">
            <i class="fas fa-square-full"></i> Thin Border
        </div>
        <div class="context-menu-item" onclick="changeBorderStyle('2px solid #000')">
            <i class="fas fa-square-full"></i> Thick Border
        </div>
        <div class="border-color-item">
            <label for="borderColorPicker">Border Color:</label>
            <input type="color" id="borderColorPicker" onchange="changeBorderColor(this.value)">
        </div>
    </div>

    <!-- Context menu for marquee -->
    <div class="context-menu" id="marqueeContextMenu">
        <div class="context-menu-item" onclick="showMarqueeSubmenu('position')">
            <i class="fas fa-arrows-alt"></i> Position
            <i class="fas fa-chevron-right" style="margin-left: auto;"></i>
        </div>
        <div class="context-menu-item" onclick="editMarqueeText()">
            <i class="fas fa-edit"></i> Edit Text
        </div>
    </div>

    <div class="subcontext-menu" id="marqueePositionSubmenu">
        <div class="subcontext-menu-item" onclick="moveMarquee('top')">
            <i class="fas fa-arrow-up"></i> Move to Top
        </div>
        <div class="subcontext-menu-item" onclick="moveMarquee('bottom')">
            <i class="fas fa-arrow-down"></i> Move to Bottom
        </div>
    </div>

    <!-- Keep file inputs for media upload -->
    <input type="file" id="imageUpload" accept="image/*" style="display: none;">
    <input type="file" id="videoUpload" accept="video/*" style="display: none;">

    <div class="settings-panel">
        <div class="settings-panel-header">
            <h2>Electronic Bulletin Board - CECS</h2>
            <button class="close-btn" onclick="togglePanel()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="settings-panel-content">
            <div class="settings-group">
                <h3>Layout Templates
                    <small id="layout-type">2x2 Grid [Default]</small>
                </h3>
                <div class="template-buttons">
                    <div class="template-button" onmouseenter="showPreview('grid-4')" onclick="applyTemplate('template-grid-4')">
                        <div class="template-preview" data-layout="grid-4">
                            <div style="grid-area: 1/1/2/2"></div>
                            <div style="grid-area: 1/2/2/3"></div>
                            <div style="grid-area: 2/1/3/2"></div>
                            <div style="grid-area: 2/2/3/3"></div>
                        </div>
                        <i class="fas fa-th"></i>
                        <span>2x2 Grid</span>
                    </div>
                    <div class="template-button" onmouseenter="showPreview('2col')" onclick="applyTemplate('template-2col')">
                        <div class="template-preview" data-layout="2col">
                            <div style="grid-area: 1/1/2/2"></div>
                            <div style="grid-area: 1/2/2/3"></div>
                        </div>
                        <i class="fas fa-columns"></i>
                        <span>2 Columns</span>
                    </div>
                    <div class="template-button" onmouseenter="showPreview('2row')" onclick="applyTemplate('template-2row')">
                        <div class="template-preview" data-layout="2row">
                            <div style="grid-area: 1/1/2/2"></div>
                            <div style="grid-area: 2/1/3/2"></div>
                        </div>
                        <i class="fas fa-bars"></i>
                        <span>2 Rows</span>
                    </div>
                    <div class="template-button" onmouseenter="showPreview('main-side')" onclick="applyTemplate('template-main-side')">
                        <div class="template-preview" data-layout="main-side">
                            <div style="grid-area: 1/1/2/3"></div>
                            <div style="grid-area: 1/3/2/4"></div>
                        </div>
                        <i class="fas fa-columns"></i>
                        <span>Main + Side</span>
                    </div>
                    <div class="template-button" onmouseenter="showPreview('mosaic')" onclick="applyTemplate('template-mosaic')">
                        <div class="template-preview" data-layout="mosaic">
                            <div style="grid-area: 1/1/3/3"></div>
                            <div style="grid-area: 1/3/2/4"></div>
                            <div style="grid-area: 2/3/3/4"></div>
                        </div>
                        <i class="fas fa-th-large"></i>
                        <span>Mosaic</span>
                    </div>
                    <div class="template-button" onclick="clearLayout()">
                        <i class="fas fa-eraser"></i>
                        <span>Blank</span>
                    </div>
                </div>
                <div class="sidebar-help">
                    <i class="fas fa-info-circle"></i>
                    <p>Click a template to apply it to your layout. Hover to preview.</p>
                </div>
            </div>
            <div class="settings-group">
                <h3>Box Settings</h3>
                <div class="box-settings">
                    <div class="box-settings-info">
                        <i class="fas fa-info-circle"></i>
                        <span>Boxes: <span id="boxCounter">0</span>/<span id="maxBoxes">4</span></span>
                    </div>
                    <button class="add-box-btn" onclick="addNewBox()">
                        <i class="fas fa-plus-circle"></i> Add New Box
                        <span class="add-box-counter" id="remainingBoxes">4</span>
                    </button>
                    <div class="box-settings-placeholder" id="boxSettingsPlaceholder">
                        <i class="fas fa-mouse-pointer"></i>
                        <p>Select a box in the layout<br>to view and edit its properties</p>
                    </div>
                    <p class="sidebar-help">
                        <i class="fas fa-lightbulb"></i>
                        <span>Drag to position boxes. Resize from corners. Right-click for more options.</span>
                    </p>
                </div>
            </div>
            <div class="selected-box-info" id="selectedBoxInfo">
                <h4>Selected Box</h4>
                <div class="box-prop">
                    <span class="box-prop-label">Box ID:</span>
                    <span class="box-prop-value" id="selectedBoxId">Box 1</span>
                </div>
                <div class="box-prop">
                    <span class="box-prop-label">Position:</span>
                    <span class="box-prop-value" id="selectedBoxPosition">X: 0, Y: 0</span>
                </div>
                <div class="box-prop">
                    <span class="box-prop-label">Size:</span>
                    <span class="box-prop-value" id="selectedBoxSize">W: 0, H: 0</span>
                </div>
                <div class="box-actions">
                    <button class="box-action-btn" onclick="editSelectedBox()">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="box-action-btn" onclick="deleteSelectedBox()">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                    <button class="box-action-btn" onclick="addContentToBox()">
                        <i class="fas fa-plus"></i> Content
                    </button>
                    <button class="box-action-btn" onclick="centerSelectedBox()">
                        <i class="fas fa-crosshairs"></i> Center
                    </button>
                </div>
            </div>
        </div>
        <div class="sidebar-footer">
            Electronic Bulletin Board - CECS
        </div>
    </div>

    <!-- Add the rich text editor modal -->
    <div class="rich-text-modal" id="richTextModal">
        <div class="rich-text-container">
            <div class="rich-text-header">
                <h3>Edit Content</h3>
                <button class="rich-text-close" onclick="closeRichTextEditor()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="quillEditor" class="rich-text-editor"></div>
            <div class="rich-text-actions">
                <button class="rich-text-cancel" onclick="closeRichTextEditor()">Cancel</button>
                <button class="rich-text-save" onclick="saveTextChanges()">Save Changes</button>
            </div>
        </div>
    </div>

    <!-- Remove QR code modal -->
    <div class="qr-modal" id="qrModal">
        <div class="qr-container">
            <div class="qr-header">
                <h3>Generate QR Code</h3>
                <button class="qr-close" onclick="closeQRModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="qr-content">
                <div class="qr-input-group">
                    <input type="text" id="qrUrlInput" placeholder="Enter URL" class="qr-url-input">
                    <button class="qr-generate" onclick="generateQRFromInput()">
                        <i class="fas fa-qrcode"></i> Generate
                    </button>
                </div>
                <div id="qrCode"></div>
                <div class="qr-actions">
                    <button class="qr-download" onclick="downloadQRCode()">
                        <i class="fas fa-download"></i> Download
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="container template-grid-4">
        <!-- Boxes will be added dynamically -->
    </div>

    <!-- Keep existing popup overlay -->
    <div class="popup-overlay" id="emptyCanvasPopup">
        <!-- ... existing popup content ... -->
    </div>

    <style>
    .context-menu {
        max-height: 80vh;
        overflow-y: auto;
        position: fixed;
        background: white;
        border-radius: var(--border-radius);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        padding: 8px 0;
        min-width: 200px;
        z-index: 2000;
        display: none;
    }

    .subcontext-menu {
        position: fixed;
        background: white;
        border-radius: var(--border-radius);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        padding: 8px 0;
        min-width: 200px;
        z-index: 2001;
        display: none;
        max-height: 80vh;
        overflow-y: auto;
    }

    .context-menu-item {
        padding: 8px 16px;
        cursor: pointer;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }

    .context-menu-item:hover {
        background: #f5f5f5;
    }

    .context-menu-item i {
        color: var(--primary-color);
    }

    .context-menu-divider {
        height: 1px;
        background: #eee;
        margin: 4px 0;
    }

    .color-preview {
        width: 16px;
        height: 16px;
        border: 1px solid #ccc;
        border-radius: 3px;
        display: inline-block;
        margin-right: 8px;
        vertical-align: middle;
    }

    .context-menu-header {
        padding: 6px 12px;
        font-weight: bold;
        color: #666;
        font-size: 0.9em;
        background-color: #f5f5f5;
        position: sticky;
        top: 0;
        z-index: 1;
    }

    .color-picker-item, .border-color-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 16px;
        position: sticky;
        bottom: 0;
        background: white;
        border-top: 1px solid #eee;
    }

    .color-picker-item input[type="color"], 
    .border-color-item input[type="color"] {
        width: 24px;
        height: 24px;
        border: none;
        padding: 0;
        background: none;
        cursor: pointer;
    }

    /* Custom scrollbar for context menus */
    .context-menu::-webkit-scrollbar,
    .subcontext-menu::-webkit-scrollbar {
        width: 6px;
    }

    .context-menu::-webkit-scrollbar-track,
    .subcontext-menu::-webkit-scrollbar-track {
        background: transparent;
    }

    .context-menu::-webkit-scrollbar-thumb,
    .subcontext-menu::-webkit-scrollbar-thumb {
        background: rgba(0, 0, 0, 0.2);
        border-radius: 3px;
    }

    .context-menu::-webkit-scrollbar-thumb:hover,
    .subcontext-menu::-webkit-scrollbar-thumb:hover {
        background: rgba(0, 0, 0, 0.3);
    }

    .marquee-text {
        display: inline-block;
        white-space: nowrap;
        animation: none; /* Remove default animation */
    }

    @keyframes scroll-left {
        0% { transform: translateX(100%); }
        100% { transform: translateX(-100%); }
    }

    /* Remove QR code modal styles */
    .qr-modal {
        display: none;
    }
    
    /* Add styles for QR code in box */
    .box-qr-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        padding: 10px;
        background: white;
    }
    
    .box-qr-input {
        width: 100%;
        padding: 8px;
        margin-bottom: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
    }
    
    .box-qr-generate {
        background: var(--primary-color);
        color: white;
        border: none;
        padding: 8px 15px;
        border-radius: 4px;
        cursor: pointer;
        margin-bottom: 10px;
    }
    
    .box-qr-generate:hover {
        background: #2980b9;
    }
    
    .box-qr-code {
        max-width: 100%;
        max-height: calc(100% - 100px);
        object-fit: contain;
    }
    </style>

    <script>
        // Add global variables for layout management
        let currentLayoutId = <?php echo $active_layout_id ? $active_layout_id : 'null'; ?>;
        let hasUnsavedChanges = false;
        let currentTemplateCode = null;
        
        // Keep existing variables
        const SNAP_THRESHOLD = 20;
        const MAX_BOXES = 4;
        const GRID_SIZE = 20;
        let container = document.querySelector('.container');
        let ghostBox = null;
        let snapLines = [];
        let selectedBoxForSidebar = null;
        let selectedBox = null;
        
        // Add necessary context menu variables
        let boxContextMenu = null;
        let marqueeContextMenu = null;
        let contentSubmenu = null;
        let mediaSubmenu = null;
        let marqueePositionSubmenu = null;
        
        // Add rich text editor variable
        let quill = null;
        
        const gridTemplates = {
            'template-grid-4': {
                display: 'grid',
                template: 'repeat(2, 1fr) / repeat(2, 1fr)',
                boxes: 4
            },
            'template-2col': {
                display: 'grid',
                template: '1fr / repeat(2, 1fr)',
                boxes: 2
            },
            'template-2row': {
                display: 'grid',
                template: 'repeat(2, 1fr) / 1fr',
                boxes: 2
            },
            'template-main-side': {
                display: 'grid',
                template: '1fr / 2fr 1fr',
                boxes: 2
            },
            'template-mosaic': {
                display: 'grid',
                template: 'repeat(2, 1fr) / repeat(3, 1fr)',
                boxes: 3
            }
        };

        // Restore the missing togglePanel function
        function togglePanel() {
            const panel = document.querySelector('.settings-panel');
            const hamburger = document.querySelector('.hamburger');
            
            panel.classList.toggle('active');
            hamburger.classList.toggle('active');
            
            // Change icon based on state
            const icon = hamburger.querySelector('i');
            if (panel.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        }

        // Restore the missing clearLayout function
        function clearLayout() {
            container.innerHTML = '';
            container.style.gridTemplate = '';
            document.getElementById('layout-type').textContent = '[Blank Canvas]';
            document.querySelectorAll('.template-button').forEach(btn => btn.classList.remove('active'));
            updateAddButtonState();
        }

        // Restore the missing applyTemplate function
        function applyTemplate(templateClass) {
            if(!gridTemplates[templateClass]) return;

            const template = gridTemplates[templateClass];
            
            // Update container layout
            container.style.display = template.display;
            container.style.gridTemplate = template.template;
            
            // Remove all existing boxes
            container.innerHTML = '';
            
            // Add boxes according to template
            for(let i = 0; i < template.boxes; i++) {
                const newBox = document.createElement('div');
                newBox.classList.add('box');
                newBox.textContent = `Box ${i + 1}`;
                
                // Add resize handles
                createResizeHandles(newBox);
                
                // Position boxes based on template
                const containerRect = container.getBoundingClientRect();
                
                switch(templateClass) {
                    case 'template-grid-4':
                        const row = Math.floor(i / 2);
                        const col = i % 2;
                        newBox.style.width = `${(containerRect.width - 30) / 2}px`;
                        newBox.style.height = `${(containerRect.height - 30) / 2}px`;
                        newBox.style.left = `${col * (containerRect.width / 2) + 15}px`;
                        newBox.style.top = `${row * (containerRect.height / 2) + 15}px`;
                        break;
                    case 'template-2col':
                        newBox.style.width = `${(containerRect.width - 30) / 2}px`;
                        newBox.style.height = `${containerRect.height - 30}px`;
                        newBox.style.left = `${i * (containerRect.width / 2) + 15}px`;
                        newBox.style.top = '15px';
                        break;
                    case 'template-2row':
                        newBox.style.width = `${containerRect.width - 30}px`;
                        newBox.style.height = `${(containerRect.height - 30) / 2}px`;
                        newBox.style.left = '15px';
                        newBox.style.top = `${i * (containerRect.height / 2) + 15}px`;
                        break;
                    case 'template-main-side':
                        if (i === 0) {
                            newBox.style.left = '15px';
                            newBox.style.width = `${(containerRect.width * 0.66) - 15}px`;
                        } else {
                            newBox.style.left = `${(containerRect.width * 0.66) + 15}px`;
                            newBox.style.width = `${(containerRect.width * 0.34) - 15}px`;
                        }
                        newBox.style.height = `${containerRect.height - 30}px`;
                        newBox.style.top = '15px';
                        break;
                    case 'template-mosaic':
                        if (i === 0) {
                            newBox.style.left = '15px';
                            newBox.style.top = '15px';
                            newBox.style.width = `${(containerRect.width * 0.66) - 15}px`;
                            newBox.style.height = `${(containerRect.height * 0.66) - 15}px`;
                        } else if (i === 1) {
                            newBox.style.left = `${(containerRect.width * 0.66) + 15}px`;
                            newBox.style.top = '15px';
                            newBox.style.width = `${(containerRect.width * 0.34) - 15}px`;
                            newBox.style.height = `${(containerRect.height * 0.33) - 15}px`;
                        } else {
                            newBox.style.left = `${(containerRect.width * 0.66) + 15}px`;
                            newBox.style.top = `${(containerRect.height * 0.33) + 15}px`;
                            newBox.style.width = `${(containerRect.width * 0.34) - 15}px`;
                            newBox.style.height = `${(containerRect.height * 0.33) - 15}px`;
                        }
                        break;
                }
                
                container.appendChild(newBox);
            }
            
            // Update UI state
            document.getElementById('layout-type').textContent = templateClass.replace('template-', '');
            document.querySelectorAll('.template-button').forEach(btn => btn.classList.remove('active'));
            const activeBtn = document.querySelector(`.template-button[onclick="applyTemplate('${templateClass}')"]`);
            if(activeBtn) activeBtn.classList.add('active');
            
            // Reinitialize interact
            initializeInteract();
            updateAddButtonState();
            
            // Set current template code for saving
            currentTemplateCode = templateClass;
        }

        // Restore addNewBox function
        function addNewBox() {
            if(container.children.length >= MAX_BOXES) return;
            
            const newBox = document.createElement('div');
            newBox.classList.add('box');
            newBox.textContent = `Box ${container.children.length + 1}`;
            
            // Set initial position in the center of the container
            const containerRect = container.getBoundingClientRect();
            const boxWidth = 150; // Default width
            const boxHeight = 150; // Default height
            newBox.style.width = `${boxWidth}px`;
            newBox.style.height = `${boxHeight}px`;
            
            // Center the box
            const leftPos = (containerRect.width - boxWidth) / 2;
            const topPos = (containerRect.height - boxHeight) / 2;
            newBox.style.left = `${leftPos}px`;
            newBox.style.top = `${topPos}px`;
            
            // Set data attributes for position
            newBox.setAttribute('data-x', leftPos);
            newBox.setAttribute('data-y', topPos);
            
            // Add resize handles
            createResizeHandles(newBox);
            
            container.appendChild(newBox);
            initializeInteract();
            updateAddButtonState();
        }

        // Restore updateAddButtonState function
        function updateAddButtonState() {
            const addBtn = document.querySelector('.add-box-btn');
            if (!addBtn) return; // Button might not exist yet
            
            const boxCount = container.querySelectorAll('.box').length;
            const remainingBoxes = MAX_BOXES - boxCount;
            
            // Update counter elements
            const boxCounter = document.getElementById('boxCounter');
            const remainingBoxesCounter = document.getElementById('remainingBoxes');
            
            if (boxCounter) boxCounter.textContent = boxCount;
            if (remainingBoxesCounter) remainingBoxesCounter.textContent = remainingBoxes;
            
            // Update button state
            addBtn.disabled = boxCount >= MAX_BOXES;
            
            // Update visual feedback
            if (remainingBoxesCounter) {
                if (boxCount >= MAX_BOXES) {
                    remainingBoxesCounter.style.background = 'rgba(231, 76, 60, 0.2)';
                } else {
                    remainingBoxesCounter.style.background = 'rgba(255, 255, 255, 0.2)';
                }
            }
            
            // Update selected box info if needed
            if (selectedBoxForSidebar && !document.body.contains(selectedBoxForSidebar)) {
                selectedBoxForSidebar = null;
                hideSelectedBoxInfo();
            }
        }

        // Add the updateMarqueeTime function
        function updateMarqueeTime() {
            const timeElement = document.getElementById('marqueeTime');
            if (timeElement) {
                const now = new Date();
                timeElement.textContent = now.toLocaleTimeString();
            }
        }

        // Restore the hideSelectedBoxInfo function
        function hideSelectedBoxInfo() {
            const boxInfo = document.getElementById('selectedBoxInfo');
            const placeholder = document.getElementById('boxSettingsPlaceholder');
            
            if (boxInfo) boxInfo.classList.remove('active');
            if (placeholder) placeholder.style.display = 'flex';
        }

        // Initialization function - Load data from server
        function initializeApp() {
            // Set container reference
            container = document.querySelector('.container');
            
            // Set max boxes display
            const maxBoxesElement = document.getElementById('maxBoxes');
            if (maxBoxesElement) maxBoxesElement.textContent = MAX_BOXES;
            
            // Initialize context menus
            initializeContextMenus();
            
            // Load layout data from server
            loadLayout(currentLayoutId);
            
            // Initialize time update for marquee
            updateMarqueeTime();
            setInterval(updateMarqueeTime, 1000);
            
            // Initialize marquee speed
            updateMarqueeSpeed();
        }
        
        // Function to load layout from server
        function loadLayout(layoutId) {
            fetch(`get_layout.php${layoutId ? '?id=' + layoutId : ''}`)
                .then(response => response.json())
                .then(data => {
                    console.log("API Response:", data); // Debug log to see the response structure
                    if (data.success) {
                        populateLayout(data);
                    } else {
                        // If no layout found or error, create a default empty layout
                        clearLayout();
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error loading layout:', error);
                    showNotification('Error loading layout: ' + error.message, 'error');
                });
        }
        
        // Function to populate layout from data
        function populateLayout(data) {
            // Update current layout ID
            currentLayoutId = data.data.layout_id;
            
            // Set layout name
            document.getElementById('layoutName').value = data.data.name || 'New Layout';
            
            // Clear existing layout
            container.innerHTML = '';
            
            // Set template if available
            if (data.data.template_code) {
                currentTemplateCode = data.data.template_code;
                container.className = 'container ' + data.data.template_code;
                
                // Update layout type display if element exists
                const layoutTypeElement = document.getElementById('layout-type');
                if (layoutTypeElement) {
                    layoutTypeElement.textContent = data.data.template_code.replace('template-', '');
                }
            } else {
                container.className = 'container';
                const layoutTypeElement = document.getElementById('layout-type');
                if (layoutTypeElement) {
                    layoutTypeElement.textContent = '[Custom Layout]';
                }
            }
            
            // Populate boxes
            if (data.boxes && data.boxes.length > 0) {
                data.boxes.forEach(box => {
                    const newBox = document.createElement('div');
                    newBox.classList.add('box');
                    
                    // Set box ID
                    newBox.dataset.boxId = box.box_id || '';
                    
                    // Apply background color if available
                    if (box.background_color) {
                        newBox.style.backgroundColor = box.background_color;
                    }
                    
                    // Apply border style if available
                    if (box.border_style) {
                        newBox.style.border = box.border_style;
                    }
                    
                    // Apply content and formatting
                    configureBoxContent(newBox, box.content, box.content_type);
                    
                    // If no content was set, use box ID as text
                    if (!box.content) {
                        newBox.textContent = box.id || `Box ${container.children.length + 1}`;
                    }
                    
                    // Set position and size
                    newBox.style.width = `${box.position.width}px`;
                    newBox.style.height = `${box.position.height}px`;
                    newBox.style.left = `${box.position.left}px`;
                    newBox.style.top = `${box.position.top}px`;
                    
                    // Set data attributes for position
                    newBox.setAttribute('data-x', box.position.left);
                    newBox.setAttribute('data-y', box.position.top);
                    
                    // Add resize handles
                    createResizeHandles(newBox);
                    
                    container.appendChild(newBox);
                });
                
                // Initialize interactivity
                initializeInteract();
            } else {
                // No boxes, create default 4 boxes
                for (let i = 0; i < MAX_BOXES; i++) {
                    addNewBox();
                }
            }
            
            // Update marquee if available
            if (data.marquee) {
                const marqueeTextElement = document.getElementById('marqueeText');
                if (marqueeTextElement) {
                    marqueeTextElement.textContent = data.marquee.text || '';
                }
                
                // Set marquee position
                const marquee = document.getElementById('marqueeContainer');
                if (marquee) {
                    if (data.marquee.position === 'top') {
                        marquee.style.top = '0';
                        marquee.style.bottom = 'auto';
                    } else {
                        marquee.style.bottom = '0';
                        marquee.style.top = 'auto';
                    }
                    
                    // Set colors if available
                    if (data.marquee.background_color) {
                        marquee.style.background = data.marquee.background_color;
                    }
                    if (data.marquee.text_color) {
                        marquee.style.color = data.marquee.text_color;
                    }
                }
            }
            
            // Populate layout selector
            if (data.layouts) {
                populateLayoutSelector(data.layouts);
            }
            
            // Update button states
            updateAddButtonState();
            
            // Reset changes flag
            hasUnsavedChanges = false;
            updateSaveButtonState();
        }
        
        // Function to populate layout selector dropdown
        function populateLayoutSelector(layouts) {
            const selector = document.getElementById('layoutSelector');
            if (!selector) return;
            
            // Keep the first "Create New Layout" option
            selector.innerHTML = '<option value="new">Create New Layout</option>';
            
            if (layouts && layouts.length > 0) {
                layouts.forEach(layout => {
                    const option = document.createElement('option');
                    option.value = layout.layout_id;
                    option.textContent = layout.layout_name + (layout.is_active == 1 ? ' (Active)' : '');
                    if (layout.layout_id == currentLayoutId) {
                        option.selected = true;
                    }
                    selector.appendChild(option);
                });
            }
        }
        
        // Function to load selected layout
        function loadSelectedLayout() {
            const layoutId = document.getElementById('layoutSelector').value;
            
            if (hasUnsavedChanges) {
                if (!confirm('You have unsaved changes. Are you sure you want to load a different layout?')) {
                    return;
                }
            }
            
            if (layoutId === 'new') {
                // Create new layout
                clearLayout();
                document.getElementById('layoutName').value = 'New Layout';
                currentLayoutId = null;
                hasUnsavedChanges = true;
                updateSaveButtonState();
            } else {
                // Load existing layout
                loadLayout(layoutId);
            }
        }
        
        // Modified saveChanges function to use API
        function saveChanges() {
            const layoutName = document.getElementById('layoutName').value.trim() || 'Default Layout';
            
            // Show a saving indicator
            showNotification('Saving layout...', 'info');
            
            // Collect box data
            const boxes = Array.from(container.querySelectorAll('.box')).map((box, index) => {
                const x = parseFloat(box.getAttribute('data-x')) || 0;
                const y = parseFloat(box.getAttribute('data-y')) || 0;
                const isRichText = box.classList.contains('has-rich-text');
                const isQRCode = box.dataset.contentType === 'qr_code';
                
                // Process content to ensure it's clean for the server
                let content = box.innerHTML;
                
                // If content is very large (rich text can get quite big), truncate it
                if (content.length > 60000) {
                    console.warn(`Box ${index} content too large (${content.length} chars), truncating`);
                    content = content.substring(0, 60000) + '...';
                    showNotification('Warning: Some box content was truncated due to size limits', 'warning');
                }
                
                // Get box ID - for rich text, it might be stored as a data attribute
                let boxId = box.dataset.boxName || `Box ${index + 1}`;
                if (!isRichText && box.textContent.trim()) {
                    boxId = box.textContent.trim();
                }
                
                // Get background color and border style
                const backgroundColor = box.style.backgroundColor || null;
                const borderStyle = box.style.border || null;
                
                // Get QR code URL if this is a QR code box
                let qrCodeUrl = null;
                if (isQRCode) {
                    const input = box.querySelector('.box-qr-input');
                    if (input && input.value) {
                        qrCodeUrl = input.value;
                    }
                }
                
                return {
                    id: boxId,
                    box_id: box.dataset.boxId || null,
                    content: content,
                    content_type: isQRCode ? 'qr_code' : (isRichText ? 'rich_text' : 'text'),
                    position: {
                        left: Math.round(x), // Round to integers to avoid database issues
                        top: Math.round(y),
                        width: Math.round(parseFloat(box.style.width)),
                        height: Math.round(parseFloat(box.style.height))
                    },
                    background_color: backgroundColor,
                    border_style: borderStyle,
                    qr_code_url: qrCodeUrl
                };
            });
            
            // Collect marquee data
            const marquee = {
                text: document.getElementById('marqueeText').textContent,
                position: document.getElementById('marqueeContainer').style.top === '0px' ? 'top' : 'bottom'
            };
            
            // Prepare data for API
            const layoutData = {
                layout_id: currentLayoutId,
                layout_name: layoutName,
                template_id: getTemplateIdFromCode(currentTemplateCode),
                boxes: boxes,
                marquee: marquee
            };
            
            console.log('Sending data to server:', {
                layout_id: layoutData.layout_id,
                layout_name: layoutData.layout_name,
                template_id: layoutData.template_id,
                box_count: layoutData.boxes.length
            });
            
            // Convert to JSON and check size
            const jsonData = JSON.stringify(layoutData);
            console.log(`JSON data size: ${jsonData.length} bytes`);
            
            if (jsonData.length > 1000000) { // If over ~1MB
                showNotification('Error: Layout data is too large to save. Try simplifying content.', 'error');
                return;
            }
            
            // Send to server
            fetch('save_layout.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: jsonData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Server returned ${response.status}: ${response.statusText}`);
                }
                
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    return response.text().then(text => {
                        console.error('Received non-JSON response:', text);
                        throw new Error('Received non-JSON response from server');
                    });
                }
                
                return response.text().then(text => {
                    if (!text.trim()) {
                        throw new Error('Empty response from server');
                    }
                    
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Error parsing JSON:', e);
                        console.log('Raw response:', text);
                        throw new Error(`Invalid JSON response: ${e.message}`);
                    }
                });
            })
            .then(data => {
                if (data.success) {
                    currentLayoutId = data.layout_id;
                    hasUnsavedChanges = false;
                    updateSaveButtonState();
                    showNotification('Layout saved successfully!', 'success');
                    
                    // Reload layout selector to show the new/updated layout
                    loadLayout(currentLayoutId);
                } else {
                    showNotification('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Save error:', error);
                showNotification('Error saving layout: ' + error.message, 'error');
            });
        }
        
        // Helper function to get template ID from code
        function getTemplateIdFromCode(templateCode) {
            // Template ID mapping - would ideally come from server data
            const templateMap = {
                'template-grid-4': 1,
                'template-2col': 2,
                'template-2row': 3,
                'template-main-side': 4,
                'template-mosaic': 5
            };
            
            return templateMap[templateCode] || null;
        }
        
        // Function to show notification
        function showNotification(message, type = 'success') {
            const notification = document.getElementById('notification');
            const notificationText = document.getElementById('notificationText');
            const icon = notification.querySelector('i');
            
            notification.className = 'notification ' + type;
            notificationText.textContent = message;
            
            if (type === 'success') {
                icon.className = 'fas fa-check-circle';
            } else {
                icon.className = 'fas fa-exclamation-circle';
            }
            
            notification.classList.add('show');
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }
        
        // Update media upload functions to use the API
        function uploadImage() {
            document.getElementById('imageUpload').click();
        }
        
        function uploadVideo() {
            document.getElementById('videoUpload').click();
        }
        
        // Update the file upload handlers
        document.getElementById('imageUpload').addEventListener('change', function(e) {
            handleFileUpload(e, 'image');
        });
        
        document.getElementById('videoUpload').addEventListener('change', function(e) {
            handleFileUpload(e, 'video');
        });
        
        // Function to handle file uploads
        function handleFileUpload(e, type) {
            const file = e.target.files[0];
            if (!file || !selectedBox) return;
            
            const formData = new FormData();
            formData.append('file', file);
            formData.append('type', type);
            
            // Show loading state
            selectedBox.innerHTML = `<div style="display:flex;align-items:center;justify-content:center;height:100%">
                <i class="fas fa-spinner fa-spin" style="font-size:2em;color:#3498db;"></i>
            </div>`;
            
            fetch('upload_media.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Insert the HTML for image/video
                    selectedBox.innerHTML = data.html;
                    trackChange();
                    showNotification(data.message, 'success');
                } else {
                    // Show error
                    selectedBox.textContent = 'Error uploading file';
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                selectedBox.textContent = 'Error uploading file';
                showNotification('Error: ' + error.message, 'error');
            });
            
            // Reset the file input
            e.target.value = '';
        }
        
        // Track changes function
        function trackChange() {
            hasUnsavedChanges = true;
            updateSaveButtonState();
        }
        
        // Update save button state
        function updateSaveButtonState() {
            const saveBtn = document.querySelector('.save-changes');
            if (hasUnsavedChanges) {
                saveBtn.classList.add('unsaved');
                saveBtn.querySelector('span').textContent = 'Save Changes*';
            } else {
                saveBtn.classList.remove('unsaved');
                saveBtn.querySelector('span').textContent = 'Save Changes';
            }
        }
        
        // Add tracking to existing functions - when applyTemplate is called
        const originalApplyTemplate = applyTemplate;
        applyTemplate = function(templateClass) {
            originalApplyTemplate(templateClass);
            currentTemplateCode = templateClass;
            trackChange();
        };
        
        // Make addNewBox track changes
        const originalAddNewBox = addNewBox;
        addNewBox = function() {
            originalAddNewBox();
            trackChange();
        };
        
        // Make clearLayout track changes
        const originalClearLayout = clearLayout;
        clearLayout = function() {
            originalClearLayout();
            trackChange();
        };
        
        // Add event listeners to track changes
        document.addEventListener('DOMContentLoaded', function() {
            const layoutName = document.getElementById('layoutName');
            const marqueeText = document.getElementById('marqueeText');
            
            if (layoutName) layoutName.addEventListener('input', trackChange);
            if (marqueeText) marqueeText.addEventListener('input', trackChange);
        });
        
        // Add beforeunload event to warn about unsaved changes
        window.addEventListener('beforeunload', function(e) {
            if (hasUnsavedChanges) {
                const message = 'You have unsaved changes. Are you sure you want to leave?';
                e.returnValue = message;
                return message;
            }
        });
        
        // Load everything when DOM is ready
        window.addEventListener('DOMContentLoaded', initializeApp);
        
        // Add the missing createResizeHandles function
        function createResizeHandles(box) {
            const handles = [
                'top-left', 'top-right', 'bottom-left', 'bottom-right',
                'top', 'bottom', 'left', 'right'
            ];
            
            handles.forEach(pos => {
                const handle = document.createElement('div');
                handle.classList.add('resize-handle', pos);
                box.appendChild(handle);
            });
        }

        // Initialize interact.js functionality
        function initializeInteract() {
            interact('.box').draggable({
                modifiers: [
                    interact.modifiers.restrictRect({
                        restriction: 'parent',
                        endOnly: true
                    }),
                ],
                inertia: false,
                autoScroll: true,
                listeners: {
                    start(event) {
                        event.target.classList.add('dragging');
                        event.target.style.transition = 'none';
                        
                        // Select the box in the sidebar when dragging starts
                        if (selectedBoxForSidebar !== event.target) {
                            if (selectedBoxForSidebar) {
                                selectedBoxForSidebar.classList.remove('selected');
                            }
                            selectedBoxForSidebar = event.target;
                            event.target.classList.add('selected');
                            updateSelectedBoxInfo(event.target);
                        }
                    },
                    move(event) {
                        const target = event.target;
                        
                        // Get current position
                        let x = parseFloat(target.getAttribute('data-x')) || 0;
                        let y = parseFloat(target.getAttribute('data-y')) || 0;
                        
                        // Update position based on drag
                        x += event.dx;
                        y += event.dy;
                        
                        // Apply movement
                        updateElementPosition(target, x, y);
                        
                        // Save the position
                        target.setAttribute('data-x', x);
                        target.setAttribute('data-y', y);
                        
                        // Update sidebar info in real-time during drag
                        if (selectedBoxForSidebar === target) {
                            const boxPosition = document.getElementById('selectedBoxPosition');
                            if (boxPosition) {
                                boxPosition.textContent = `X: ${Math.round(x)}px, Y: ${Math.round(y)}px`;
                            }
                        }
                    },
                    end(event) {
                        const target = event.target;
                        target.classList.remove('dragging');
                        target.style.transition = 'all 0.3s';
                        
                        // Apply snapping if needed
                        const boxes = Array.from(container.children).filter(box => box !== target);
                        if (boxes.length > 0) {
                            applySnapping(target, boxes);
                        }
                        
                        // Update sidebar info after drag ends
                        if (selectedBoxForSidebar === target) {
                            updateSelectedBoxInfo(target);
                        }
                        
                        trackChange();
                    }
                }
            }).resizable({
                edges: { left: true, right: true, bottom: true, top: true },
                inertia: false,
                modifiers: [
                    interact.modifiers.restrictSize({
                        min: { width: 100, height: 100 }
                    })
                ],
                listeners: {
                    start(event) {
                        event.target.classList.add('resizing');
                        event.target.style.transition = 'none';
                        
                        // Store initial coordinates
                        if (!event.target.getAttribute('data-x')) {
                            const rect = event.target.getBoundingClientRect();
                            const containerRect = container.getBoundingClientRect();
                            const x = rect.left - containerRect.left;
                            const y = rect.top - containerRect.top;
                            event.target.setAttribute('data-x', x);
                            event.target.setAttribute('data-y', y);
                        }
                        
                        // Select the box in the sidebar when resizing starts
                        if (selectedBoxForSidebar !== event.target) {
                            if (selectedBoxForSidebar) {
                                selectedBoxForSidebar.classList.remove('selected');
                            }
                            selectedBoxForSidebar = event.target;
                            event.target.classList.add('selected');
                            updateSelectedBoxInfo(event.target);
                        }
                    },
                    move(event) {
                        const target = event.target;
                        
                        // Get current position and apply deltas
                        let x = parseFloat(target.getAttribute('data-x')) || 0;
                        let y = parseFloat(target.getAttribute('data-y')) || 0;
                        
                        // Update the element's position and size
                        x += event.deltaRect.left;
                        y += event.deltaRect.top;
                        
                        // Set the element's new dimensions
                        target.style.width = `${event.rect.width}px`;
                        target.style.height = `${event.rect.height}px`;
                        
                        // Apply movement
                        updateElementPosition(target, x, y);
                        
                        // Store the position
                        target.setAttribute('data-x', x);
                        target.setAttribute('data-y', y);
                        
                        // Update sidebar info in real-time during resize
                        if (selectedBoxForSidebar === target) {
                            const boxPosition = document.getElementById('selectedBoxPosition');
                            const boxSize = document.getElementById('selectedBoxSize');
                            if (boxPosition) {
                                boxPosition.textContent = `X: ${Math.round(x)}px, Y: ${Math.round(y)}px`;
                            }
                            if (boxSize) {
                                boxSize.textContent = `W: ${Math.round(event.rect.width)}px, H: ${Math.round(event.rect.height)}px`;
                            }
                        }
                    },
                    end(event) {
                        const target = event.target;
                        target.classList.remove('resizing');
                        target.style.transition = 'all 0.3s';
                        
                        // Apply snapping if needed
                        const boxes = Array.from(container.children).filter(box => box !== target);
                        if (boxes.length > 0) {
                            applySnapping(target, boxes);
                        }
                        
                        // Update sidebar info after resize ends
                        if (selectedBoxForSidebar === target) {
                            updateSelectedBoxInfo(target);
                        }
                        
                        trackChange();
                    }
                }
            });
        }
        
        // Helper function to update element position consistently
        function updateElementPosition(element, x, y) {
            // Get the container's dimensions
            const containerRect = container.getBoundingClientRect();
            const elementRect = element.getBoundingClientRect();
            
            // Ensure the element stays within the container bounds
            const maxX = containerRect.width - elementRect.width;
            const maxY = containerRect.height - elementRect.height;
            
            x = Math.max(0, Math.min(x, maxX));
            y = Math.max(0, Math.min(y, maxY));
            
            // Update the element's transform for smoother movement
            element.style.transform = `translate(${x}px, ${y}px)`;
            
            // We'll also update left/top for compatibility, but transform provides smoother animation
            element.style.left = '0px';
            element.style.top = '0px';
        }
        
        // Function to update selected box info in sidebar
        function updateSelectedBoxInfo(box) {
            const boxInfo = document.getElementById('selectedBoxInfo');
            const boxId = document.getElementById('selectedBoxId');
            const boxPosition = document.getElementById('selectedBoxPosition');
            const boxSize = document.getElementById('selectedBoxSize');
            const placeholder = document.getElementById('boxSettingsPlaceholder');
            
            if (!boxInfo || !boxId || !boxPosition || !boxSize || !placeholder) {
                return; // Elements don't exist yet
            }
            
            // Get box properties
            const rect = box.getBoundingClientRect();
            const x = parseFloat(box.getAttribute('data-x')) || 0;
            const y = parseFloat(box.getAttribute('data-y')) || 0;
            
            // Update sidebar info
            boxId.textContent = box.textContent || 'Box';
            boxPosition.textContent = `X: ${Math.round(x)}px, Y: ${Math.round(y)}px`;
            boxSize.textContent = `W: ${Math.round(rect.width)}px, H: ${Math.round(rect.height)}px`;
            
            // Show the info box and hide placeholder
            boxInfo.classList.add('active');
            placeholder.style.display = 'none';
        }
        
        // Apply snapping after drag/resize is complete
        function applySnapping(element, otherElements) {
            const elementRect = element.getBoundingClientRect();
            const elementX = parseFloat(element.getAttribute('data-x')) || 0;
            const elementY = parseFloat(element.getAttribute('data-y')) || 0;
            
            // Center points
            const centerX = elementRect.left + elementRect.width / 2;
            const centerY = elementRect.top + elementRect.height / 2;
            
            let bestSnap = null;
            let minDistance = SNAP_THRESHOLD;
            
            // Check for snapping against each other element
            otherElements.forEach(other => {
                const otherRect = other.getBoundingClientRect();
                
                // Check horizontal edge alignments
                const horizontalSnaps = [
                    { type: 'left-left', distance: Math.abs(elementRect.left - otherRect.left) },
                    { type: 'right-right', distance: Math.abs(elementRect.right - otherRect.right) },
                    { type: 'left-right', distance: Math.abs(elementRect.left - otherRect.right) },
                    { type: 'right-left', distance: Math.abs(elementRect.right - otherRect.left) },
                    { type: 'center', distance: Math.abs(centerX - (otherRect.left + otherRect.width / 2)) }
                ];
                
                // Check vertical edge alignments
                const verticalSnaps = [
                    { type: 'top-top', distance: Math.abs(elementRect.top - otherRect.top) },
                    { type: 'bottom-bottom', distance: Math.abs(elementRect.bottom - otherRect.bottom) },
                    { type: 'top-bottom', distance: Math.abs(elementRect.top - otherRect.bottom) },
                    { type: 'bottom-top', distance: Math.abs(elementRect.bottom - otherRect.top) },
                    { type: 'center', distance: Math.abs(centerY - (otherRect.top + otherRect.height / 2)) }
                ];
                
                // Find best horizontal snap
                const bestHorizontal = horizontalSnaps.reduce((best, current) => 
                    current.distance < best.distance ? current : best
                );
                
                // Find best vertical snap
                const bestVertical = verticalSnaps.reduce((best, current) => 
                    current.distance < best.distance ? current : best
                );
                
                // If we found a good snap, use it
                if (bestHorizontal.distance < minDistance || bestVertical.distance < minDistance) {
                    bestSnap = {
                        element: other,
                        horizontal: bestHorizontal.distance < minDistance ? bestHorizontal : null,
                        vertical: bestVertical.distance < minDistance ? bestVertical : null
                    };
                    minDistance = Math.min(bestHorizontal.distance, bestVertical.distance);
                }
            });
            
            // Apply the best snap if found
            if (bestSnap) {
                let newX = elementX;
                let newY = elementY;
                const otherRect = bestSnap.element.getBoundingClientRect();
                
                if (bestSnap.horizontal) {
                    switch (bestSnap.horizontal.type) {
                        case 'left-left':
                            newX = elementX + (otherRect.left - elementRect.left);
                            break;
                        case 'right-right':
                            newX = elementX + (otherRect.right - elementRect.right);
                            break;
                        case 'left-right':
                            newX = elementX + (otherRect.right - elementRect.left);
                            break;
                        case 'right-left':
                            newX = elementX + (otherRect.left - elementRect.right);
                            break;
                        case 'center':
                            newX = elementX + ((otherRect.left + otherRect.width / 2) - centerX);
                            break;
                    }
                }
                
                if (bestSnap.vertical) {
                    switch (bestSnap.vertical.type) {
                        case 'top-top':
                            newY = elementY + (otherRect.top - elementRect.top);
                            break;
                        case 'bottom-bottom':
                            newY = elementY + (otherRect.bottom - elementRect.bottom);
                            break;
                        case 'top-bottom':
                            newY = elementY + (otherRect.bottom - elementRect.top);
                            break;
                        case 'bottom-top':
                            newY = elementY + (otherRect.top - elementRect.bottom);
                            break;
                        case 'center':
                            newY = elementY + ((otherRect.top + otherRect.height / 2) - centerY);
                            break;
                    }
                }
                
                // Update the element position with the snapped coordinates
                updateElementPosition(element, newX, newY);
                element.setAttribute('data-x', newX);
                element.setAttribute('data-y', newY);
            }
        }

        // Initialize context menus
        function initializeContextMenus() {
            boxContextMenu = document.getElementById('boxContextMenu');
            marqueeContextMenu = document.getElementById('marqueeContextMenu');
            contentSubmenu = document.getElementById('contentSubmenu');
            mediaSubmenu = document.getElementById('mediaSubmenu');
            marqueePositionSubmenu = document.getElementById('marqueePositionSubmenu');
            
            // Add event listeners for context menus
            document.addEventListener('contextmenu', function(e) {
                // Close all menus first
                hideAllContextMenus();
                
                // Check if right-clicking on a box
                const box = e.target.closest('.box');
                if (box) {
                    e.preventDefault();
                    selectedBox = box;
                    
                    // Position and show box context menu
                    boxContextMenu.style.display = 'block';
                    boxContextMenu.style.left = `${e.pageX}px`;
                    boxContextMenu.style.top = `${e.pageY}px`;
                    
                    // Check if menu would go off screen
                    const menuRect = boxContextMenu.getBoundingClientRect();
                    const viewportHeight = window.innerHeight;
                    
                    // Adjust vertical position if needed
                    if (menuRect.bottom > viewportHeight) {
                        boxContextMenu.style.top = `${viewportHeight - menuRect.height}px`;
                    }
                    
                    return;
                }
                
                // Check if right-clicking on the marquee
                const marquee = e.target.closest('#marqueeContainer');
                if (marquee) {
                    e.preventDefault();
                    
                    // Position and show marquee context menu
                    marqueeContextMenu.style.display = 'block';
                    marqueeContextMenu.style.left = `${e.pageX}px`;
                    marqueeContextMenu.style.top = `${e.pageY}px`;
                    
                    // Check if menu would go off screen
                    const menuRect = marqueeContextMenu.getBoundingClientRect();
                    const viewportHeight = window.innerHeight;
                    
                    // Adjust vertical position if needed
                    if (menuRect.bottom > viewportHeight) {
                        marqueeContextMenu.style.top = `${viewportHeight - menuRect.height}px`;
                    }
                    
                    return;
                }
            });
            
            // Click outside to close menus
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.context-menu') && !e.target.closest('.subcontext-menu')) {
                    hideAllContextMenus();
                }
            });
            
            // Add escape key to close menus
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    hideAllContextMenus();
                }
            });
        }
        
        // Hide all context menus
        function hideAllContextMenus() {
            const menus = document.querySelectorAll('.context-menu, .subcontext-menu');
            menus.forEach(menu => {
                menu.style.display = 'none';
            });
        }
        
        // Show submenu functions
        function showSubmenu(type) {
            hideAllSubmenus();
            
            let submenu;
            switch(type) {
                case 'content':
                    submenu = contentSubmenu;
                    break;
                case 'media':
                    submenu = mediaSubmenu;
                    break;
                case 'colors':
                    submenu = document.getElementById('colorsSubmenu');
                    break;
                default:
                    return;
            }
            
            if (!submenu || !boxContextMenu) return;
            
            // Position submenu relative to parent menu
            const rect = boxContextMenu.getBoundingClientRect();
            
            submenu.style.display = 'block';
            submenu.style.left = `${rect.right}px`;
            submenu.style.top = `${rect.top}px`;
            
            // Check if submenu would go offscreen
            const submenuRect = submenu.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;
            
            // Adjust horizontal position if needed
            if (submenuRect.right > viewportWidth) {
                submenu.style.left = `${rect.left - submenuRect.width}px`;
            }
            
            // Adjust vertical position if needed
            if (submenuRect.bottom > viewportHeight) {
                const newTop = Math.max(0, viewportHeight - submenuRect.height);
                submenu.style.top = `${newTop}px`;
            }
        }
        
        // Hide all submenus
        function hideAllSubmenus() {
            const submenus = document.querySelectorAll('.subcontext-menu');
            submenus.forEach(submenu => {
                submenu.style.display = 'none';
            });
        }
        
        // Show marquee submenu
        function showMarqueeSubmenu(type) {
            hideAllSubmenus();
            
            if (!marqueePositionSubmenu || !marqueeContextMenu) return;
            
            // Position submenu relative to parent menu
            const rect = marqueeContextMenu.getBoundingClientRect();
            
            marqueePositionSubmenu.style.display = 'block';
            marqueePositionSubmenu.style.left = `${rect.right}px`;
            marqueePositionSubmenu.style.top = `${rect.top}px`;
            
            // Check if submenu would go offscreen
            const submenuRect = marqueePositionSubmenu.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            
            if (submenuRect.right > viewportWidth) {
                // Reposition to the left of the parent menu
                marqueePositionSubmenu.style.left = `${rect.left - submenuRect.width}px`;
            }
        }
        
        // Context menu action functions
        function editText() {
            if (!selectedBox) return;
            
            // Initialize Quill if not already initialized
            if (!quill) {
                quill = new Quill('#quillEditor', {
                    theme: 'snow',
                    modules: {
                        toolbar: [
                            [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            [{ 'color': [] }, { 'background': [] }],
                            [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                            [{ 'align': [] }],
                            ['blockquote', 'code-block'],
                            ['link', 'image'],
                            ['clean']
                        ]
                    }
                });
            }
            
            // Set the editor content to the current box content
            let content = selectedBox.innerHTML;
            quill.root.innerHTML = content;
            
            // Show the modal
            const modal = document.getElementById('richTextModal');
            modal.style.display = 'flex';
            
            hideAllContextMenus();
        }
        
        // Function to close the rich text editor
        function closeRichTextEditor() {
            const modal = document.getElementById('richTextModal');
            modal.style.display = 'none';
        }
        
        // Function to save text changes
        function saveTextChanges() {
            if (!selectedBox || !quill) return;
            
            // Get the HTML content from the editor
            const content = quill.root.innerHTML;
            
            // Update the box content
            selectedBox.innerHTML = content;
            
            // Detect if content has rich text formatting and apply appropriate class
            detectAndApplyRichTextClass(selectedBox, content);
            
            // Close the modal
            closeRichTextEditor();
            
            // Track change
            trackChange();
        }
        
        // Function to detect if content has rich text formatting and apply appropriate class
        function detectAndApplyRichTextClass(box, content) {
            // Check if content has HTML tags (excluding basic formatting)
            const hasRichText = /<(?!br\s*\/?)[a-z][\s\S]*>/i.test(content);
            
            if (hasRichText) {
                box.classList.add('has-rich-text');
            } else {
                box.classList.remove('has-rich-text');
            }
        }
        
        // Function to configure box content when creating or loading boxes
        function configureBoxContent(box, content, contentType) {
            if (content) {
                // If content type is qr_code, create QR code container
                if (contentType === 'qr_code') {
                    const qrContainer = document.createElement('div');
                    qrContainer.className = 'box-qr-container';
                    
                    // Create input field
                    const input = document.createElement('input');
                    input.type = 'text';
                    input.className = 'box-qr-input';
                    input.placeholder = 'Enter URL';
                    
                    // Create generate button
                    const generateBtn = document.createElement('button');
                    generateBtn.className = 'box-qr-generate';
                    generateBtn.innerHTML = '<i class="fas fa-qrcode"></i> Generate QR Code';
                    generateBtn.onclick = () => generateQRFromInput(input);
                    
                    // Create QR code container
                    const qrCodeDiv = document.createElement('div');
                    qrCodeDiv.id = 'qrCode';
                    
                    // Add elements to container
                    qrContainer.appendChild(input);
                    qrContainer.appendChild(generateBtn);
                    qrContainer.appendChild(qrCodeDiv);
                    
                    // Add to box
                    box.innerHTML = '';
                    box.appendChild(qrContainer);
                    
                    // Set box content type
                    box.dataset.contentType = 'qr_code';
                } else {
                    box.innerHTML = content;
                    
                    // Apply rich text class if needed
                    if (contentType === 'rich_text') {
                        box.classList.add('has-rich-text');
                    } else {
                        detectAndApplyRichTextClass(box, content);
                    }
                }
            }
        }
        
        function embedLink() {
            if (!selectedBox) return;
            
            const url = prompt('Enter URL to embed:', '');
            if (url !== null && url.trim() !== '') {
                selectedBox.innerHTML = `<iframe src="${url}" style="width:100%;height:100%;border:none;"></iframe>`;
                trackChange();
            }
            
            hideAllContextMenus();
        }
        
        function replaceBox(boxType) {
            if (!selectedBox) return;
            
            // Store current position and size
            const x = parseFloat(selectedBox.getAttribute('data-x')) || 0;
            const y = parseFloat(selectedBox.getAttribute('data-y')) || 0;
            const width = selectedBox.offsetWidth;
            const height = selectedBox.offsetHeight;
            
            // Create replacement box
            const newBox = document.createElement('div');
            newBox.classList.add('box');
            newBox.textContent = boxType;
            newBox.style.width = `${width}px`;
            newBox.style.height = `${height}px`;
            
            // Set position
            newBox.setAttribute('data-x', x);
            newBox.setAttribute('data-y', y);
            updateElementPosition(newBox, x, y);
            
            // Add resize handles
            createResizeHandles(newBox);
            
            // Replace the old box with the new one
            container.replaceChild(newBox, selectedBox);
            
            // Reset selection
            selectedBox = newBox;
            
            // Reinitialize interact
            initializeInteract();
            trackChange();
            
            hideAllContextMenus();
        }
        
        function deleteBox() {
            if (!selectedBox) return;
            
            if (confirm('Are you sure you want to delete this box?')) {
                selectedBox.remove();
                selectedBox = null;
                
                if (selectedBoxForSidebar === selectedBox) {
                    selectedBoxForSidebar = null;
                    hideSelectedBoxInfo();
                }
                
                updateAddButtonState();
                trackChange();
            }
            
            hideAllContextMenus();
        }
        
        // Marquee context menu functions
        function editMarqueeText() {
            const marqueeText = document.getElementById('marqueeText');
            if (!marqueeText) return;
            
            const text = prompt('Enter marquee text:', marqueeText.textContent);
            if (text !== null) {
                marqueeText.textContent = text;
                // Update speed after text change
                updateMarqueeSpeed();
                trackChange();
            }
            
            hideAllContextMenus();
        }
        
        function moveMarquee(position) {
            const marquee = document.getElementById('marqueeContainer');
            if (!marquee) return;
            
            // Reset positions
            marquee.style.top = 'auto';
            marquee.style.bottom = 'auto';
            
            // Set new position
            if (position === 'top') {
                marquee.style.top = '0';
            } else {
                marquee.style.bottom = '0';
            }
            
            trackChange();
            hideAllContextMenus();
        }

        function changeBoxColor(color) {
            if (!selectedBox) return;
            selectedBox.style.backgroundColor = color;
            hideAllContextMenus();
            trackChange();
        }

        function changeBorderStyle(style) {
            if (!selectedBox) return;
            selectedBox.style.border = style;
            hideAllContextMenus();
            trackChange();
        }

        function changeBorderColor(color) {
            if (!selectedBox) return;
            selectedBox.style.borderColor = color;
            hideAllContextMenus();
            trackChange();
        }

        // Function to update marquee speed
        function updateMarqueeSpeed() {
            const marqueeText = document.getElementById('marqueeText');
            if (!marqueeText) return;

            // Get the text width
            const textWidth = marqueeText.offsetWidth;
            const containerWidth = marqueeText.parentElement.offsetWidth;
            
            // Calculate base speed (20 seconds for 1000px)
            const baseSpeed = 20;
            const baseWidth = 1000;
            
            // Calculate speed based on text length
            // Longer text = faster speed, shorter text = slower speed
            const speed = (textWidth / baseWidth) * baseSpeed;
            
            // Set minimum and maximum speeds
            const minSpeed = 10;
            const maxSpeed = 40;
            
            // Apply the calculated speed with limits
            const finalSpeed = Math.min(Math.max(speed, minSpeed), maxSpeed);
            
            // Apply the animation
            marqueeText.style.animation = `scroll-left ${finalSpeed}s linear infinite`;
        }

        // Add to window resize event
        window.addEventListener('resize', updateMarqueeSpeed);

        // Update QR code functions
        function generateQRCode() {
            if (!selectedBox) return;
            
            // Create QR code container if it doesn't exist
            let qrContainer = selectedBox.querySelector('.box-qr-container');
            if (!qrContainer) {
                qrContainer = document.createElement('div');
                qrContainer.className = 'box-qr-container';
                
                // Create input field
                const input = document.createElement('input');
                input.type = 'text';
                input.className = 'box-qr-input';
                input.placeholder = 'Enter URL';
                
                // Create generate button
                const generateBtn = document.createElement('button');
                generateBtn.className = 'box-qr-generate';
                generateBtn.innerHTML = '<i class="fas fa-qrcode"></i> Generate QR Code';
                generateBtn.onclick = () => generateQRFromInput(input);
                
                // Create QR code container
                const qrCodeDiv = document.createElement('div');
                qrCodeDiv.id = 'qrCode';
                
                // Add elements to container
                qrContainer.appendChild(input);
                qrContainer.appendChild(generateBtn);
                qrContainer.appendChild(qrCodeDiv);
                
                // Add to box
                selectedBox.innerHTML = '';
                selectedBox.appendChild(qrContainer);
            }
            
            // Pre-fill URL if available
            const iframe = selectedBox.querySelector('iframe');
            if (iframe) {
                input.value = iframe.src;
            } else {
                const link = selectedBox.querySelector('a');
                if (link) {
                    input.value = link.href;
                }
            }
            
            hideAllContextMenus();
        }
        
        function generateQRFromInput(input) {
            const url = input.value.trim();
            
            if (!url) {
                showNotification('Please enter a valid URL', 'error');
                return;
            }
            
            // Validate URL format
            try {
                new URL(url);
            } catch (e) {
                showNotification('Please enter a valid URL', 'error');
                return;
            }
            
            // Generate QR code
            const qr = qrcode(0, 'M');
            qr.addData(url);
            qr.make();
            
            // Display QR code
            const qrCodeDiv = document.getElementById('qrCode');
            qrCodeDiv.innerHTML = qr.createImgTag(8);
            
            // Style the QR code image
            const qrImage = qrCodeDiv.querySelector('img');
            if (qrImage) {
                qrImage.className = 'box-qr-code';
            }
            
            // Save QR code to database
            saveQRCodeToDatabase(url);
        }
        
        function saveQRCodeToDatabase(url) {
            if (!selectedBox) return;
            
            const boxId = selectedBox.dataset.boxId;
            if (!boxId) {
                showNotification('Error: Box ID not found', 'error');
                return;
            }
            
            // Create FormData object
            const formData = new FormData();
            formData.append('box_id', boxId);
            formData.append('url', url);
            
            // Send to server
            fetch('save_qr_code.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('QR code saved successfully', 'success');
                    // Update box content type to indicate it has a QR code
                    selectedBox.dataset.contentType = 'qr_code';
                } else {
                    showNotification('Error saving QR code: ' + data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('Error saving QR code: ' + error.message, 'error');
            });
        }
        
        // Remove unused functions
        function closeQRModal() {}
        function downloadQRCode() {}
    </script>
</body>
</html>