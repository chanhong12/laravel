<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>YoPrint - CSV Upload</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 30px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
        }
        h2 {
            color: #333;
            margin-top: 40px;
            margin-bottom: 20px;
            font-size: 22px;
        }
        .upload-section {
            margin-bottom: 40px;
            padding: 30px;
            background: #f9f9f9;
            border-radius: 8px;
            border: 2px dashed #ddd;
            transition: all 0.3s;
        }
        .upload-section.drag-over {
            border-color: #007bff;
            background: #e7f3ff;
        }
        .drop-zone {
            text-align: center;
            padding: 40px 20px;
            cursor: pointer;
        }
        .drop-zone.dragging {
            opacity: 0.6;
        }
        .upload-icon {
            font-size: 48px;
            margin-bottom: 15px;
            color: #007bff;
        }
        .upload-text {
            font-size: 16px;
            color: #666;
            margin-bottom: 10px;
        }
        .upload-hint {
            font-size: 14px;
            color: #999;
        }
        .upload-button {
            display: inline-block;
            padding: 12px 24px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.2s;
            margin-top: 15px;
        }
        .upload-button:hover {
            background: #0056b3;
        }
        .upload-button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        #fileInput {
            display: none;
        }
        .file-info {
            margin-top: 15px;
            padding: 12px;
            background: white;
            border-radius: 4px;
            border-left: 3px solid #007bff;
        }
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #007bff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        .toast {
            padding: 15px 20px;
            margin-bottom: 10px;
            background: white;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            min-width: 300px;
            animation: slideIn 0.3s;
        }
        .toast.success {
            border-left: 4px solid #28a745;
        }
        .toast.error {
            border-left: 4px solid #dc3545;
        }
        .toast.info {
            border-left: 4px solid #17a2b8;
        }
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        .uploads-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .uploads-table th,
        .uploads-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .uploads-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            position: sticky;
            top: 0;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }
        .status-pending {
            background: #ffc107;
            color: #000;
        }
        .status-processing {
            background: #17a2b8;
            color: white;
        }
        .status-completed {
            background: #28a745;
            color: white;
        }
        .status-failed {
            background: #dc3545;
            color: white;
        }
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }
        .progress-fill {
            height: 100%;
            background: #007bff;
            transition: width 0.3s;
        }
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        .pagination button {
            padding: 8px 16px;
            border: 1px solid #ddd;
            background: white;
            cursor: pointer;
            border-radius: 4px;
        }
        .pagination button:hover:not(:disabled) {
            background: #f8f9fa;
        }
        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="toast-container" id="toastContainer"></div>
    
    <div class="container">
        <h1>📊 CSV File Upload</h1>
        
        <div class="upload-section" id="uploadSection">
            <div class="drop-zone" id="dropZone">
                <div class="upload-icon">📁</div>
                <div class="upload-text">Drag & drop your CSV file here</div>
                <div class="upload-hint">or</div>
                <button class="upload-button" id="uploadBtn">
                    <span id="uploadBtnText">Browse Files</span>
                </button>
                <input type="file" id="fileInput" accept=".csv,.txt">
            </div>
            <div class="file-info" id="fileInfo" style="display: none;"></div>
        </div>

        <h2>📋 Upload History</h2>
        <div id="tableContainer">
            <table class="uploads-table">
                <thead>
                    <tr>
                        <th>Filename</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th>Upload Time</th>
                        <th>Finished At</th>
                    </tr>
                </thead>
                <tbody id="uploadsTableBody">
                    <tr>
                        <td colspan="5" class="empty-state">
                            <div class="loading-spinner"></div> Loading...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="pagination" style="display: none;"></div>
    </div>

    <script>
        const API_BASE = '/api/file-uploads';
        let pollingInterval = null;
        let currentPage = 1;

        // CSRF Token setup
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        // Toast notification system
        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.textContent = message;
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideIn 0.3s reverse';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Drag and drop functionality
        const dropZone = document.getElementById('dropZone');
        const uploadSection = document.getElementById('uploadSection');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                uploadSection.classList.add('drag-over');
                dropZone.classList.add('dragging');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                uploadSection.classList.remove('drag-over');
                dropZone.classList.remove('dragging');
            }, false);
        });

        dropZone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                handleFile(files[0]);
            }
        }

        // File upload handling
        document.getElementById('uploadBtn').addEventListener('click', () => {
            document.getElementById('fileInput').click();
        });

        document.getElementById('fileInput').addEventListener('change', (e) => {
            if (e.target.files[0]) {
                handleFile(e.target.files[0]);
            }
        });

        async function handleFile(file) {
            // Validate file type
            if (!file.name.match(/\.(csv|txt)$/i)) {
                showToast('Please select a CSV or TXT file', 'error');
                return;
            }

            // Validate file size (10MB)
            if (file.size > 10 * 1024 * 1024) {
                showToast('File size must not exceed 10MB', 'error');
                return;
            }

            const fileInfo = document.getElementById('fileInfo');
            fileInfo.style.display = 'block';
            fileInfo.innerHTML = `
                <strong>Selected:</strong> ${file.name}<br>
                <small>Size: ${(file.size / 1024).toFixed(2)} KB</small>
            `;
            
            const formData = new FormData();
            formData.append('file', file);

            const btn = document.getElementById('uploadBtn');
            const btnText = document.getElementById('uploadBtnText');
            btn.disabled = true;
            btnText.innerHTML = '<span class="loading-spinner"></span>Uploading...';

            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    }
                });

                const data = await response.json();

                if (!response.ok) {
                    const errorMsg = data.message || data.error || 'Upload failed';
                    throw new Error(errorMsg);
                }

                showToast('File uploaded successfully! Processing...', 'success');
                fileInfo.innerHTML = '<strong>Upload successful!</strong> Processing in background...';
                document.getElementById('fileInput').value = '';
                
                // Refresh uploads list
                currentPage = 1;
                loadUploads();

            } catch (error) {
                console.error('Upload error:', error);
                showToast('Error: ' + error.message, 'error');
                fileInfo.style.display = 'none';
            } finally {
                btn.disabled = false;
                btnText.textContent = 'Browse Files';
            }
        }

        // Load uploads list with pagination
        async function loadUploads(page = 1) {
            try {
                const response = await fetch(`${API_BASE}?page=${page}&per_page=15`, {
                    headers: {
                        'Accept': 'application/json',
                    }
                });
                
                if (!response.ok) {
                    throw new Error('Failed to load uploads');
                }

                const result = await response.json();
                const uploads = result.data || [];
                const pagination = result.meta || {};
                
                const tbody = document.getElementById('uploadsTableBody');
                
                if (uploads.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="empty-state">No uploads yet. Upload your first CSV file to get started!</td></tr>';
                    document.getElementById('pagination').style.display = 'none';
                    return;
                }

                tbody.innerHTML = uploads.map(upload => {
                    const progress = upload.total_rows > 0 
                        ? Math.round((upload.processed_rows / upload.total_rows) * 100)
                        : 0;
                    
                    return `
                        <tr>
                            <td>${escapeHtml(upload.filename)}</td>
                            <td>
                                <span class="status-badge status-${upload.status}">
                                    ${upload.status === 'processing' ? '<span class="loading-spinner"></span>' : ''}
                                    ${upload.status}
                                </span>
                            </td>
                            <td>
                                ${upload.total_rows > 0 ? 
                                    `${upload.processed_rows} / ${upload.total_rows} rows (${progress}%)` : 
                                    'Initializing...'
                                }
                                ${upload.total_rows > 0 ? `
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: ${progress}%"></div>
                                    </div>
                                ` : ''}
                                ${upload.error_message ? 
                                    `<div style="color: red; font-size: 12px; margin-top: 5px;">${escapeHtml(upload.error_message)}</div>` : ''
                                }
                            </td>
                            <td>${formatDate(upload.created_at)}</td>
                            <td>${upload.finished_at ? formatDate(upload.finished_at) : '-'}</td>
                        </tr>
                    `;
                }).join('');

                // Handle pagination
                if (pagination.last_page > 1) {
                    renderPagination(pagination);
                    document.getElementById('pagination').style.display = 'flex';
                } else {
                    document.getElementById('pagination').style.display = 'none';
                }

                // Check if any uploads are still processing
                const hasProcessing = uploads.some(u => u.status === 'pending' || u.status === 'processing');
                if (hasProcessing) {
                    if (!pollingInterval) {
                        pollingInterval = setInterval(() => loadUploads(currentPage), 2000);
                    }
                } else {
                    if (pollingInterval) {
                        clearInterval(pollingInterval);
                        pollingInterval = null;
                    }
                }
            } catch (error) {
                console.error('Error loading uploads:', error);
                document.getElementById('uploadsTableBody').innerHTML = 
                    '<tr><td colspan="5" class="empty-state">Error loading uploads. Please refresh the page.</td></tr>';
            }
        }

        function renderPagination(pagination) {
            const paginationEl = document.getElementById('pagination');
            let html = '';
            
            html += `<button ${pagination.current_page === 1 ? 'disabled' : ''} onclick="goToPage(${pagination.current_page - 1})">Previous</button>`;
            
            for (let i = 1; i <= pagination.last_page; i++) {
                if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 1 && i <= pagination.current_page + 1)) {
                    html += `<button ${i === pagination.current_page ? 'disabled style="background:#007bff;color:white;"' : ''} onclick="goToPage(${i})">${i}</button>`;
                } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                    html += `<button disabled>...</button>`;
                }
            }
            
            html += `<button ${pagination.current_page === pagination.last_page ? 'disabled' : ''} onclick="goToPage(${pagination.current_page + 1})">Next</button>`;
            
            paginationEl.innerHTML = html;
        }

        function goToPage(page) {
            currentPage = page;
            loadUploads(page);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function formatDate(dateString) {
            return new Date(dateString).toLocaleString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Initial load
        loadUploads(1);
    </script>
</body>
</html>
