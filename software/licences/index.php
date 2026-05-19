<?php
/**
 * Software Licences - Manage software licence records
 */
session_start();
require_once '../../config.php';

$current_page = 'licences';
$path_prefix = '../../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Desk - Software Licences</title>
    <link rel="stylesheet" href="../../assets/css/inbox.css">
    <style>
        .licence-container {
            display: flex;
            flex-direction: column;
            flex: 1;
            overflow: hidden;
            background-color: #fff;
        }

        .licence-toolbar {
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            background-color: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .licence-toolbar h3 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }

        .toolbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-box {
            width: 300px;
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

        .licence-count {
            font-size: 13px;
            color: #888;
            white-space: nowrap;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.15s;
        }

        .btn-primary {
            background: #5c6bc0;
            color: #fff;
        }

        .btn-primary:hover {
            background: #3f51b5;
        }

        .btn-secondary {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #eee;
        }

        .btn-danger {
            background: #dc3545;
            color: #fff;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-export {
            background: #5c6bc0;
            color: white;
            font-size: 13px;
            padding: 8px 14px;
        }

        .btn-export:hover {
            background: #3f51b5;
        }

        .licence-table-container {
            flex: 1;
            overflow-y: auto;
        }

        .licence-table {
            width: 100%;
            border-collapse: collapse;
        }

        .licence-table thead th {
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

        .licence-table thead th:hover {
            background-color: #eee;
        }

        .licence-table thead th.sort-active {
            color: #5c6bc0;
        }

        .licence-table thead th .sort-icon {
            margin-left: 4px;
            font-size: 10px;
        }

        .licence-table tbody tr {
            cursor: pointer;
            transition: background-color 0.15s;
        }

        .licence-table tbody tr:hover {
            background-color: #f5f5f5;
        }

        .licence-table tbody td {
            padding: 10px 20px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            color: #333;
        }

        .type-badge {
            display: inline-block;
            background-color: #e8eaf6;
            color: #3f51b5;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-active {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-expired {
            display: inline-block;
            background: #f5f5f5;
            color: #999;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-cancelled {
            display: inline-block;
            background: #fce4ec;
            color: #c62828;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .renewal-overdue {
            color: #dc3545;
            font-weight: 600;
        }

        .renewal-warning {
            color: #f57c00;
            font-weight: 600;
        }

        .renewal-ok {
            color: #2e7d32;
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
            max-width: 650px;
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

        .detail-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px 24px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-row {
            display: flex;
            gap: 16px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #333;
            margin-bottom: 6px;
        }

        .form-input,
        .form-textarea {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
            font-family: inherit;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #5c6bc0;
            box-shadow: 0 0 0 2px rgba(92, 107, 192, 0.15);
        }

        .form-textarea {
            resize: vertical;
            min-height: 70px;
        }

        .modal-footer {
            padding: 15px 24px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
            border-radius: 0 0 8px 8px;
        }

        .modal-footer-right {
            display: flex;
            gap: 10px;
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
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px;
            color: #888;
            font-size: 14px;
            gap: 12px;
        }

        .empty-state svg {
            color: #ccc;
        }

        .publisher-text {
            font-size: 12px;
            color: #888;
        }

        .cost-text {
            font-weight: 500;
        }

        /* ── Qty usage bar ── */
        .qty-cell { white-space: nowrap; }
        .qty-bar-wrap {
            height: 5px;
            background: #e0e0e0;
            border-radius: 3px;
            margin-top: 4px;
            width: 80px;
        }
        .qty-bar-fill {
            height: 100%;
            border-radius: 3px;
            transition: width .4s;
        }
        .qty-bar-fill.ok      { background: #43a047; }
        .qty-bar-fill.warn    { background: #fb8c00; }
        .qty-bar-fill.full    { background: #e53935; }
        .qty-text { font-size: 12px; color: #555; }
        .qty-unlimited { font-size: 12px; color: #aaa; font-style: italic; }

        /* ── Hostname manage button ── */
        .btn-hosts {
            padding: 4px 10px;
            background: #e8eaf6;
            color: #3f51b5;
            border: 1px solid #c5cae9;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-hosts:hover { background: #c5cae9; }

        /* ── Hostname management modal ── */
        .hm-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1200;
            align-items: center;
            justify-content: center;
        }
        .hm-overlay.open { display: flex; }
        .hm-box {
            background: #fff;
            border-radius: 8px;
            width: 720px;
            max-width: 96%;
            max-height: 88vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 8px 40px rgba(0,0,0,.22);
        }
        .hm-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 18px 22px 14px;
            background: linear-gradient(135deg, #5c6bc0, #3f51b5);
            border-radius: 8px 8px 0 0;
            color: #fff;
        }
        .hm-header-left h3 { margin: 0 0 2px; font-size: 15px; font-weight: 600; }
        .hm-header-left .hm-subtitle { font-size: 12px; opacity: .8; }
        .hm-close {
            background: rgba(255,255,255,.2);
            border: none;
            color: #fff;
            font-size: 20px;
            cursor: pointer;
            width: 30px; height: 30px;
            border-radius: 4px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .hm-close:hover { background: rgba(255,255,255,.35); }

        /* Quota banner */
        .hm-quota-bar {
            padding: 10px 22px;
            background: #f8f9fa;
            border-bottom: 1px solid #e8e8e8;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .hm-quota-label { font-size: 12px; color: #555; font-weight: 600; }
        .hm-quota-track {
            flex: 1;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
        }
        .hm-quota-fill {
            height: 100%;
            border-radius: 4px;
            transition: width .4s;
        }
        .hm-quota-fill.ok   { background: #43a047; }
        .hm-quota-fill.warn { background: #fb8c00; }
        .hm-quota-fill.full { background: #e53935; }
        .hm-quota-text {
            font-size: 13px;
            font-weight: 700;
            min-width: 60px;
            text-align: right;
        }
        .hm-quota-text.ok   { color: #43a047; }
        .hm-quota-text.warn { color: #fb8c00; }
        .hm-quota-text.full { color: #e53935; }

        /* Add hostname row */
        .hm-add-row {
            display: flex;
            gap: 8px;
            padding: 10px 22px;
            border-bottom: 1px solid #eee;
            background: #fafafa;
            align-items: flex-start;
        }
        .hm-ac-wrap { position: relative; flex: 1; }
        .hm-ac-input {
            width: 100%;
            padding: 7px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
            box-sizing: border-box;
            font-family: monospace;
        }
        .hm-ac-input:focus { outline: none; border-color: #5c6bc0; box-shadow: 0 0 0 2px rgba(92,107,192,.12); }
        .hm-ac-input.invalid { border-color: #e53935; }
        .hm-ac-list {
            position: absolute;
            top: 100%;
            left: 0; right: 0;
            background: #fff;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            max-height: 160px;
            overflow-y: auto;
            z-index: 300;
            box-shadow: 0 4px 10px rgba(0,0,0,.1);
            display: none;
        }
        .hm-ac-list.open { display: block; }
        .hm-ac-item {
            padding: 6px 10px;
            font-size: 13px;
            font-family: monospace;
            cursor: pointer;
        }
        .hm-ac-item:hover, .hm-ac-item.focused { background: #e8eaf6; }
        .hm-ac-empty { padding: 8px 10px; font-size: 12px; color: #aaa; font-style: italic; }
        .btn-hm-add {
            padding: 7px 16px;
            background: #43a047;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-hm-add:hover { background: #2e7d32; }
        .btn-hm-add:disabled { opacity: .5; cursor: not-allowed; }
        .hm-add-err {
            font-size: 12px;
            color: #e53935;
            margin-top: 4px;
            display: none;
        }

        /* Hostname table */
        .hm-body { flex: 1; overflow-y: auto; }
        .hm-table {
            width: 100%;
            border-collapse: collapse;
        }
        .hm-table thead th {
            position: sticky; top: 0;
            background: #f0f0f0;
            padding: 8px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: #555;
            text-transform: uppercase;
            letter-spacing: .3px;
            border-bottom: 2px solid #ddd;
        }
        .hm-table tbody td {
            padding: 8px 16px;
            font-size: 13px;
            color: #333;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
        }
        .hm-table tbody tr:hover { background: #fafafa; }
        .hm-hostname-cell { font-family: monospace; font-weight: 500; }
        .hm-source-badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .hm-source-manual { background: #fff3e0; color: #e65100; }
        .hm-source-agent  { background: #e8f5e9; color: #2e7d32; }
        .btn-hm-remove {
            padding: 3px 10px;
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-hm-remove:hover { background: #ffcdd2; }
        .hm-empty {
            padding: 40px;
            text-align: center;
            color: #aaa;
            font-size: 13px;
        }
        .hm-loading { padding: 30px; text-align: center; color: #aaa; font-size: 13px; }
        .hm-footer {
            padding: 12px 22px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
        }
        .btn-hm-close {
            padding: 7px 18px;
            background: #6c757d;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            cursor: pointer;
        }
        .btn-hm-close:hover { background: #5a6268; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="main-container licence-container">
        <div class="licence-toolbar">
            <h3>Software Licences</h3>
            <div class="toolbar-right">
                <input type="text" class="search-box" id="licenceSearch"
                       placeholder="Search licences..." autocomplete="off"
                       oninput="searchLicences()">
                <span class="licence-count" id="licenceCount"></span>
                <button class="btn btn-export" onclick="exportLicencesCSV()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Export CSV
                </button>
                <button class="btn btn-primary" onclick="openLicenceModal()">+ Add Licence</button>
            </div>
        </div>
        <div class="licence-table-container">
            <table class="licence-table">
                <thead>
                    <tr>
                        <th onclick="sortBy('app_name')" id="thApp">
                            Application <span class="sort-icon">&#9650;</span>
                        </th>
                        <th onclick="sortBy('licence_type')" id="thType">
                            Type <span class="sort-icon"></span>
                        </th>
                        <th onclick="sortBy('quantity')" id="thQty">
                            Qty <span class="sort-icon"></span>
                        </th>
                        <th id="thUsed">Used / Quota</th>
                        <th onclick="sortBy('renewal_date')" id="thRenewal">
                            Renewal Date <span class="sort-icon"></span>
                        </th>
                        <th onclick="sortBy('status')" id="thStatus">
                            Status <span class="sort-icon"></span>
                        </th>
                        <th onclick="sortBy('cost')" id="thCost">
                            Cost <span class="sort-icon"></span>
                        </th>
                        <th>Hostnames</th>
                    </tr>
                </thead>
                <tbody id="licenceTableBody">
                    <tr><td colspan="8">
                        <div class="loading-spinner"><div class="spinner"></div></div>
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Hostname Management Modal -->
    <div class="hm-overlay" id="hmOverlay" onclick="if(event.target===this)closeHmModal()">
        <div class="hm-box">
            <div class="hm-header">
                <div class="hm-header-left">
                    <h3 id="hmTitle">Manage Hostnames</h3>
                    <div class="hm-subtitle" id="hmSubtitle"></div>
                </div>
                <button class="hm-close" onclick="closeHmModal()">&times;</button>
            </div>

            <!-- Quota progress bar -->
            <div class="hm-quota-bar" id="hmQuotaBar" style="display:none">
                <span class="hm-quota-label">Licence Usage</span>
                <div class="hm-quota-track">
                    <div class="hm-quota-fill" id="hmQuotaFill" style="width:0%"></div>
                </div>
                <span class="hm-quota-text" id="hmQuotaText"></span>
            </div>

            <!-- Add hostname row -->
            <div class="hm-add-row">
                <div style="flex:1;">
                    <div class="hm-ac-wrap">
                        <input type="text" class="hm-ac-input" id="hmHostInput"
                               placeholder="Type hostname to search..."
                               autocomplete="off"
                               oninput="hmAcSearch()"
                               onfocus="hmAcSearch()"
                               onkeydown="hmAcKeydown(event)">
                        <input type="hidden" id="hmHostId">
                        <div class="hm-ac-list" id="hmAcList"></div>
                    </div>
                    <div class="hm-add-err" id="hmAddErr"></div>
                </div>
                <button class="btn-hm-add" id="hmAddBtn" onclick="hmAddHostname()">+ Add Hostname</button>
            </div>

            <!-- Hostname list -->
            <div class="hm-body">
                <div class="hm-loading" id="hmLoading">Loading...</div>
                <table class="hm-table" id="hmTable" style="display:none">
                    <thead>
                        <tr>
                            <th>Hostname</th>
                            <th>Version</th>
                            <th>Install Date</th>
                            <th>Last Seen</th>
                            <th>Source</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="hmTableBody"></tbody>
                </table>
                <div class="hm-empty" id="hmEmpty" style="display:none">No hostnames assigned to this licence yet.</div>
            </div>

            <div class="hm-footer">
                <button class="btn-hm-close" onclick="closeHmModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Add/Edit Licence Modal -->
    <div class="detail-overlay" id="licenceOverlay" onclick="if(event.target===this)closeLicenceModal()">
        <div class="detail-box">
            <div class="detail-header">
                <h3 id="licenceModalTitle">Add Licence</h3>
                <button class="detail-close" onclick="closeLicenceModal()">&times;</button>
            </div>
            <div class="detail-body">
                <input type="hidden" id="licenceId" value="">

                <div class="form-group">
                    <label class="form-label">Application *</label>
                    <select class="form-input" id="licenceAppId">
                        <option value="">-- Select application --</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Licence Type *</label>
                        <select class="form-input" id="licenceType">
                            <option value="">-- Select type --</option>
                            <option value="Per User">Per User</option>
                            <option value="Per Device">Per Device</option>
                            <option value="Site">Site</option>
                            <option value="Concurrent">Concurrent</option>
                            <option value="Subscription">Subscription</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Quantity</label>
                        <input type="number" class="form-input" id="licenceQuantity" min="0" placeholder="e.g. 50">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Licence Key</label>
                    <input type="text" class="form-input" id="licenceKey" placeholder="Licence key or serial number">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Cost</label>
                        <input type="number" class="form-input" id="licenceCost" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Currency</label>
                        <select class="form-input" id="licenceCurrency">
                            <option value="GBP">GBP (£)</option>
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Purchase Date</label>
                        <input type="date" class="form-input" id="licencePurchaseDate">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Renewal Date</label>
                        <input type="date" class="form-input" id="licenceRenewalDate">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Notice Period (days)</label>
                        <input type="number" class="form-input" id="licenceNoticeDays" min="0" placeholder="e.g. 30">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-input" id="licenceStatus">
                            <option value="Active">Active</option>
                            <option value="Expired">Expired</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Portal URL</label>
                    <input type="url" class="form-input" id="licencePortalUrl" placeholder="https://...">
                </div>

                <div class="form-group">
                    <label class="form-label">Vendor Contact</label>
                    <input type="text" class="form-input" id="licenceVendorContact" placeholder="Contact name, email, or phone">
                </div>

                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea class="form-textarea" id="licenceNotes" rows="3" placeholder="Additional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger" id="deleteLicenceBtn" onclick="deleteLicence()" style="display: none;">Delete</button>
                <div class="modal-footer-right">
                    <button class="btn btn-secondary" onclick="closeLicenceModal()">Cancel</button>
                    <button class="btn btn-primary" onclick="saveLicence()">Save</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const API_BASE = '../../api/software/';
        let allLicences = [];
        let filteredLicences = [];
        let allApps = [];
        let searchTimeout = null;
        let sortColumn = 'app_name';
        let sortDirection = 'asc';

        document.addEventListener('DOMContentLoaded', function() {
            loadApps();
            loadLicences();
        });

        async function loadApps() {
            try {
                const response = await fetch(API_BASE + 'get_apps.php');
                const data = await response.json();
                if (data.success) {
                    allApps = data.apps;
                }
            } catch (error) {
                console.error('Error loading apps:', error);
            }
        }

        async function loadLicences() {
            try {
                const response = await fetch(API_BASE + 'get_licences.php');
                const data = await response.json();
                if (data.success) {
                    allLicences = data.licences;
                    // Fetch used counts for all licences in parallel
                    await Promise.all(allLicences.map(async l => {
                        try {
                            const r = await fetch(API_BASE + 'get_licence_hostnames.php?licence_id=' + l.id);
                            const d = await r.json();
                            l._used = d.success ? d.used : 0;
                        } catch(e) { l._used = 0; }
                    }));
                    filteredLicences = [...allLicences];
                    applySortAndRender();
                } else {
                    document.getElementById('licenceTableBody').innerHTML =
                        '<tr><td colspan="8"><div class="empty-state">Error: ' + escapeHtml(data.error) + '</div></td></tr>';
                }
            } catch (error) {
                console.error('Error loading licences:', error);
                document.getElementById('licenceTableBody').innerHTML =
                    '<tr><td colspan="8"><div class="empty-state">Failed to load licence data</div></td></tr>';
            }
        }

        function searchLicences() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const search = document.getElementById('licenceSearch').value.toLowerCase().trim();
                if (search === '') {
                    filteredLicences = [...allLicences];
                } else {
                    filteredLicences = allLicences.filter(l =>
                        (l.app_name || '').toLowerCase().includes(search) ||
                        (l.app_publisher || '').toLowerCase().includes(search) ||
                        (l.licence_type || '').toLowerCase().includes(search) ||
                        (l.licence_key || '').toLowerCase().includes(search) ||
                        (l.vendor_contact || '').toLowerCase().includes(search) ||
                        (l.notes || '').toLowerCase().includes(search)
                    );
                }
                applySortAndRender();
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
            filteredLicences.sort((a, b) => {
                let valA, valB;
                if (sortColumn === 'quantity' || sortColumn === 'cost') {
                    valA = parseFloat(a[sortColumn]) || 0;
                    valB = parseFloat(b[sortColumn]) || 0;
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
            const tbody = document.getElementById('licenceTableBody');
            const countEl = document.getElementById('licenceCount');

            countEl.textContent = filteredLicences.length + ' licence' + (filteredLicences.length !== 1 ? 's' : '');

            if (filteredLicences.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8"><div class="empty-state">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                    </svg>
                    No licences found
                </div></td></tr>`;
                return;
            }

            tbody.innerHTML = filteredLicences.map(l => {
                const renewalClass = getRenewalClass(l.renewal_date, l.notice_period_days);
                const statusClass  = 'status-' + (l.status || 'active').toLowerCase();
                const qty  = l.quantity != null ? parseInt(l.quantity) : null;
                const used = parseInt(l._used || 0);

                // Used/quota cell
                let usedCell = '';
                if (qty !== null) {
                    const pct   = Math.min(100, Math.round((used / qty) * 100));
                    const level = pct >= 100 ? 'full' : pct >= 80 ? 'warn' : 'ok';
                    usedCell = `
                        <div class="qty-text">${used} / ${qty}</div>
                        <div class="qty-bar-wrap">
                            <div class="qty-bar-fill ${level}" style="width:${pct}%"></div>
                        </div>`;
                } else {
                    usedCell = `<div class="qty-text">${used} <span class="qty-unlimited">/ ∞</span></div>`;
                }

                return `
                <tr onclick="openLicenceModal(${l.id})">
                    <td>
                        ${escapeHtml(l.app_name)}
                        ${l.app_publisher ? '<div class="publisher-text">' + escapeHtml(l.app_publisher) + '</div>' : ''}
                    </td>
                    <td><span class="type-badge">${escapeHtml(l.licence_type)}</span></td>
                    <td>${qty != null ? qty : '<span class="qty-unlimited">Unlimited</span>'}</td>
                    <td class="qty-cell">${usedCell}</td>
                    <td class="${renewalClass}">${l.renewal_date ? formatDate(l.renewal_date) : '\u2014'}</td>
                    <td><span class="${statusClass}">${escapeHtml(l.status)}</span></td>
                    <td class="cost-text">${formatCost(l.cost, l.currency)}</td>
                    <td onclick="event.stopPropagation()">
                        <button class="btn-hosts" onclick="openHmModal(${l.id})">
                            Manage (${used}${qty != null ? '/' + qty : ''})
                        </button>
                    </td>
                </tr>`;
            }).join('');
        }

        function getRenewalClass(renewalDate, noticeDays) {
            if (!renewalDate) return '';
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const renewal = new Date(renewalDate + 'T00:00:00');
            if (renewal < today) return 'renewal-overdue';
            const notice = noticeDays || 30;
            const warningDate = new Date(renewal);
            warningDate.setDate(warningDate.getDate() - notice);
            if (today >= warningDate) return 'renewal-warning';
            return 'renewal-ok';
        }

        function formatCost(cost, currency) {
            if (cost == null || cost === '') return '\u2014';
            const symbols = { GBP: '\u00A3', USD: '$', EUR: '\u20AC' };
            const symbol = symbols[currency] || currency + ' ';
            return symbol + parseFloat(cost).toFixed(2);
        }

        function formatDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr + 'T00:00:00');
            if (isNaN(d)) return dateStr;
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function openLicenceModal(licenceId) {
            // Reset form
            document.getElementById('licenceId').value = '';
            document.getElementById('licenceAppId').value = '';
            document.getElementById('licenceType').value = '';
            document.getElementById('licenceQuantity').value = '';
            document.getElementById('licenceKey').value = '';
            document.getElementById('licenceCost').value = '';
            document.getElementById('licenceCurrency').value = 'GBP';
            document.getElementById('licencePurchaseDate').value = '';
            document.getElementById('licenceRenewalDate').value = '';
            document.getElementById('licenceNoticeDays').value = '';
            document.getElementById('licenceStatus').value = 'Active';
            document.getElementById('licencePortalUrl').value = '';
            document.getElementById('licenceVendorContact').value = '';
            document.getElementById('licenceNotes').value = '';
            document.getElementById('deleteLicenceBtn').style.display = 'none';

            // Populate app dropdown
            const appSelect = document.getElementById('licenceAppId');
            appSelect.innerHTML = '<option value="">-- Select application --</option>';
            allApps.forEach(app => {
                const opt = document.createElement('option');
                opt.value = app.id;
                opt.textContent = app.display_name + (app.publisher ? ' (' + app.publisher + ')' : '');
                appSelect.appendChild(opt);
            });

            if (licenceId) {
                // Edit mode
                document.getElementById('licenceModalTitle').textContent = 'Edit Licence';
                const licence = allLicences.find(l => l.id == licenceId);
                if (licence) {
                    document.getElementById('licenceId').value = licence.id;
                    document.getElementById('licenceAppId').value = licence.app_id;
                    document.getElementById('licenceType').value = licence.licence_type;
                    document.getElementById('licenceQuantity').value = licence.quantity != null ? licence.quantity : '';
                    document.getElementById('licenceKey').value = licence.licence_key || '';
                    document.getElementById('licenceCost').value = licence.cost != null ? licence.cost : '';
                    document.getElementById('licenceCurrency').value = licence.currency || 'GBP';
                    document.getElementById('licencePurchaseDate').value = licence.purchase_date || '';
                    document.getElementById('licenceRenewalDate').value = licence.renewal_date || '';
                    document.getElementById('licenceNoticeDays').value = licence.notice_period_days != null ? licence.notice_period_days : '';
                    document.getElementById('licenceStatus').value = licence.status || 'Active';
                    document.getElementById('licencePortalUrl').value = licence.portal_url || '';
                    document.getElementById('licenceVendorContact').value = licence.vendor_contact || '';
                    document.getElementById('licenceNotes').value = licence.notes || '';
                    document.getElementById('deleteLicenceBtn').style.display = 'inline-flex';
                }
            } else {
                document.getElementById('licenceModalTitle').textContent = 'Add Licence';
            }

            document.getElementById('licenceOverlay').classList.add('open');
        }

        function closeLicenceModal() {
            document.getElementById('licenceOverlay').classList.remove('open');
        }

        async function saveLicence() {
            const appId = document.getElementById('licenceAppId').value;
            const licenceType = document.getElementById('licenceType').value;

            if (!appId) {
                alert('Please select an application.');
                return;
            }
            if (!licenceType) {
                alert('Please select a licence type.');
                return;
            }

            const payload = {
                id: document.getElementById('licenceId').value || null,
                app_id: parseInt(appId),
                licence_type: licenceType,
                licence_key: document.getElementById('licenceKey').value,
                quantity: document.getElementById('licenceQuantity').value,
                cost: document.getElementById('licenceCost').value,
                currency: document.getElementById('licenceCurrency').value,
                purchase_date: document.getElementById('licencePurchaseDate').value,
                renewal_date: document.getElementById('licenceRenewalDate').value,
                notice_period_days: document.getElementById('licenceNoticeDays').value,
                status: document.getElementById('licenceStatus').value,
                portal_url: document.getElementById('licencePortalUrl').value,
                vendor_contact: document.getElementById('licenceVendorContact').value,
                notes: document.getElementById('licenceNotes').value
            };

            try {
                const response = await fetch(API_BASE + 'save_licence.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (data.success) {
                    closeLicenceModal();
                    loadLicences();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                console.error('Error saving licence:', error);
                alert('Failed to save licence.');
            }
        }

        async function deleteLicence() {
            const id = document.getElementById('licenceId').value;
            if (!id) return;
            if (!confirm('Are you sure you want to delete this licence?')) return;

            try {
                const response = await fetch(API_BASE + 'delete_licence.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: parseInt(id) })
                });
                const data = await response.json();
                if (data.success) {
                    closeLicenceModal();
                    loadLicences();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                console.error('Error deleting licence:', error);
                alert('Failed to delete licence.');
            }
        }

        function exportLicencesCSV() {
            if (!filteredLicences.length) return;

            const headers = ['Application', 'Publisher', 'Type', 'Quantity', 'Licence Key',
                'Renewal Date', 'Notice Period (days)', 'Status', 'Cost', 'Currency',
                'Purchase Date', 'Portal URL', 'Vendor Contact', 'Notes'];
            const rows = [headers.map(h => csvCell(h)).join(',')];

            filteredLicences.forEach(l => {
                rows.push([
                    csvCell(l.app_name || ''),
                    csvCell(l.app_publisher || ''),
                    csvCell(l.licence_type || ''),
                    csvCell(l.quantity != null ? String(l.quantity) : ''),
                    csvCell(l.licence_key || ''),
                    csvCell(l.renewal_date || ''),
                    csvCell(l.notice_period_days != null ? String(l.notice_period_days) : ''),
                    csvCell(l.status || ''),
                    csvCell(l.cost != null ? String(l.cost) : ''),
                    csvCell(l.currency || ''),
                    csvCell(l.purchase_date || ''),
                    csvCell(l.portal_url || ''),
                    csvCell(l.vendor_contact || ''),
                    csvCell(l.notes || '')
                ].join(','));
            });

            const csv = '\uFEFF' + rows.join('\r\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'Software Licences.csv';
            a.click();
            URL.revokeObjectURL(url);
        }

        function csvCell(text) {
            text = String(text);
            if (text.includes(',') || text.includes('"') || text.includes('\n')) {
                return '"' + text.replace(/"/g, '""') + '"';
            }
            return text;
        }

        function updateSortIndicators() {
            const columns = {
                'app_name': 'thApp',
                'licence_type': 'thType',
                'quantity': 'thQty',
                'renewal_date': 'thRenewal',
                'status': 'thStatus',
                'cost': 'thCost'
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

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeLicenceModal();
                closeHmModal();
            }
        });

        /* ═══════════════════════════════════════════════════════
           HOSTNAME MANAGEMENT MODAL
        ═══════════════════════════════════════════════════════ */

        let hmLicenceId  = null;
        let hmAppId      = null;
        let hmQuantity   = null;   // null = unlimited
        let hmAcAssets   = [];
        let hmAcFocusIdx = -1;
        let hmAcTimer    = null;

        async function openHmModal(licenceId) {
            hmLicenceId = licenceId;
            hmAppId     = null;
            hmQuantity  = null;

            // Reset UI
            document.getElementById('hmHostInput').value = '';
            document.getElementById('hmHostInput').classList.remove('invalid');
            document.getElementById('hmHostId').value   = '';
            document.getElementById('hmAddErr').style.display = 'none';
            document.getElementById('hmLoading').style.display = 'block';
            document.getElementById('hmTable').style.display   = 'none';
            document.getElementById('hmEmpty').style.display   = 'none';
            document.getElementById('hmQuotaBar').style.display = 'none';
            document.getElementById('hmAddBtn').disabled = false;
            closeHmAcList();

            document.getElementById('hmOverlay').classList.add('open');

            await refreshHmModal();
            document.getElementById('hmHostInput').focus();
        }

        function closeHmModal() {
            document.getElementById('hmOverlay').classList.remove('open');
            hmLicenceId = null;
        }

        async function refreshHmModal() {
            if (!hmLicenceId) return;
            try {
                const res  = await fetch(API_BASE + 'get_licence_hostnames.php?licence_id=' + hmLicenceId);
                const data = await res.json();
                if (!data.success) throw new Error(data.error);

                hmAppId    = data.app_id;
                hmQuantity = data.quantity != null ? parseInt(data.quantity) : null;
                const used = parseInt(data.used);

                // Header
                document.getElementById('hmTitle').textContent =
                    'Manage Hostnames — ' + (data.app_name || '');
                document.getElementById('hmSubtitle').textContent =
                    (data.publisher ? data.publisher + '  ·  ' : '') +
                    used + ' hostname' + (used !== 1 ? 's' : '') + ' assigned' +
                    (hmQuantity !== null ? ' (quota: ' + hmQuantity + ')' : '');

                // Quota bar
                if (hmQuantity !== null) {
                    const pct   = Math.min(100, Math.round((used / hmQuantity) * 100));
                    const level = pct >= 100 ? 'full' : pct >= 80 ? 'warn' : 'ok';
                    document.getElementById('hmQuotaBar').style.display  = 'flex';
                    document.getElementById('hmQuotaFill').style.width    = pct + '%';
                    document.getElementById('hmQuotaFill').className      = 'hm-quota-fill ' + level;
                    document.getElementById('hmQuotaText').textContent    = used + ' / ' + hmQuantity;
                    document.getElementById('hmQuotaText').className      = 'hm-quota-text ' + level;
                    // Disable Add button if full
                    document.getElementById('hmAddBtn').disabled = (used >= hmQuantity);
                } else {
                    document.getElementById('hmQuotaBar').style.display = 'none';
                    document.getElementById('hmAddBtn').disabled = false;
                }

                // Table
                document.getElementById('hmLoading').style.display = 'none';
                if (data.hostnames.length === 0) {
                    document.getElementById('hmEmpty').style.display = 'block';
                    document.getElementById('hmTable').style.display = 'none';
                } else {
                    document.getElementById('hmEmpty').style.display = 'none';
                    document.getElementById('hmTable').style.display = 'table';
                    document.getElementById('hmTableBody').innerHTML = data.hostnames.map(h => `
                        <tr>
                            <td class="hm-hostname-cell">${escapeHtml(h.hostname)}</td>
                            <td>${escapeHtml(h.display_version || '—')}</td>
                            <td>${escapeHtml(h.install_date  || '—')}</td>
                            <td>${escapeHtml(h.last_seen     || '—')}</td>
                            <td>
                                <span class="hm-source-badge ${h.source === 'manual' ? 'hm-source-manual' : 'hm-source-agent'}">
                                    ${escapeHtml(h.source || 'agent')}
                                </span>
                            </td>
                            <td>
                                <button class="btn-hm-remove"
                                        onclick="hmRemoveHostname(${h.host_id}, '${escapeHtml(h.hostname)}')">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    `).join('');
                }

                // Also refresh the main table used counts
                const lic = allLicences.find(l => l.id == hmLicenceId);
                if (lic) {
                    lic._used = used;
                    renderTable();
                }

            } catch(e) {
                document.getElementById('hmLoading').textContent = 'Error: ' + e.message;
            }
        }

        /* ── Autocomplete ── */
        async function hmAcSearch() {
            const q = document.getElementById('hmHostInput').value.trim();
            clearTimeout(hmAcTimer);
            hmAcTimer = setTimeout(async () => {
                try {
                    const res  = await fetch(API_BASE + 'search_assets.php?q=' + encodeURIComponent(q));
                    const data = await res.json();
                    if (data.success) {
                        hmAcAssets   = data.assets;
                        hmAcFocusIdx = -1;
                        renderHmAcList(q);
                    }
                } catch(e) { /* ignore */ }
            }, 180);
        }

        function renderHmAcList(q) {
            const list = document.getElementById('hmAcList');
            if (!hmAcAssets.length) {
                list.innerHTML = '<div class="hm-ac-empty">No matching assets</div>';
                list.classList.add('open');
                return;
            }
            const lq = q.toLowerCase();
            list.innerHTML = hmAcAssets.map((a, i) => {
                const hn   = escapeHtml(a.hostname);
                const bold = lq ? hn.replace(new RegExp(`(${lq.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`, 'gi'), '<strong>$1</strong>') : hn;
                return `<div class="hm-ac-item" data-id="${a.id}" data-hostname="${escapeHtml(a.hostname)}"
                             onmousedown="hmSelectAsset(${a.id},'${escapeHtml(a.hostname)}')"
                             data-idx="${i}">${bold}</div>`;
            }).join('');
            list.classList.add('open');
        }

        function hmSelectAsset(id, hostname) {
            document.getElementById('hmHostId').value    = id;
            document.getElementById('hmHostInput').value = hostname;
            document.getElementById('hmHostInput').classList.remove('invalid');
            closeHmAcList();
        }

        function closeHmAcList() {
            document.getElementById('hmAcList').classList.remove('open');
            hmAcFocusIdx = -1;
        }

        function hmAcKeydown(e) {
            const items = document.querySelectorAll('#hmAcList .hm-ac-item');
            if (!items.length) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                hmAcFocusIdx = Math.min(hmAcFocusIdx + 1, items.length - 1);
                items.forEach((el, i) => el.classList.toggle('focused', i === hmAcFocusIdx));
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                hmAcFocusIdx = Math.max(hmAcFocusIdx - 1, 0);
                items.forEach((el, i) => el.classList.toggle('focused', i === hmAcFocusIdx));
            } else if (e.key === 'Enter' && hmAcFocusIdx >= 0) {
                e.preventDefault();
                const item = items[hmAcFocusIdx];
                hmSelectAsset(parseInt(item.dataset.id), item.dataset.hostname);
            } else if (e.key === 'Escape') {
                closeHmAcList();
            }
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.hm-ac-wrap')) closeHmAcList();
        });

        /* ── Add hostname ── */
        async function hmAddHostname() {
            const hostId   = document.getElementById('hmHostId').value;
            const hostInput= document.getElementById('hmHostInput');

            if (!hostId) {
                hostInput.classList.add('invalid');
                showHmErr('Please select a hostname from the list.');
                return;
            }
            hostInput.classList.remove('invalid');

            // Check quota before even hitting server
            if (hmQuantity !== null) {
                const curUsed = document.querySelectorAll('#hmTableBody tr').length;
                if (curUsed >= hmQuantity) {
                    showHmErr(`Quota reached (${curUsed}/${hmQuantity}). Increase the licence quantity first.`);
                    return;
                }
            }

            document.getElementById('hmAddBtn').disabled = true;
            hideHmErr();

            try {
                const res  = await fetch(API_BASE + 'manage_licence_hostname.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ action: 'add', licence_id: hmLicenceId, host_id: parseInt(hostId) })
                });
                const data = await res.json();
                if (data.success) {
                    document.getElementById('hmHostInput').value = '';
                    document.getElementById('hmHostId').value    = '';
                    await refreshHmModal();
                } else {
                    showHmErr(data.error || 'Failed to add hostname.');
                    document.getElementById('hmAddBtn').disabled = false;
                }
            } catch(e) {
                showHmErr('Network error. Please try again.');
                document.getElementById('hmAddBtn').disabled = false;
            }
        }

        /* ── Remove hostname ── */
        async function hmRemoveHostname(hostId, hostname) {
            if (!confirm(`Remove "${hostname}" from this licence?`)) return;

            try {
                const res  = await fetch(API_BASE + 'manage_licence_hostname.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ action: 'remove', licence_id: hmLicenceId, host_id: hostId })
                });
                const data = await res.json();
                if (data.success) {
                    await refreshHmModal();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch(e) {
                alert('Network error. Please try again.');
            }
        }

        function showHmErr(msg) {
            const el = document.getElementById('hmAddErr');
            el.textContent    = msg;
            el.style.display  = 'block';
        }
        function hideHmErr() {
            document.getElementById('hmAddErr').style.display = 'none';
        }
    </script>
</body>
</html>