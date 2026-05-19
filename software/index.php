<?php
/**
 * Software - View software inventory across all managed machines
 */
session_start();
require_once '../config.php';

$current_page = 'software';
$path_prefix = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Desk - Software</title>
    <link rel="stylesheet" href="../assets/css/inbox.css">
    <style>
        .software-container {
            display: flex;
            flex-direction: column;
            flex: 1;
            overflow: hidden;
            background-color: #fff;
        }

        .software-toolbar {
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            background-color: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .software-toolbar h3 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }

        .toolbar-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .search-box {
            width: 350px;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .search-box:focus {
            outline: none;
            border-color: #5c6bc0;
            box-shadow: 0 0 0 2px rgba(92, 107, 192, 0.15);
        }

        .software-count {
            font-size: 13px;
            color: #888;
            white-space: nowrap;
        }

        .filter-tabs {
            display: flex;
            gap: 0;
            padding: 0 20px;
            border-bottom: 1px solid #e0e0e0;
            background-color: #fff;
        }

        .filter-tab {
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 500;
            color: #666;
            cursor: pointer;
            border: none;
            background: none;
            border-bottom: 2px solid transparent;
            transition: color 0.15s, border-color 0.15s;
        }

        .filter-tab:hover {
            color: #333;
        }

        .filter-tab.active {
            color: #5c6bc0;
            border-bottom-color: #5c6bc0;
        }

        .filter-tab .tab-count {
            display: inline-block;
            background-color: #eee;
            color: #666;
            padding: 1px 7px;
            border-radius: 10px;
            font-size: 11px;
            margin-left: 6px;
        }

        .filter-tab.active .tab-count {
            background-color: #e8eaf6;
            color: #5c6bc0;
        }

        .software-table-container {
            flex: 1;
            overflow-y: auto;
        }

        .software-table {
            width: 100%;
            border-collapse: collapse;
        }

        .software-table thead th {
            position: sticky;
            top: 0;
            background-color: #f8f9fa;
            padding: 12px 20px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            color: #555;
            border-bottom: 2px solid #e0e0e0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            user-select: none;
            z-index: 1;
        }

        .software-table thead th:hover {
            background-color: #eee;
        }

        .software-table thead th.sort-active {
            color: #5c6bc0;
        }

        .software-table thead th .sort-icon {
            margin-left: 4px;
            font-size: 10px;
        }

        .software-table tbody tr.app-row {
            cursor: pointer;
            transition: background-color 0.15s;
        }

        .software-table tbody tr.app-row:hover {
            background-color: #f5f5f5;
        }

        .software-table tbody tr.app-row.expanded {
            background-color: #e8eaf6;
            border-left: 3px solid #5c6bc0;
        }

        .software-table tbody td {
            padding: 10px 20px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            color: #333;
        }

        .install-count-badge {
            display: inline-block;
            background-color: #e8eaf6;
            color: #3f51b5;
            padding: 2px 10px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 13px;
            min-width: 28px;
            text-align: center;
        }

        /* Modal overlay */
        .detail-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: flex-start;
            justify-content: center;
            padding: 60px 20px;
        }

        .detail-overlay.open {
            display: flex;
        }

        .detail-box {
            background: #fff;
            border-radius: 8px;
            width: 100%;
            max-width: 800px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }

        .detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid #e0e0e0;
            background: linear-gradient(135deg, #5c6bc0, #3f51b5);
            border-radius: 8px 8px 0 0;
            color: white;
        }

        .detail-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .detail-close {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            width: 32px;
            height: 32px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .detail-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .detail-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 24px;
            border-bottom: 1px solid #f0f0f0;
            background: #f8f9fa;
        }

        .detail-toolbar .machine-count {
            font-size: 13px;
            color: #666;
        }

        .export-btn {
            background: #5c6bc0;
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 4px;
            font-size: 13px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .export-btn:hover {
            background: #3f51b5;
        }

        .detail-body {
            flex: 1;
            overflow-y: auto;
            padding: 0;
        }

        .machine-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }

        .machine-table thead th {
            background-color: #f0f0f0;
            padding: 8px 15px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .machine-table tbody td {
            padding: 8px 15px;
            font-size: 13px;
            color: #333;
            border-bottom: 1px solid #eee;
        }

        .machine-table tbody tr:last-child td {
            border-bottom: none;
        }

        .machine-table tbody tr:hover {
            background-color: #f9f9f9;
        }

        .machine-hostname {
            font-family: 'Consolas', 'Courier New', monospace;
            font-weight: 500;
        }

        .detail-loading {
            padding: 20px;
            text-align: center;
            color: #888;
            font-size: 13px;
        }

        .loading-spinner {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px;
        }

        .spinner {
            width: 30px;
            height: 30px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #5c6bc0;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .empty-state {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px;
            color: #888;
            font-size: 14px;
        }

        /* ── Add Software button ── */
        .btn-add-sw {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            background-color: #5c6bc0;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s;
            white-space: nowrap;
        }
        .btn-add-sw:hover { background-color: #3f51b5; }

        /* ── Add Software Modal ── */
        .sw-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1100;
            align-items: center;
            justify-content: center;
        }
        .sw-modal.open { display: flex; }
        .sw-modal-box {
            background: #fff;
            border-radius: 8px;
            width: 560px;
            max-width: 95%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 8px 32px rgba(0,0,0,.22);
        }
        .sw-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 22px;
            background: linear-gradient(135deg, #5c6bc0, #3f51b5);
            border-radius: 8px 8px 0 0;
            color: #fff;
        }
        .sw-modal-header h3 { margin: 0; font-size: 15px; font-weight: 600; }
        .sw-modal-close {
            background: rgba(255,255,255,.2);
            border: none;
            color: #fff;
            font-size: 20px;
            cursor: pointer;
            width: 30px;
            height: 30px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sw-modal-close:hover { background: rgba(255,255,255,.35); }
        .sw-modal-body {
            padding: 20px 22px;
            overflow-y: auto;
            flex: 1;
        }
        .sw-modal-footer {
            padding: 14px 22px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .sw-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 18px;
        }
        .sw-form-grid .full { grid-column: 1 / -1; }
        .sw-form-group { display: flex; flex-direction: column; gap: 4px; }
        .sw-label {
            font-size: 12px;
            font-weight: 600;
            color: #555;
            text-transform: uppercase;
            letter-spacing: .3px;
        }
        .sw-input {
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
            box-sizing: border-box;
            width: 100%;
        }
        .sw-input:focus { outline: none; border-color: #5c6bc0; box-shadow: 0 0 0 2px rgba(92,107,192,.12); }
        .sw-input.invalid { border-color: #e53935; }
        .sw-section-title {
            font-size: 11px;
            font-weight: 700;
            color: #78909c;
            text-transform: uppercase;
            letter-spacing: .4px;
            margin-bottom: 2px;
        }
        .sw-error {
            background: #fff0f0;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 12px;
            display: none;
        }
        /* Hostname autocomplete */
        .sw-autocomplete-wrap { position: relative; }
        .sw-autocomplete-list {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            max-height: 180px;
            overflow-y: auto;
            z-index: 200;
            box-shadow: 0 4px 10px rgba(0,0,0,.1);
            display: none;
        }
        .sw-autocomplete-list.open { display: block; }
        .sw-ac-item {
            padding: 7px 10px;
            font-size: 13px;
            cursor: pointer;
            font-family: monospace;
            color: #333;
        }
        .sw-ac-item:hover, .sw-ac-item.focused { background: #e8eaf6; }
        .sw-ac-empty { padding: 8px 10px; font-size: 12px; color: #aaa; font-style: italic; }

        /* App name autocomplete — non-monospace, shows publisher sub-line */
        .sw-app-ac-wrap { position: relative; }
        .sw-app-ac-list {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            max-height: 220px;
            overflow-y: auto;
            z-index: 210;
            box-shadow: 0 4px 12px rgba(0,0,0,.12);
            display: none;
        }
        .sw-app-ac-list.open { display: block; }
        .sw-app-ac-item {
            padding: 8px 10px;
            cursor: pointer;
            border-bottom: 1px solid #f5f5f5;
        }
        .sw-app-ac-item:last-child { border-bottom: none; }
        .sw-app-ac-item:hover, .sw-app-ac-item.focused { background: #e8eaf6; }
        .sw-app-ac-name { font-size: 13px; color: #222; font-weight: 500; }
        .sw-app-ac-name strong { color: #3f51b5; font-weight: 700; }
        .sw-app-ac-pub  { font-size: 11px; color: #888; margin-top: 1px; }
        .sw-app-ac-new  {
            padding: 8px 10px;
            cursor: pointer;
            background: #f0f7ff;
            border-top: 1px solid #e0e8f5;
            font-size: 13px;
            color: #1565c0;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .sw-app-ac-new:hover { background: #dbeafe; }
        /* Auto-filled badge shown on publisher/version when auto-populated */
        .sw-autofill-hint {
            font-size: 10px;
            color: #43a047;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
            margin-left: 6px;
            opacity: 0;
            transition: opacity .3s;
        }
        .sw-autofill-hint.show { opacity: 1; }
        /* Buttons inside modal */
        .btn-sw-primary {
            padding: 7px 18px;
            background: #5c6bc0;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-sw-primary:hover { background: #3f51b5; }
        .btn-sw-primary:disabled { opacity: .5; cursor: not-allowed; }
        .btn-sw-cancel {
            padding: 7px 18px;
            background: #6c757d;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            cursor: pointer;
        }
        .btn-sw-cancel:hover { background: #5a6268; }
        /* Badge on detail modal for manual entries */
        .source-badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            margin-left: 6px;
            vertical-align: middle;
        }
        .source-manual { background: #fff3e0; color: #e65100; }
        .source-agent  { background: #e8f5e9; color: #2e7d32; }

        /* Delete button in detail table */
        .btn-del-install {
            padding: 3px 10px;
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-del-install:hover { background: #ffcdd2; }
        .machine-table .action-col { width: 64px; text-align: center; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-container software-container">
        <div class="software-toolbar">
            <h3>Software Inventory</h3>
            <div class="toolbar-right">
                <button class="btn-add-sw" onclick="openAddSwModal()">
                    <svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    Add Software Manually
                </button>
                <input type="text" class="search-box" id="softwareSearch"
                       placeholder="Search by application name or publisher..."
                       oninput="searchSoftware()">
                <span class="software-count" id="softwareCount"></span>
            </div>
        </div>
        <div class="filter-tabs">
            <button class="filter-tab active" data-filter="apps" onclick="switchTab('apps')">Applications <span class="tab-count" id="countApps">0</span></button>
            <button class="filter-tab" data-filter="components" onclick="switchTab('components')">Components <span class="tab-count" id="countComponents">0</span></button>
            <button class="filter-tab" data-filter="" onclick="switchTab('')">All <span class="tab-count" id="countAll">0</span></button>
        </div>
        <div class="software-table-container">
            <table class="software-table">
                <thead>
                    <tr>
                        <th onclick="sortBy('display_name')" id="thName">
                            Application Name <span class="sort-icon">&#9650;</span>
                        </th>
                        <th onclick="sortBy('publisher')" id="thPublisher">
                            Publisher <span class="sort-icon"></span>
                        </th>
                        <th onclick="sortBy('install_count')" id="thCount">
                            Installed On <span class="sort-icon"></span>
                        </th>
                    </tr>
                </thead>
                <tbody id="softwareTableBody">
                    <tr><td colspan="3">
                        <div class="loading-spinner"><div class="spinner"></div></div>
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Machine Detail Modal -->
    <div class="detail-overlay" id="detailOverlay" onclick="if(event.target===this)closeDetail()">
        <div class="detail-box">
            <div class="detail-header">
                <h3 id="modalTitle">Application</h3>
                <button class="detail-close" onclick="closeDetail()">&times;</button>
            </div>
            <div class="detail-toolbar" id="modalToolbar" style="display:none">
                <span class="machine-count" id="modalCount"></span>
                <button class="export-btn" onclick="exportCSV()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Export CSV
                </button>
            </div>
            <div class="detail-body" id="modalBody">
                <div class="detail-loading">Loading machines...</div>
            </div>
        </div>
    </div>

    <!-- Add Software Manually Modal -->
    <div class="sw-modal" id="addSwModal" onclick="if(event.target===this)closeAddSwModal()">
        <div class="sw-modal-box">
            <div class="sw-modal-header">
                <h3>Add Software Manually</h3>
                <button class="sw-modal-close" onclick="closeAddSwModal()">&times;</button>
            </div>
            <div class="sw-modal-body">
                <div class="sw-error" id="swError"></div>
                <div class="sw-form-grid">

                    <!-- Host -->
                    <div class="full">
                        <div class="sw-section-title" style="margin-bottom:6px;">Target Asset</div>
                    </div>
                    <div class="sw-form-group full">
                        <label class="sw-label">Hostname <span style="color:#e53935">*</span></label>
                        <div class="sw-autocomplete-wrap">
                            <input type="text" class="sw-input" id="sw_hostname_input"
                                   placeholder="Type to search hostname..."
                                   autocomplete="off"
                                   oninput="swHostSearch()"
                                   onfocus="swHostSearch()"
                                   onkeydown="swHostKeydown(event)">
                            <input type="hidden" id="sw_host_id">
                            <div class="sw-autocomplete-list" id="sw_ac_list"></div>
                        </div>
                    </div>

                    <!-- Application info -->
                    <div class="full">
                        <div class="sw-section-title" style="margin:10px 0 6px;">Application</div>
                    </div>
                    <div class="sw-form-group full">
                        <label class="sw-label">Application Name <span style="color:#e53935">*</span></label>
                        <div class="sw-app-ac-wrap">
                            <input type="text" class="sw-input" id="sw_display_name"
                                   placeholder="Search or type a new application name..."
                                   autocomplete="off"
                                   oninput="swAppSearch()"
                                   onfocus="swAppSearch()"
                                   onkeydown="swAppKeydown(event)">
                            <input type="hidden" id="sw_app_id">
                            <div class="sw-app-ac-list" id="sw_app_ac_list"></div>
                        </div>
                    </div>
                    <div class="sw-form-group full">
                        <label class="sw-label">
                            Publisher
                            <span class="sw-autofill-hint" id="sw_publisher_hint">auto-filled</span>
                        </label>
                        <input type="text" class="sw-input" id="sw_publisher"
                               placeholder="e.g. Microsoft Corporation" autocomplete="off">
                    </div>
                    <div class="sw-form-group">
                        <label class="sw-label">
                            Version
                            <span class="sw-autofill-hint" id="sw_version_hint">auto-filled</span>
                        </label>
                        <input type="text" class="sw-input" id="sw_display_version"
                               placeholder="e.g. 1.6.00.21421" autocomplete="off">
                    </div>
                    <div class="sw-form-group">
                        <label class="sw-label">Install Date</label>
                        <input type="date" class="sw-input" id="sw_install_date">
                    </div>
                    <div class="sw-form-group full" style="flex-direction:row;align-items:center;gap:8px;margin-top:2px;">
                        <input type="checkbox" id="sw_system_component" style="width:16px;height:16px;cursor:pointer;">
                        <label for="sw_system_component" style="font-size:13px;color:#555;cursor:pointer;">
                            Mark as System Component (Windows Component / Driver)
                        </label>
                    </div>
                </div>
            </div>
            <div class="sw-modal-footer">
                <button class="btn-sw-cancel" onclick="closeAddSwModal()">Cancel</button>
                <button class="btn-sw-primary" id="swSaveBtn" onclick="saveManualSoftware()">Save</button>
            </div>
        </div>
    </div>

    <script>
        const API_BASE = '../api/software/';
        let allApps = [];
        let filteredApps = [];
        let currentModalApp = null;
        let currentAppId    = null;
        let currentMachines = [];
        let searchTimeout = null;
        let sortColumn = 'display_name';
        let sortDirection = 'asc';
        let activeFilter = 'apps';

        document.addEventListener('DOMContentLoaded', function() {
            loadSoftware();
        });

        async function loadSoftware() {
            try {
                // Load all apps to get counts, then filter client-side
                const response = await fetch(API_BASE + 'get_apps.php');
                const data = await response.json();
                if (data.success) {
                    allApps = data.apps;
                    updateTabCounts();
                    applyFilters();
                } else {
                    document.getElementById('softwareTableBody').innerHTML =
                        '<tr><td colspan="3"><div class="empty-state">Error loading software: ' + escapeHtml(data.error) + '</div></td></tr>';
                }
            } catch (error) {
                console.error('Error loading software:', error);
                document.getElementById('softwareTableBody').innerHTML =
                    '<tr><td colspan="3"><div class="empty-state">Failed to load software data</div></td></tr>';
            }
        }

        function updateTabCounts() {
            const apps = allApps.filter(a => !parseInt(a.system_component));
            const components = allApps.filter(a => parseInt(a.system_component));
            document.getElementById('countApps').textContent = apps.length;
            document.getElementById('countComponents').textContent = components.length;
            document.getElementById('countAll').textContent = allApps.length;
        }

        function switchTab(filter) {
            activeFilter = filter;
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.classList.toggle('active', tab.dataset.filter === filter);
            });
            applyFilters();
        }

        function applyFilters() {
            // Apply tab filter
            let apps = allApps;
            if (activeFilter === 'apps') {
                apps = apps.filter(a => !parseInt(a.system_component));
            } else if (activeFilter === 'components') {
                apps = apps.filter(a => parseInt(a.system_component));
            }

            // Apply search filter
            const search = document.getElementById('softwareSearch').value.toLowerCase().trim();
            if (search !== '') {
                apps = apps.filter(app =>
                    (app.display_name || '').toLowerCase().includes(search) ||
                    (app.publisher || '').toLowerCase().includes(search)
                );
            }

            filteredApps = apps;
            applySortAndRender();
        }

        function searchSoftware() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 300);
        }

        function sortBy(column) {
            if (sortColumn === column) {
                sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                sortColumn = column;
                sortDirection = 'asc';
            }
            applySortAndRender();
        }

        function applySortAndRender() {
            filteredApps.sort((a, b) => {
                let valA, valB;
                if (sortColumn === 'install_count') {
                    valA = parseInt(a[sortColumn]) || 0;
                    valB = parseInt(b[sortColumn]) || 0;
                } else {
                    valA = (a[sortColumn] || '').toString().toLowerCase();
                    valB = (b[sortColumn] || '').toString().toLowerCase();
                }
                if (valA < valB) return sortDirection === 'asc' ? -1 : 1;
                if (valA > valB) return sortDirection === 'asc' ? 1 : -1;
                return 0;
            });
            renderTable();
            updateSortIndicators();
        }

        function renderTable() {
            const tbody = document.getElementById('softwareTableBody');
            const countEl = document.getElementById('softwareCount');

            const label = activeFilter === 'components' ? 'component' : 'application';
            countEl.textContent = filteredApps.length + ' ' + label + (filteredApps.length !== 1 ? 's' : '');

            if (filteredApps.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3"><div class="empty-state">No software found</div></td></tr>';
                return;
            }

            tbody.innerHTML = filteredApps.map(app => `
                <tr class="app-row" onclick="showDetail(${app.id}, '${escapeHtml(app.display_name).replace(/'/g, "\\'")}')">
                    <td>${escapeHtml(app.display_name)}</td>
                    <td>${escapeHtml(app.publisher || '\u2014')}</td>
                    <td><span class="install-count-badge">${app.install_count}</span></td>
                </tr>
            `).join('');
        }

        async function showDetail(appId, appName) {
            currentModalApp = appName;
            currentAppId    = appId;
            currentMachines = [];

            document.getElementById('modalTitle').textContent = appName;
            document.getElementById('modalToolbar').style.display = 'none';
            document.getElementById('modalBody').innerHTML = '<div class="detail-loading">Loading machines...</div>';
            document.getElementById('detailOverlay').classList.add('open');

            try {
                const response = await fetch(API_BASE + 'get_app_machines.php?app_id=' + appId);
                const data = await response.json();

                if (data.success && data.machines.length > 0) {
                    currentMachines = data.machines;
                    document.getElementById('modalCount').textContent =
                        'Installed on ' + data.machines.length + ' machine' + (data.machines.length !== 1 ? 's' : '');
                    document.getElementById('modalToolbar').style.display = 'flex';
                    document.getElementById('modalBody').innerHTML = `
                        <table class="machine-table">
                            <thead>
                                <tr>
                                    <th>Hostname</th>
                                    <th>Version</th>
                                    <th>Install Date</th>
                                    <th>Last Seen</th>
                                    <th>Source</th>
                                    <th class="action-col"></th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.machines.map(m => `
                                    <tr>
                                        <td class="machine-hostname">${escapeHtml(m.hostname)}</td>
                                        <td>${escapeHtml(m.display_version || '\u2014')}</td>
                                        <td>${escapeHtml(m.install_date || '\u2014')}</td>
                                        <td>${escapeHtml(m.last_seen || '\u2014')}</td>
                                        <td><span class="source-badge ${m.source === 'manual' ? 'source-manual' : 'source-agent'}">${escapeHtml(m.source || 'agent')}</span></td>
                                        <td class="action-col">
                                            <button class="btn-del-install"
                                                    onclick="deleteInstallation(${m.detail_id}, '${escapeHtml(m.hostname)}')"
                                                    title="Remove this installation record">
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    `;
                } else if (data.success) {
                    document.getElementById('modalBody').innerHTML =
                        '<div class="detail-loading">No machines found for this application</div>';
                } else {
                    document.getElementById('modalBody').innerHTML =
                        '<div class="detail-loading">Error loading machine data</div>';
                }
            } catch (error) {
                console.error('Error loading machines:', error);
                document.getElementById('modalBody').innerHTML =
                    '<div class="detail-loading">Failed to load machine data</div>';
            }
        }

        function closeDetail() {
            document.getElementById('detailOverlay').classList.remove('open');
        }

        async function deleteInstallation(detailId, hostname) {
            if (!confirm(`Remove "${hostname}" from this application?\n\nThis will delete the installation record. If the machine was detected by an agent, it may reappear on next sync.`)) return;

            try {
                const res  = await fetch(API_BASE + 'delete_software_detail.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ detail_id: detailId })
                });
                const data = await res.json();

                if (data.success) {
                    // Refresh the modal in-place (re-load machines for this app)
                    await showDetail(currentAppId, currentModalApp);
                    // Refresh the main software list (install count changes)
                    loadSoftware();
                } else {
                    alert('Error: ' + (data.error || 'Failed to delete record'));
                }
            } catch(e) {
                alert('Network error. Please try again.');
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeDetail();
        });

        function csvCell(text) {
            text = String(text);
            if (text.includes(',') || text.includes('"') || text.includes('\n')) {
                return '"' + text.replace(/"/g, '""') + '"';
            }
            return text;
        }

        function exportCSV() {
            if (!currentMachines.length) return;

            const rows = [['Hostname', 'Version', 'Install Date', 'Last Seen'].map(h => csvCell(h)).join(',')];

            currentMachines.forEach(m => {
                rows.push([
                    csvCell(m.hostname || ''),
                    csvCell(m.display_version || ''),
                    csvCell(m.install_date || ''),
                    csvCell(m.last_seen || '')
                ].join(','));
            });

            const csv = '\uFEFF' + rows.join('\r\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = (currentModalApp || 'software').replace(/[^a-zA-Z0-9 _-]/g, '') + ' - Machines.csv';
            a.click();
            URL.revokeObjectURL(url);
        }

        function updateSortIndicators() {
            const columns = {
                'display_name': 'thName',
                'publisher': 'thPublisher',
                'install_count': 'thCount'
            };

            Object.entries(columns).forEach(([col, id]) => {
                const th = document.getElementById(id);
                const icon = th.querySelector('.sort-icon');
                if (col === sortColumn) {
                    th.classList.add('sort-active');
                    icon.textContent = sortDirection === 'asc' ? '\u25B2' : '\u25BC';
                } else {
                    th.classList.remove('sort-active');
                    icon.textContent = '';
                }
            });
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        /* ═══════════════════════════════════════════════════
           ADD SOFTWARE MANUALLY
        ═══════════════════════════════════════════════════ */

        let swAcAssets    = [];   // cached asset list from last search
        let swAcFocusIdx  = -1;   // keyboard nav index
        let swAcTimer     = null;
        let swSelectedHostId = null;
        // App autocomplete state
        let swAppAcItems  = [];
        let swAppAcFocusIdx = -1;
        let swAppAcTimer  = null;
        let swSelectedAppId = null;

        function openAddSwModal() {
            // Reset form
            ['sw_hostname_input','sw_display_name','sw_publisher','sw_display_version'].forEach(id => {
                const el = document.getElementById(id);
                if (el) { el.value = ''; el.classList.remove('invalid'); }
            });
            document.getElementById('sw_host_id').value        = '';
            document.getElementById('sw_app_id').value         = '';
            document.getElementById('sw_install_date').value   = '';
            document.getElementById('sw_system_component').checked = false;
            document.getElementById('swError').style.display   = 'none';
            document.getElementById('swSaveBtn').disabled       = false;
            // Hide auto-fill hints
            document.getElementById('sw_publisher_hint').classList.remove('show');
            document.getElementById('sw_version_hint').classList.remove('show');
            swSelectedHostId = null;
            swSelectedAppId  = null;
            closeSwAcList();
            closeSwAppAcList();
            document.getElementById('addSwModal').classList.add('open');
            setTimeout(() => document.getElementById('sw_hostname_input').focus(), 80);
        }

        function closeAddSwModal() {
            document.getElementById('addSwModal').classList.remove('open');
            closeSwAcList();
            closeSwAppAcList();
        }

        /* ── Hostname autocomplete ── */
        async function swHostSearch() {
            const q = document.getElementById('sw_hostname_input').value.trim();
            swSelectedHostId = null;
            document.getElementById('sw_host_id').value = '';

            clearTimeout(swAcTimer);
            swAcTimer = setTimeout(async () => {
                try {
                    const res  = await fetch(`${API_BASE}search_assets.php?q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    if (data.success) {
                        swAcAssets   = data.assets;
                        swAcFocusIdx = -1;
                        renderSwAcList(q);
                    }
                } catch(e) { /* ignore */ }
            }, 200);
        }

        function renderSwAcList(q) {
            const list = document.getElementById('sw_ac_list');
            if (!swAcAssets.length) {
                list.innerHTML = '<div class="sw-ac-empty">No matching assets found</div>';
                list.classList.add('open');
                return;
            }
            const lq = q.toLowerCase();
            list.innerHTML = swAcAssets.map((a, i) => {
                const hn = escapeHtml(a.hostname);
                const bold = lq ? hn.replace(new RegExp(`(${lq.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`, 'gi'), '<strong>$1</strong>') : hn;
                return `<div class="sw-ac-item" data-id="${a.id}" data-hostname="${escapeHtml(a.hostname)}" onmousedown="swSelectAsset(${a.id},'${escapeHtml(a.hostname)}')" data-idx="${i}">${bold}</div>`;
            }).join('');
            list.classList.add('open');
        }

        function swSelectAsset(id, hostname) {
            swSelectedHostId = id;
            document.getElementById('sw_host_id').value       = id;
            document.getElementById('sw_hostname_input').value = hostname;
            document.getElementById('sw_hostname_input').classList.remove('invalid');
            closeSwAcList();
        }

        function closeSwAcList() {
            document.getElementById('sw_ac_list').classList.remove('open');
            swAcFocusIdx = -1;
        }

        function swHostKeydown(e) {
            const items = document.querySelectorAll('#sw_ac_list .sw-ac-item');
            if (!items.length) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                swAcFocusIdx = Math.min(swAcFocusIdx + 1, items.length - 1);
                items.forEach((el, i) => el.classList.toggle('focused', i === swAcFocusIdx));
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                swAcFocusIdx = Math.max(swAcFocusIdx - 1, 0);
                items.forEach((el, i) => el.classList.toggle('focused', i === swAcFocusIdx));
            } else if (e.key === 'Enter' && swAcFocusIdx >= 0) {
                e.preventDefault();
                const item = items[swAcFocusIdx];
                swSelectAsset(parseInt(item.dataset.id), item.dataset.hostname);
            } else if (e.key === 'Escape') {
                closeSwAcList();
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.sw-autocomplete-wrap')) closeSwAcList();
            if (!e.target.closest('.sw-app-ac-wrap'))       closeSwAppAcList();
        });

        /* ── App Name autocomplete ── */
        async function swAppSearch() {
            const q = document.getElementById('sw_display_name').value.trim();
            // When user types manually, clear the selected app id
            swSelectedAppId = null;
            document.getElementById('sw_app_id').value = '';
            // Clear auto-fill hints
            document.getElementById('sw_publisher_hint').classList.remove('show');
            document.getElementById('sw_version_hint').classList.remove('show');

            clearTimeout(swAppAcTimer);
            swAppAcTimer = setTimeout(async () => {
                try {
                    const res  = await fetch(`${API_BASE}search_apps.php?q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    if (data.success) {
                        swAppAcItems    = data.apps;
                        swAppAcFocusIdx = -1;
                        renderSwAppAcList(q);
                    }
                } catch(e) { /* ignore */ }
            }, 180);
        }

        function renderSwAppAcList(q) {
            const list = document.getElementById('sw_app_ac_list');
            const lq   = q.toLowerCase();

            let html = swAppAcItems.map((a, i) => {
                const rawName = escapeHtml(a.display_name);
                const boldName = lq
                    ? rawName.replace(new RegExp(`(${lq.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`, 'gi'), '<strong>$1</strong>')
                    : rawName;
                const pubText = a.publisher ? escapeHtml(a.publisher) : '<em style="color:#bbb">No publisher</em>';
                return `<div class="sw-app-ac-item"
                             data-id="${a.id}"
                             data-name="${rawName}"
                             data-publisher="${escapeHtml(a.publisher || '')}"
                             data-version="${escapeHtml(a.latest_version || '')}"
                             data-idx="${i}"
                             onmousedown="swSelectApp(${a.id},'${rawName.replace(/'/g,"\\'")}','${escapeHtml(a.publisher||'').replace(/'/g,"\\'")}','${escapeHtml(a.latest_version||'').replace(/'/g,"\\'")}')">
                    <div class="sw-app-ac-name">${boldName}</div>
                    <div class="sw-app-ac-pub">${pubText}${a.latest_version ? ' &nbsp;·&nbsp; v' + escapeHtml(a.latest_version) : ''}</div>
                </div>`;
            }).join('');

            // Always add "Add as new" option at the bottom if user has typed something
            if (q) {
                html += `<div class="sw-app-ac-new" onmousedown="swSelectNewApp('${escapeHtml(q).replace(/'/g,"\\'")}')">
                    <svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    Add "<strong>${escapeHtml(q)}</strong>" as new application
                </div>`;
            }

            if (!swAppAcItems.length && !q) {
                list.innerHTML = '<div class="sw-ac-empty">Type to search applications...</div>';
            } else {
                list.innerHTML = html || '<div class="sw-ac-empty">No matching applications</div>';
            }
            list.classList.add('open');
        }

        function swSelectApp(id, name, publisher, version) {
            swSelectedAppId = id;
            document.getElementById('sw_app_id').value      = id;
            document.getElementById('sw_display_name').value = name;
            document.getElementById('sw_display_name').classList.remove('invalid');

            // Auto-fill publisher
            if (publisher) {
                document.getElementById('sw_publisher').value = publisher;
                document.getElementById('sw_publisher_hint').classList.add('show');
                setTimeout(() => document.getElementById('sw_publisher_hint').classList.remove('show'), 2500);
            }
            // Auto-fill version
            if (version) {
                document.getElementById('sw_display_version').value = version;
                document.getElementById('sw_version_hint').classList.add('show');
                setTimeout(() => document.getElementById('sw_version_hint').classList.remove('show'), 2500);
            }
            closeSwAppAcList();
        }

        function swSelectNewApp(name) {
            // User wants to create a brand new app — just set name, clear app_id
            swSelectedAppId = null;
            document.getElementById('sw_app_id').value       = '';
            document.getElementById('sw_display_name').value  = name;
            document.getElementById('sw_display_name').classList.remove('invalid');
            // Clear publisher / version so user can fill fresh
            document.getElementById('sw_publisher').value     = '';
            document.getElementById('sw_display_version').value = '';
            document.getElementById('sw_publisher_hint').classList.remove('show');
            document.getElementById('sw_version_hint').classList.remove('show');
            closeSwAppAcList();
            document.getElementById('sw_publisher').focus();
        }

        function closeSwAppAcList() {
            document.getElementById('sw_app_ac_list').classList.remove('open');
            swAppAcFocusIdx = -1;
        }

        function swAppKeydown(e) {
            const items = document.querySelectorAll('#sw_app_ac_list .sw-app-ac-item');
            const newItem = document.querySelector('#sw_app_ac_list .sw-app-ac-new');
            const total   = items.length + (newItem ? 1 : 0);
            if (!total) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                swAppAcFocusIdx = Math.min(swAppAcFocusIdx + 1, total - 1);
                items.forEach((el, i) => el.classList.toggle('focused', i === swAppAcFocusIdx));
                if (newItem) newItem.classList.toggle('focused', swAppAcFocusIdx === items.length);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                swAppAcFocusIdx = Math.max(swAppAcFocusIdx - 1, 0);
                items.forEach((el, i) => el.classList.toggle('focused', i === swAppAcFocusIdx));
                if (newItem) newItem.classList.toggle('focused', swAppAcFocusIdx === items.length);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (swAppAcFocusIdx >= 0 && swAppAcFocusIdx < items.length) {
                    const item = items[swAppAcFocusIdx];
                    swSelectApp(
                        parseInt(item.dataset.id),
                        item.dataset.name,
                        item.dataset.publisher,
                        item.dataset.version
                    );
                } else if (swAppAcFocusIdx === items.length && newItem) {
                    const q = document.getElementById('sw_display_name').value.trim();
                    swSelectNewApp(q);
                }
            } else if (e.key === 'Escape') {
                closeSwAppAcList();
            }
        }

        /* ── Save ── */
        async function saveManualSoftware() {
            const hostnameInput = document.getElementById('sw_hostname_input');
            const nameInput     = document.getElementById('sw_display_name');
            const hostId        = document.getElementById('sw_host_id').value;
            const appId         = document.getElementById('sw_app_id').value;

            let valid = true;
            if (!hostId) {
                hostnameInput.classList.add('invalid');
                valid = false;
            } else {
                hostnameInput.classList.remove('invalid');
            }
            if (!nameInput.value.trim()) {
                nameInput.classList.add('invalid');
                valid = false;
            } else {
                nameInput.classList.remove('invalid');
            }
            if (!valid) {
                showSwError('Please fill in all required fields.');
                return;
            }

            document.getElementById('swSaveBtn').disabled = true;
            document.getElementById('swError').style.display = 'none';

            const payload = {
                host_id:          parseInt(hostId),
                app_id:           appId ? parseInt(appId) : null,   // pass existing app_id if selected
                display_name:     nameInput.value.trim(),
                publisher:        document.getElementById('sw_publisher').value.trim(),
                display_version:  document.getElementById('sw_display_version').value.trim(),
                install_date:     document.getElementById('sw_install_date').value,
                system_component: document.getElementById('sw_system_component').checked ? 1 : 0,
            };

            try {
                const res  = await fetch(API_BASE + 'create_software_manual.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();

                if (data.success) {
                    closeAddSwModal();
                    loadSoftware();   // Refresh the table
                } else {
                    showSwError(data.error || 'Failed to save software entry.');
                    document.getElementById('swSaveBtn').disabled = false;
                }
            } catch(err) {
                showSwError('Network error. Please try again.');
                document.getElementById('swSaveBtn').disabled = false;
            }
        }

        function showSwError(msg) {
            const el = document.getElementById('swError');
            el.textContent = msg;
            el.style.display = 'block';
        }
    </script>
</body>
</html>