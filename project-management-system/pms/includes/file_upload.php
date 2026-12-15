<?php
/**
 * Enhanced File Upload Component
 * Drag and drop file upload with validation
 * 
 * Usage:
 * include __DIR__ . '/../includes/file_upload.php';
 * renderFileUpload('attachment', 'upload_file', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'zip'], 10);
 */

function renderFileUpload($inputName = 'attachment', $submitName = 'upload_file', $allowedTypes = [], $maxSizeMB = 10) {
    $allowedTypesStr = empty($allowedTypes) ? 'All files' : strtoupper(implode(', ', $allowedTypes));
    $allowedTypesJson = json_encode($allowedTypes);
    $inputId = 'fileInput_' . md5($inputName);
    $dropzoneId = 'dropzone_' . md5($inputName);
    $previewId = 'preview_' . md5($inputName);
    $uploadBtnId = 'uploadBtn_' . md5($inputName);
    ?>
    
    <form method="POST" enctype="multipart/form-data" id="uploadForm_<?= $inputId ?>">
        <div class="file-dropzone" id="<?= $dropzoneId ?>">
            <div class="dropzone-content">
                <div class="dropzone-icon">📁</div>
                <div class="dropzone-text">Drag & drop files here</div>
                <div class="dropzone-or">or</div>
                <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('<?= $inputId ?>').click()">
                    Browse Files
                </button>
                <div class="dropzone-info"><?= $allowedTypesStr ?> — max <?= $maxSizeMB ?>MB</div>
            </div>
            <div class="dropzone-active">
                <div class="dropzone-icon">⬇️</div>
                <div class="dropzone-text">Drop files to upload</div>
            </div>
        </div>
        
        <input type="file" 
               id="<?= $inputId ?>" 
               name="<?= $inputName ?>" 
               style="display:none;"
               accept="<?= !empty($allowedTypes) ? '.' . implode(',.', $allowedTypes) : '*' ?>">
        
        <div id="<?= $previewId ?>" class="file-preview"></div>
        
        <button type="submit" 
                name="<?= $submitName ?>" 
                id="<?= $uploadBtnId ?>"
                class="btn btn-primary btn-lg" 
                style="display:none; width:100%; justify-content:center; margin-top:12px;">
            ⬆️ Upload File
        </button>
    </form>
    
    <style>
    .file-dropzone {
        position: relative;
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 32px 20px;
        text-align: center;
        transition: all 0.3s ease;
        background: #f8fafc;
        cursor: pointer;
    }
    
    .file-dropzone:hover {
        border-color: #3b82f6;
        background: #eff6ff;
    }
    
    .file-dropzone.dragover {
        border-color: #3b82f6;
        background: #dbeafe;
        transform: scale(1.02);
    }
    
    .dropzone-content {
        display: block;
    }
    
    .dropzone-active {
        display: none;
    }
    
    .file-dropzone.dragover .dropzone-content {
        display: none;
    }
    
    .file-dropzone.dragover .dropzone-active {
        display: block;
    }
    
    .dropzone-icon {
        font-size: 48px;
        margin-bottom: 12px;
        line-height: 1;
    }
    
    .dropzone-text {
        font-size: 16px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 8px;
    }
    
    .dropzone-or {
        font-size: 13px;
        color: #94a3b8;
        margin: 12px 0;
    }
    
    .dropzone-info {
        font-size: 12px;
        color: #64748b;
        margin-top: 12px;
    }
    
    .file-preview {
        margin-top: 16px;
    }
    
    .file-preview-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 8px;
    }
    
    .file-preview-icon {
        font-size: 32px;
        flex-shrink: 0;
    }
    
    .file-preview-info {
        flex: 1;
        min-width: 0;
    }
    
    .file-preview-name {
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .file-preview-size {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
    }
    
    .file-preview-remove {
        flex-shrink: 0;
        background: #fee2e2;
        color: #dc2626;
        border: none;
        padding: 6px 10px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.2s;
    }
    
    .file-preview-remove:hover {
        background: #fecaca;
    }
    
    .file-error {
        background: #fee2e2;
        border-color: #fecaca;
        color: #dc2626;
        padding: 12px;
        border-radius: 8px;
        font-size: 13px;
        margin-top: 12px;
        text-align: center;
    }
    </style>
    
    <script>
    (function() {
        const dropzone = document.getElementById('<?= $dropzoneId ?>');
        const fileInput = document.getElementById('<?= $inputId ?>');
        const preview = document.getElementById('<?= $previewId ?>');
        const uploadBtn = document.getElementById('<?= $uploadBtnId ?>');
        const allowedTypes = <?= $allowedTypesJson ?>;
        const maxSize = <?= $maxSizeMB ?> * 1024 * 1024; // Convert to bytes
        
        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        // Highlight drop zone when dragging over it
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, () => {
                dropzone.classList.add('dragover');
            }, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, () => {
                dropzone.classList.remove('dragover');
            }, false);
        });
        
        // Handle dropped files
        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFile(files[0]);
            }
        }, false);
        
        // Handle file input change
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFile(e.target.files[0]);
            }
        });
        
        function handleFile(file) {
            // Validate file type
            if (allowedTypes.length > 0) {
                const ext = file.name.split('.').pop().toLowerCase();
                if (!allowedTypes.includes(ext)) {
                    showError('File type not allowed. Allowed: ' + allowedTypes.join(', ').toUpperCase());
                    return;
                }
            }
            
            // Validate file size
            if (file.size > maxSize) {
                showError('File too large. Maximum size: <?= $maxSizeMB ?>MB');
                return;
            }
            
            // Show preview
            showPreview(file);
            uploadBtn.style.display = 'block';
        }
        
        function showPreview(file) {
            const icon = getFileIcon(file.name);
            const size = formatFileSize(file.size);
            
            preview.innerHTML = `
                <div class="file-preview-item">
                    <div class="file-preview-icon">${icon}</div>
                    <div class="file-preview-info">
                        <div class="file-preview-name">${escapeHtml(file.name)}</div>
                        <div class="file-preview-size">${size}</div>
                    </div>
                    <button type="button" class="file-preview-remove" onclick="clearFileUpload()">✕ Remove</button>
                </div>
            `;
        }
        
        function showError(message) {
            preview.innerHTML = `<div class="file-error">⚠️ ${message}</div>`;
            uploadBtn.style.display = 'none';
            fileInput.value = '';
        }
        
        window.clearFileUpload = function() {
            fileInput.value = '';
            preview.innerHTML = '';
            uploadBtn.style.display = 'none';
        };
        
        function getFileIcon(filename) {
            const ext = filename.split('.').pop().toLowerCase();
            const icons = {
                'pdf': '📕',
                'doc': '📘', 'docx': '📘',
                'xls': '📗', 'xlsx': '📗',
                'ppt': '📙', 'pptx': '📙',
                'zip': '📦', 'rar': '📦', '7z': '📦',
                'jpg': '🖼️', 'jpeg': '🖼️', 'png': '🖼️', 'gif': '🖼️',
                'mp4': '🎬', 'avi': '🎬', 'mov': '🎬',
                'mp3': '🎵', 'wav': '🎵',
                'txt': '📄', 'csv': '📄'
            };
            return icons[ext] || '📄';
        }
        
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    })();
    </script>
    <?php
}
?>
