<?php
/**
 * Assets - View and manage IT assets and their user assignments
 */
session_start();
require_once '../config.php';

$current_page = 'assets';
$path_prefix = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Desk - Assets</title>
    <link rel="stylesheet" href="../assets/css/inbox.css">
    <!-- Export libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <style>
        .assets-container {
            display: flex;
            flex: 1;
            overflow: hidden;
            gap: 1px;
            background-color: #e0e0e0;
        }

        .assets-list-container {
            width: 400px;
            min-width: 300px;
            background-color: #fff;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .assets-list-header {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            background-color: #f8f9fa;
        }

        .assets-list-header h3 {
            margin: 0 0 10px 0;
            font-size: 16px;
            color: #333;
        }

        .search-box {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .search-box:focus {
            outline: none;
            border-color: #0078d4;
            box-shadow: 0 0 0 2px rgba(0, 120, 212, 0.1);
        }

        .assets-list {
            flex: 1;
            overflow-y: auto;
        }

        .asset-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background-color 0.15s;
        }

        .asset-item:hover {
            background-color: #f5f5f5;
        }

        .asset-item.selected {
            background-color: #e8f4fc;
            border-left: 3px solid #0078d4;
        }

        .asset-hostname {
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
            font-family: monospace;
            font-size: 14px;
        }

        .asset-meta {
            font-size: 12px;
            color: #888;
            display: flex;
            gap: 15px;
        }

        .asset-assigned {
            color: #2e7d32;
        }

        .asset-unassigned {
            color: #888;
        }

        .asset-detail-container {
            flex: 1;
            background-color: #fff;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .asset-detail-sticky {
            flex-shrink: 0;
        }

        .asset-detail-scroll {
            flex: 1;
            overflow-y: auto;
        }

        .asset-detail-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            background-color: #f8f9fa;
        }

        .asset-detail-hostname {
            font-size: 22px;
            font-weight: 600;
            color: #333;
            margin: 0 0 4px 0;
        }

        .asset-detail-subtitle {
            font-size: 14px;
            color: #666;
            margin: 0;
        }

        .asset-assigned-bar {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #e0e0e0;
        }

        .asset-assigned-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
            min-width: 0;
        }

        .asset-assigned-info .user-name {
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .asset-assigned-info .user-email {
            color: #666;
            font-size: 13px;
        }

        .asset-assigned-info .user-assigned-date {
            color: #999;
            font-size: 12px;
        }

        .asset-assigned-info .unassigned-text {
            color: #999;
            font-size: 13px;
            font-style: italic;
        }

        #assignButtons {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }

        .asset-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 12px;
            color: #888;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .info-value {
            font-size: 14px;
            color: #333;
        }

        .info-value-select {
            font-size: 14px;
            color: #333;
            padding: 4px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
            cursor: pointer;
            max-width: 200px;
        }

        .info-value-select:focus {
            outline: none;
            border-color: #107c10;
            box-shadow: 0 0 0 2px rgba(16, 124, 16, 0.1);
        }

        .assigned-users-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .section-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            background-color: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-title {
            font-weight: 600;
            color: #333;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: background-color 0.15s;
        }

        .btn-primary {
            background-color: #0078d4;
            color: white;
        }

        .btn-primary:hover {
            background-color: #106ebe;
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .btn-sm {
            padding: 4px 10px;
            font-size: 12px;
        }

        .assigned-users-list {
            flex: 1;
            overflow-y: auto;
        }

        .user-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            border-bottom: 1px solid #eee;
        }

        .user-row:hover {
            background-color: #f5f5f5;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 500;
            color: #333;
        }

        .user-email {
            font-size: 13px;
            color: #666;
        }

        .user-assigned-date {
            font-size: 12px;
            color: #888;
            margin-top: 2px;
        }

        .empty-state {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 1;
            color: #888;
            font-size: 14px;
            padding: 40px;
            text-align: center;
        }

        .loading {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }

        .spinner {
            width: 30px;
            height: 30px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #0078d4;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .asset-count {
            font-size: 12px;
            color: #888;
            margin-top: 8px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 8px;
            width: 500px;
            max-width: 90%;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            padding: 16px 20px;
            border-bottom: 1px solid #e0e0e0;
            font-weight: 600;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            line-height: 1;
        }

        .modal-close:hover {
            color: #333;
        }

        .modal-body {
            padding: 20px;
            overflow-y: auto;
            flex: 1;
        }

        .modal-footer {
            padding: 16px 20px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .form-select:focus {
            outline: none;
            border-color: #0078d4;
        }

        .user-search-results {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-top: 10px;
        }

        .user-search-item {
            padding: 10px 12px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }

        .user-search-item:last-child {
            border-bottom: none;
        }

        .user-search-item:hover {
            background-color: #f5f5f5;
        }

        .user-search-item.selected {
            background-color: #e8f4fc;
        }

        .user-search-name {
            font-weight: 500;
        }

        .user-search-email {
            font-size: 13px;
            color: #666;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .btn-outline {
            background-color: transparent;
            color: #546e7a;
            border: 1px solid #b0bec5;
        }

        .btn-outline:hover {
            background-color: #eceff1;
        }

        .btn-edit {
            background-color: #fff8e1;
            color: #e65100;
            border: 1px solid #ffcc80;
        }

        .btn-edit:hover {
            background-color: #ffe0b2;
        }

        /* History Modal */
        .modal-content.modal-wide {
            width: 700px;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table thead th {
            background-color: #f8f9fa;
            padding: 10px 14px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 2px solid #e0e0e0;
        }

        .history-table tbody td {
            padding: 9px 14px;
            font-size: 13px;
            color: #333;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: top;
        }

        .history-table tbody tr:hover {
            background-color: #f9f9f9;
        }

        .history-field-badge {
            display: inline-block;
            background-color: #e8eaf6;
            color: #3f51b5;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
        }

        .history-value-old {
            color: #999;
            text-decoration: line-through;
        }

        .history-value-new {
            color: #2e7d32;
            font-weight: 500;
        }

        .history-arrow {
            color: #999;
            margin: 0 4px;
        }

        .history-meta {
            font-size: 12px;
            color: #888;
        }

        /* Disk Usage Section */
        .disks-section {
            border-top: 1px solid #e0e0e0;
        }

        .disks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            padding: 16px 20px;
        }

        .disk-card {
            background: #f8f9fa;
            border: 1px solid #e8e8e8;
            border-radius: 8px;
            padding: 14px 16px;
        }

        .disk-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .disk-drive {
            font-weight: 600;
            font-size: 14px;
            color: #333;
            font-family: monospace;
        }

        .disk-label {
            font-size: 12px;
            color: #888;
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .disk-bar-container {
            background: #e0e0e0;
            border-radius: 4px;
            height: 8px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .disk-bar-fill {
            height: 100%;
            border-radius: 4px;
            width: 0;
            transition: width 0.8s ease-out;
        }

        .disk-bar-fill.usage-low { background: #4caf50; }
        .disk-bar-fill.usage-medium { background: #ff9800; }
        .disk-bar-fill.usage-high { background: #f44336; }

        .disk-details {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #666;
        }

        .disk-percent {
            font-weight: 600;
        }

        .disk-percent.usage-low { color: #4caf50; }
        .disk-percent.usage-medium { color: #e65100; }
        .disk-percent.usage-high { color: #f44336; }

        /* Installed Software Section */

        .software-list {
            padding: 0;
        }

        .software-table {
            width: 100%;
            border-collapse: collapse;
        }

        .software-table thead th {
            position: sticky;
            top: 0;
            background-color: #f0f0f0;
            padding: 8px 20px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            z-index: 1;
        }

        .software-table tbody td {
            padding: 7px 20px;
            font-size: 13px;
            color: #333;
            border-bottom: 1px solid #f0f0f0;
        }

        .software-table tbody tr:hover {
            background-color: #f9f9f9;
        }

        .software-count-badge {
            display: inline-block;
            background-color: #e8eaf6;
            color: #3f51b5;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }

        .sw-filter-tabs {
            display: flex;
            gap: 0;
            padding: 0 20px;
            border-bottom: 1px solid #e0e0e0;
            background-color: #fff;
        }

        .sw-filter-tab {
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 500;
            color: #666;
            cursor: pointer;
            border: none;
            background: none;
            border-bottom: 2px solid transparent;
            transition: color 0.15s, border-color 0.15s;
        }

        .sw-filter-tab:hover {
            color: #333;
        }

        .sw-filter-tab.active {
            color: #3f51b5;
            border-bottom-color: #3f51b5;
        }

        .sw-filter-tab .sw-tab-count {
            display: inline-block;
            background-color: #eee;
            color: #666;
            padding: 1px 6px;
            border-radius: 10px;
            font-size: 10px;
            margin-left: 4px;
        }

        .sw-filter-tab.active .sw-tab-count {
            background-color: #e8eaf6;
            color: #3f51b5;
        }

        /* Detail Tabs */
        .detail-tabs {
            display: flex;
            gap: 0;
            border-top: 1px solid #e0e0e0;
            border-bottom: 1px solid #e0e0e0;
            background-color: #f8f9fa;
        }

        .detail-tab {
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

        .detail-tab:hover {
            color: #333;
        }

        .detail-tab.active {
            color: #0078d4;
            border-bottom-color: #0078d4;
        }

        .detail-tab .tab-count {
            display: inline-block;
            background-color: #eee;
            color: #666;
            padding: 1px 6px;
            border-radius: 10px;
            font-size: 10px;
            margin-left: 4px;
        }

        .detail-tab.active .tab-count {
            background-color: #e0ecf8;
            color: #0078d4;
        }

        .detail-tab-panel {
            display: none;
        }

        .detail-tab-panel.active {
            display: block;
        }

        /* Devices Section */
        .devices-search {
            padding: 10px 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .devices-search input {
            width: 100%;
            padding: 7px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 13px;
            outline: none;
            box-sizing: border-box;
        }

        .devices-search input:focus {
            border-color: #0078d4;
        }

        .devices-list {
            padding: 0;
        }

        .devices-table {
            width: 100%;
            border-collapse: collapse;
        }

        .devices-table thead th {
            position: sticky;
            top: 0;
            background-color: #f0f0f0;
            padding: 8px 20px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            z-index: 1;
        }

        .devices-table tbody td {
            padding: 7px 20px;
            font-size: 13px;
            color: #333;
            border-bottom: 1px solid #f0f0f0;
        }

        .devices-table tbody tr:hover {
            background-color: #f9f9f9;
        }

        .device-class-row td {
            background-color: #f8f9fa;
            font-weight: 600;
            font-size: 12px;
            color: #555;
            padding: 6px 20px !important;
            border-bottom: 1px solid #e0e0e0;
        }

        .device-class-row:hover td {
            background-color: #f8f9fa !important;
        }

        .device-status {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
        }

        .device-status-ok {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .device-status-error {
            background-color: #ffebee;
            color: #c62828;
        }

        .device-status-degraded {
            background-color: #fff3e0;
            color: #e65100;
        }

        /* ── Add Asset button ── */
        .btn-add-asset {
            display: flex;
            align-items: center;
            gap: 6px;
            width: 100%;
            padding: 8px 12px;
            margin-top: 10px;
            background-color: #0078d4;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.15s;
            box-sizing: border-box;
            justify-content: center;
        }
        .btn-add-asset:hover { background-color: #106ebe; }

        /* ── Group-by controls ── */
        .groupby-bar {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            background-color: #f0f4f8;
            border-bottom: 1px solid #e0e0e0;
            font-size: 12px;
            color: #555;
        }
        .groupby-bar select {
            font-size: 12px;
            padding: 3px 6px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background: #fff;
            flex: 1;
        }
        .groupby-bar select:focus { outline: none; border-color: #0078d4; }

        /* ── Group headers in asset list ── */
        .asset-group-header {
            padding: 6px 15px;
            background-color: #f0f4f8;
            border-bottom: 1px solid #dde3ea;
            font-size: 11px;
            font-weight: 700;
            color: #546e7a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .asset-group-count {
            background: #cfd8dc;
            color: #37474f;
            padding: 1px 7px;
            border-radius: 10px;
            font-size: 10px;
        }

        /* ── Add Asset modal ── */
        .modal-content.modal-add-asset {
            width: 640px;
            max-height: 90vh;
        }
        .add-asset-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 20px;
        }
        .add-asset-grid .full-width { grid-column: 1 / -1; }
        .form-input {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-input:focus {
            outline: none;
            border-color: #0078d4;
            box-shadow: 0 0 0 2px rgba(0,120,212,0.1);
        }
        .form-input.invalid { border-color: #dc3545; }
        .form-section-title {
            font-size: 12px;
            font-weight: 700;
            color: #546e7a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 6px 0 2px;
        }
        .modal-error {
            background: #fff0f0;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 12px;
            display: none;
        }

        /* ── Disk rows inside modal ── */
        .disk-rows-container { margin-top: 4px; }
        .disk-row {
            display: grid;
            grid-template-columns: 70px 1fr 80px 120px 120px 34px;
            gap: 6px;
            align-items: center;
            margin-bottom: 6px;
        }
        .disk-row .form-input { margin: 0; }
        .disk-row-header {
            display: grid;
            grid-template-columns: 70px 1fr 80px 120px 120px 34px;
            gap: 6px;
            margin-bottom: 4px;
        }
        .disk-row-header span {
            font-size: 10px;
            font-weight: 700;
            color: #78909c;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .btn-remove-disk {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
            border-radius: 4px;
            width: 28px;
            height: 34px;
            cursor: pointer;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .btn-remove-disk:hover { background: #ffcdd2; }
        .btn-add-disk {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
            border-radius: 4px;
            padding: 5px 12px;
            font-size: 12px;
            cursor: pointer;
            margin-top: 4px;
        }
        .btn-add-disk:hover { background: #c8e6c9; }
        .disk-empty-hint {
            font-size: 12px;
            color: #aaa;
            font-style: italic;
            padding: 6px 0;
        }

        /* ── Export controls ── */
        .export-bar {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 7px 15px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            font-size: 12px;
        }
        .export-bar-label { color: #555; white-space: nowrap; }
        .export-scope-select {
            font-size: 12px;
            padding: 3px 6px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background: #fff;
            flex: 1;
        }
        .export-scope-select:focus { outline: none; border-color: #0078d4; }
        .btn-export {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s;
        }
        .btn-export-excel { background: #1d7044; color: #fff; }
        .btn-export-excel:hover { background: #155733; }
        .btn-export-pdf   { background: #c0392b; color: #fff; }
        .btn-export-pdf:hover   { background: #962d22; }
        .btn-export:disabled { opacity: .5; cursor: not-allowed; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-container assets-container">
        <!-- Assets List -->
        <div class="assets-list-container">
            <div class="assets-list-header">
                <h3>Assets</h3>
                <input type="text" class="search-box" id="assetSearch" placeholder="Search by hostname..." oninput="searchAssets()" autocomplete="off">
                <button class="btn-add-asset" onclick="openAddAssetModal()">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    Add Asset Manually
                </button>
                <div class="asset-count" id="assetCount"></div>
            </div>
            <div class="groupby-bar">
                <span>Group by:</span>
                <select id="groupBySelect" onchange="renderAssetsList()">
                    <option value="">None</option>
                    <option value="type">Asset Type</option>
                    <option value="status">Asset Status</option>
                </select>
            </div>
            <div class="export-bar">
                <span class="export-bar-label">Export:</span>
                <select id="exportScopeSelect" class="export-scope-select">
                    <option value="all">All Assets</option>
                    <option value="type">By Asset Type</option>
                    <option value="status">By Asset Status</option>
                </select>
                <button class="btn-export btn-export-excel" onclick="exportAssets('excel')" title="Export to Excel">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M14 2v6h6M8 13l2 2 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    Excel
                </button>
                <button class="btn-export btn-export-pdf" onclick="exportAssets('pdf')" title="Export to PDF">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M14 2v6h6" stroke="currentColor" stroke-width="2"/><path d="M9 13h1a1 1 0 0 1 0 2H9v-2zm0 2v2m6-4v4m0-4a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                    PDF
                </button>
            </div>
            <div class="assets-list" id="assetsList">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>

        <!-- Asset Detail -->
        <div class="asset-detail-container" id="assetDetail">
            <div class="empty-state">
                Select an asset to view details and assigned users
            </div>
        </div>
    </div>

    <!-- Assign User Modal -->
    <div class="modal" id="assignUserModal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Assign User to Asset</span>
                <button class="modal-close" onclick="closeAssignModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Search for User</label>
                    <input type="text" class="search-box" id="userSearchInput" placeholder="Search by name or email..." oninput="searchUsersForAssign()">
                </div>
                <div class="user-search-results" id="userSearchResults">
                    <div class="empty-state" style="padding: 20px;">Type to search for users</div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeAssignModal()">Cancel</button>
                <button class="btn btn-primary" onclick="confirmAssignUser()" id="assignBtn" disabled>Assign User</button>
            </div>
        </div>
    </div>

    <!-- Asset History Modal -->
    <div class="modal" id="assetHistoryModal">
        <div class="modal-content modal-wide">
            <div class="modal-header">
                <span>Asset History</span>
                <button class="modal-close" onclick="closeHistoryModal()">&times;</button>
            </div>
            <div class="modal-body" id="historyModalBody">
                <div class="loading"><div class="spinner"></div></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeHistoryModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Add Asset Manually Modal -->
    <div class="modal" id="addAssetModal">
        <div class="modal-content modal-add-asset">
            <div class="modal-header">
                <span>Add Asset Manually</span>
                <button class="modal-close" onclick="closeAddAssetModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-error" id="addAssetError"></div>
                <div class="add-asset-grid">

                    <!-- Classification -->
                    <div class="full-width">
                        <div class="form-section-title">Classification</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select class="form-input form-select" id="aa_asset_type_id">
                            <option value="">-- None --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-input form-select" id="aa_asset_status_id">
                            <option value="">-- None --</option>
                        </select>
                    </div>

                    <!-- Identity -->
                    <div class="full-width">
                        <div class="form-section-title">Identity</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hostname <span style="color:#dc3545">*</span></label>
                        <input type="text" class="form-input" id="aa_hostname" placeholder="e.g. PC-FINANCE-01" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Service Tag</label>
                        <input type="text" class="form-input" id="aa_service_tag" placeholder="e.g. ABC1234" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Manufacturer</label>
                        <input type="text" class="form-input" id="aa_manufacturer" placeholder="e.g. Dell" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Model</label>
                        <input type="text" class="form-input" id="aa_model" placeholder="e.g. OptiPlex 7090" autocomplete="off">
                    </div>

                    <!-- Hardware -->
                    <div class="full-width">
                        <div class="form-section-title">Hardware</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">CPU</label>
                        <input type="text" class="form-input" id="aa_cpu_name" placeholder="e.g. Intel Core i9-11900" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CPU Speed (Hz)</label>
                        <input type="number" class="form-input" id="aa_speed" placeholder="e.g. 2500000000" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Memory (bytes)</label>
                        <input type="number" class="form-input" id="aa_memory" placeholder="e.g. 34359738368" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">BIOS Version</label>
                        <input type="text" class="form-input" id="aa_bios_version" placeholder="e.g. 2.8.0" autocomplete="off">
                    </div>

                    <!-- Software -->
                    <div class="full-width">
                        <div class="form-section-title">Software</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Operating System</label>
                        <input type="text" class="form-input" id="aa_operating_system" placeholder="e.g. Windows 11 Pro" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Feature Release</label>
                        <input type="text" class="form-input" id="aa_feature_release" placeholder="e.g. 23H2" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Build Number</label>
                        <input type="text" class="form-input" id="aa_build_number" placeholder="e.g. 22631.3007" autocomplete="off">
                    </div>

                    <!-- Storage -->
                    <div class="full-width">
                        <div class="form-section-title" style="margin-top:8px;">Storage <span style="font-weight:400;text-transform:none;font-size:11px;color:#aaa;">(optional)</span></div>
                    </div>
                    <div class="full-width">
                        <div class="disk-row-header">
                            <span>Drive</span><span>Label</span><span>FS</span><span>Size (GB)</span><span>Free (GB)</span><span></span>
                        </div>
                        <div class="disk-rows-container" id="aa_disk_rows">
                            <div class="disk-empty-hint" id="aa_disk_empty">No disks added yet.</div>
                        </div>
                        <button type="button" class="btn-add-disk" onclick="addDiskRow('aa')">+ Add Disk</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeAddAssetModal()">Cancel</button>
                <button class="btn btn-primary" id="saveAssetBtn" onclick="saveNewAsset()">Save Asset</button>
            </div>
        </div>
    </div>

    <!-- Edit Asset Modal -->
    <div class="modal" id="editAssetModal">
        <div class="modal-content modal-add-asset">
            <div class="modal-header">
                <span>Edit Asset</span>
                <button class="modal-close" onclick="closeEditAssetModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-error" id="editAssetError"></div>
                <div class="add-asset-grid">

                    <!-- Classification -->
                    <div class="full-width">
                        <div class="form-section-title">Classification</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select class="form-input form-select" id="ea_asset_type_id">
                            <option value="">-- None --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-input form-select" id="ea_asset_status_id">
                            <option value="">-- None --</option>
                        </select>
                    </div>

                    <!-- Identity -->
                    <div class="full-width">
                        <div class="form-section-title">Identity</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hostname <span style="color:#dc3545">*</span></label>
                        <input type="text" class="form-input" id="ea_hostname" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Service Tag</label>
                        <input type="text" class="form-input" id="ea_service_tag" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Manufacturer</label>
                        <input type="text" class="form-input" id="ea_manufacturer" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Model</label>
                        <input type="text" class="form-input" id="ea_model" autocomplete="off">
                    </div>

                    <!-- Hardware -->
                    <div class="full-width">
                        <div class="form-section-title">Hardware</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">CPU</label>
                        <input type="text" class="form-input" id="ea_cpu_name" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CPU Speed (Hz)</label>
                        <input type="number" class="form-input" id="ea_speed" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Memory (bytes)</label>
                        <input type="number" class="form-input" id="ea_memory" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">BIOS Version</label>
                        <input type="text" class="form-input" id="ea_bios_version" autocomplete="off">
                    </div>

                    <!-- Software -->
                    <div class="full-width">
                        <div class="form-section-title">Software</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Operating System</label>
                        <input type="text" class="form-input" id="ea_operating_system" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Feature Release</label>
                        <input type="text" class="form-input" id="ea_feature_release" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Build Number</label>
                        <input type="text" class="form-input" id="ea_build_number" autocomplete="off">
                    </div>

                    <!-- Storage -->
                    <div class="full-width">
                        <div class="form-section-title" style="margin-top:8px;">Storage <span style="font-weight:400;text-transform:none;font-size:11px;color:#aaa;">(optional)</span></div>
                    </div>
                    <div class="full-width">
                        <div class="disk-row-header">
                            <span>Drive</span><span>Label</span><span>FS</span><span>Size (GB)</span><span>Free (GB)</span><span></span>
                        </div>
                        <div class="disk-rows-container" id="ea_disk_rows">
                            <div class="disk-empty-hint" id="ea_disk_empty">No disks added yet.</div>
                        </div>
                        <button type="button" class="btn-add-disk" onclick="addDiskRow('ea')">+ Add Disk</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeEditAssetModal()">Cancel</button>
                <button class="btn btn-primary" id="updateAssetBtn" onclick="saveEditedAsset()">Save Changes</button>
            </div>
        </div>
    </div>

    <script>
        const API_BASE = '../api/assets/';
        const API_TICKETS = '../api/tickets/';
        let assets = [];
        let selectedAssetId = null;
        let selectedAsset = null;
        let searchTimeout = null;
        let selectedUserForAssign = null;
        let currentAssignedUserId = null;
        let assetTypes = [];
        let assetStatusTypes = [];
        let allAssetSoftware = [];
        let activeSwFilter = 'apps';
        let allDevices = [];

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadAssets();
            loadAssetTypesForDropdown();
            loadAssetStatusTypesForDropdown();
        });

        async function loadAssetTypesForDropdown() {
            try {
                const response = await fetch(API_BASE + 'get_asset_types.php');
                const data = await response.json();
                if (data.success) assetTypes = data.asset_types.filter(t => t.is_active);
            } catch (e) { console.error('Error loading asset types:', e); }
        }

        async function loadAssetStatusTypesForDropdown() {
            try {
                const response = await fetch(API_BASE + 'get_asset_status_types.php');
                const data = await response.json();
                if (data.success) assetStatusTypes = data.asset_status_types.filter(t => t.is_active);
            } catch (e) { console.error('Error loading asset status types:', e); }
        }

        async function updateAssetField(field, value) {
            if (!selectedAssetId) return;
            try {
                const response = await fetch(API_BASE + 'update_asset_field.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        asset_id: selectedAssetId,
                        field: field,
                        value: value || null
                    })
                });
                const data = await response.json();
                if (data.success) {
                    const asset = assets.find(a => a.id == selectedAssetId);
                    if (asset) asset[field] = value || null;
                } else {
                    alert('Error updating asset: ' + data.error);
                }
            } catch (error) {
                console.error('Error updating asset:', error);
            }
        }

        // Load assets from API
        async function loadAssets(search = '') {
            try {
                const url = search ? `${API_BASE}get_assets.php?search=${encodeURIComponent(search)}` : API_BASE + 'get_assets.php';
                const response = await fetch(url);
                const data = await response.json();

                if (data.success) {
                    assets = data.assets;
                    renderAssetsList();
                } else {
                    console.error('Error loading assets:', data.error);
                }
            } catch (error) {
                console.error('Error loading assets:', error);
            }
        }

        // Render assets list with optional grouping
        function renderAssetsList() {
            const container = document.getElementById('assetsList');
            const countEl   = document.getElementById('assetCount');
            const groupBy   = document.getElementById('groupBySelect').value;

            if (assets.length === 0) {
                container.innerHTML = '<div class="empty-state">No assets found</div>';
                countEl.textContent = '0 assets';
                return;
            }

            countEl.textContent = `${assets.length} asset${assets.length !== 1 ? 's' : ''}`;

            if (!groupBy) {
                // Plain list
                container.innerHTML = assets.map(asset => renderAssetItem(asset)).join('');
                return;
            }

            // Build groups
            const groups = {};
            assets.forEach(asset => {
                let label;
                if (groupBy === 'type') {
                    label = asset.asset_type_name || '— No Type —';
                } else {
                    label = asset.asset_status_name || '— No Status —';
                }
                if (!groups[label]) groups[label] = [];
                groups[label].push(asset);
            });

            const sortedKeys = Object.keys(groups).sort((a, b) => {
                // Put "No Type/Status" last
                if (a.startsWith('—')) return 1;
                if (b.startsWith('—')) return -1;
                return a.localeCompare(b);
            });

            container.innerHTML = sortedKeys.map(label => `
                <div class="asset-group-header">
                    <span>${escapeHtml(label)}</span>
                    <span class="asset-group-count">${groups[label].length}</span>
                </div>
                ${groups[label].map(asset => renderAssetItem(asset)).join('')}
            `).join('');
        }

        function renderAssetItem(asset) {
            return `<div class="asset-item ${selectedAssetId == asset.id ? 'selected' : ''}" onclick="selectAsset(${asset.id})">
                <div class="asset-hostname">${escapeHtml(asset.hostname)}</div>
                <div class="asset-meta">
                    <span class="${asset.user_count > 0 ? 'asset-assigned' : 'asset-unassigned'}">
                        ${asset.user_count > 0 ? 'Assigned' : 'Unassigned'}
                    </span>
                    ${asset.asset_type_name ? `<span>${escapeHtml(asset.asset_type_name)}</span>` : ''}
                    ${asset.asset_status_name ? `<span>${escapeHtml(asset.asset_status_name)}</span>` : ''}
                </div>
            </div>`;
        }

        // Search assets with debounce
        function searchAssets() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const search = document.getElementById('assetSearch').value;
                loadAssets(search);
            }, 300);
        }

        // Select an asset and show details
        async function selectAsset(assetId) {
            selectedAssetId = assetId;
            selectedAsset = assets.find(a => a.id == assetId);
            renderAssetsList();

            if (!selectedAsset) return;

            const detailContainer = document.getElementById('assetDetail');
            detailContainer.innerHTML = `
                <div class="asset-detail-sticky">
                    <div class="asset-detail-header">
                        <h2 class="asset-detail-hostname">${escapeHtml(selectedAsset.hostname)}</h2>
                        <div class="asset-detail-subtitle">Service Tag: ${escapeHtml(selectedAsset.service_tag) || '-'}</div>
                        <div style="margin-top: 10px; display:flex; gap:8px;">
                            <button class="btn btn-outline btn-sm" onclick="openHistoryModal(${selectedAsset.id})">View History</button>
                            <button class="btn btn-edit btn-sm" onclick="openEditAssetModal(${selectedAsset.id})">
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align:-1px"><path d="M11.013 1.427a1.75 1.75 0 0 1 2.474 0l1.086 1.086a1.75 1.75 0 0 1 0 2.474l-8.61 8.61c-.21.21-.47.364-.756.445l-3.251.93a.75.75 0 0 1-.927-.928l.929-3.25c.081-.286.235-.547.445-.758l8.61-8.61Z" fill="currentColor"/></svg>
                                Edit
                            </button>
                        </div>
                        <div class="asset-assigned-bar" id="assignedBar">
                            <div class="asset-assigned-info" id="assignedInfo">
                                <span class="unassigned-text">Loading...</span>
                            </div>
                            <span id="assignButtons"></span>
                        </div>
                    </div>
                    <div class="asset-info-grid">
                        <div class="info-item">
                            <span class="info-label">Type</span>
                            <select class="info-value-select" onchange="updateAssetField('asset_type_id', this.value)">
                                <option value="">-- None --</option>
                                ${assetTypes.map(t => `<option value="${t.id}" ${t.id == selectedAsset.asset_type_id ? 'selected' : ''}>${escapeHtml(t.name)}</option>`).join('')}
                            </select>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status</span>
                            <select class="info-value-select" onchange="updateAssetField('asset_status_id', this.value)">
                                <option value="">-- None --</option>
                                ${assetStatusTypes.map(s => `<option value="${s.id}" ${s.id == selectedAsset.asset_status_id ? 'selected' : ''}>${escapeHtml(s.name)}</option>`).join('')}
                            </select>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Manufacturer</span>
                            <span class="info-value">${escapeHtml(selectedAsset.manufacturer) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Model</span>
                            <span class="info-value">${escapeHtml(selectedAsset.model) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">CPU</span>
                            <span class="info-value">${escapeHtml(selectedAsset.cpu_name) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">CPU Speed</span>
                            <span class="info-value">${escapeHtml(selectedAsset.speed) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Memory</span>
                            <span class="info-value">${escapeHtml(selectedAsset.memory) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Operating System</span>
                            <span class="info-value">${escapeHtml(selectedAsset.operating_system) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Feature Release</span>
                            <span class="info-value">${escapeHtml(selectedAsset.feature_release) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Build Number</span>
                            <span class="info-value">${escapeHtml(selectedAsset.build_number) || '-'}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">BIOS Version</span>
                            <span class="info-value">${escapeHtml(selectedAsset.bios_version) || '-'}</span>
                        </div>
                    </div>
                </div>
                <div class="asset-detail-scroll">
                    <div class="disks-section">
                        <div class="section-header">
                            <span class="section-title">Storage</span>
                        </div>
                        <div class="disks-grid" id="disksGrid">
                            <div class="loading"><div class="spinner"></div></div>
                        </div>
                    </div>
                    <div class="detail-tabs" id="detailTabs">
                        <button class="detail-tab active" onclick="switchDetailTab('devices')" data-dtab="devices">Devices <span class="tab-count" id="devicesCountBadge">...</span></button>
                        <button class="detail-tab" onclick="switchDetailTab('software')" data-dtab="software">Software <span class="tab-count" id="softwareCountBadge">...</span></button>
                    </div>
                    <div class="detail-tab-panel active" id="devicesPanel" data-dtab-panel="devices">
                        <div class="devices-search">
                            <input type="text" id="devicesSearch" placeholder="Filter devices..." oninput="filterDevices()" autocomplete="off">
                        </div>
                        <div class="devices-list" id="devicesList">
                            <div class="loading"><div class="spinner"></div></div>
                        </div>
                    </div>
                    <div class="detail-tab-panel" id="softwarePanel" data-dtab-panel="software">
                        <div class="sw-filter-tabs">
                            <button class="sw-filter-tab active" data-swfilter="apps" onclick="switchSwTab('apps')">Applications <span class="sw-tab-count" id="swCountApps">0</span></button>
                            <button class="sw-filter-tab" data-swfilter="components" onclick="switchSwTab('components')">Components <span class="sw-tab-count" id="swCountComponents">0</span></button>
                            <button class="sw-filter-tab" data-swfilter="" onclick="switchSwTab('')">All <span class="sw-tab-count" id="swCountAll">0</span></button>
                        </div>
                        <div class="software-list" id="installedSoftwareList">
                            <div class="loading"><div class="spinner"></div></div>
                        </div>
                    </div>
                </div>
            `;

            // Load assigned users, disks, devices, installed software, and (if matched) Intune data
            loadAssignedUsers(assetId);
            loadDisks(assetId);
            loadDevices(assetId);
            loadInstalledSoftware(assetId);
            loadIntuneDevice(assetId);
        }

        // Load assigned users for an asset
        async function loadAssignedUsers(assetId) {
            try {
                const response = await fetch(`${API_BASE}get_asset_users.php?asset_id=${assetId}`);
                const data = await response.json();

                const infoSpan = document.getElementById('assignedInfo');
                const buttonsSpan = document.getElementById('assignButtons');

                if (data.success) {
                    const user = data.users.length > 0 ? data.users[0] : null;

                    if (user) {
                        currentAssignedUserId = user.user_id;
                        infoSpan.innerHTML = `
                            <span class="user-name">${escapeHtml(user.display_name || 'Unknown')}</span>
                            <span class="user-email">${escapeHtml(user.email || '')}</span>
                            <span class="user-assigned-date">Assigned: ${formatDate(user.assigned_datetime)}</span>
                        `;
                        buttonsSpan.innerHTML = `
                            <button class="btn btn-primary btn-sm" onclick="reassignUser()">Re-assign</button>
                            <button class="btn btn-danger btn-sm" onclick="unassignUser(${user.user_id})">Remove</button>
                        `;
                    } else {
                        currentAssignedUserId = null;
                        infoSpan.innerHTML = '<span class="unassigned-text">Unassigned</span>';
                        buttonsSpan.innerHTML = `
                            <button class="btn btn-primary btn-sm" onclick="openAssignModal()">Assign</button>
                        `;
                    }
                } else {
                    infoSpan.innerHTML = '<span class="unassigned-text">Error loading assignment</span>';
                }
            } catch (error) {
                console.error('Error loading assigned users:', error);
            }
        }

        // Load disks for an asset
        async function loadDisks(assetId) {
            try {
                const response = await fetch(`${API_BASE}get_asset_disks.php?asset_id=${assetId}`);
                const data = await response.json();
                const container = document.getElementById('disksGrid');

                if (data.success && data.disks.length > 0) {
                    container.innerHTML = data.disks.map(disk => {
                        const pct = parseFloat(disk.used_percent) || 0;
                        const sizeGB = (disk.size_bytes / 1073741824).toFixed(1);
                        const freeGB = (disk.free_bytes / 1073741824).toFixed(1);
                        const usedGB = (sizeGB - freeGB).toFixed(1);
                        const level = pct >= 90 ? 'high' : pct >= 75 ? 'medium' : 'low';

                        return `<div class="disk-card">
                            <div class="disk-card-header">
                                <span class="disk-drive">${escapeHtml(disk.drive)}</span>
                                <span class="disk-label">${escapeHtml(disk.label || '')}</span>
                            </div>
                            <div class="disk-bar-container">
                                <div class="disk-bar-fill usage-${level}" data-pct="${pct}"></div>
                            </div>
                            <div class="disk-details">
                                <span>${usedGB} GB used of ${sizeGB} GB</span>
                                <span class="disk-percent usage-${level}">${pct}%</span>
                            </div>
                            <div class="disk-details" style="margin-top: 4px;">
                                <span>${freeGB} GB free</span>
                                <span>${escapeHtml(disk.file_system || '')}</span>
                            </div>
                        </div>`;
                    }).join('');
                    // Animate bars from 0 to actual width
                    requestAnimationFrame(() => {
                        container.querySelectorAll('.disk-bar-fill').forEach(bar => {
                            bar.style.width = bar.dataset.pct + '%';
                        });
                    });
                } else if (data.success) {
                    container.innerHTML = '<div class="empty-state" style="padding: 20px;">No disk data available</div>';
                }
            } catch (error) {
                console.error('Error loading disks:', error);
                document.getElementById('disksGrid').innerHTML = '<div class="empty-state" style="padding: 20px;">Error loading disks</div>';
            }
        }

        // Load devices for an asset
        async function loadDevices(assetId) {
            try {
                const response = await fetch(`${API_BASE}get_asset_devices.php?asset_id=${assetId}`);
                const data = await response.json();

                const badge = document.getElementById('devicesCountBadge');

                if (data.success && data.devices.length > 0) {
                    allDevices = data.devices;
                    badge.textContent = data.devices.length;
                    renderDevices(allDevices);
                } else {
                    allDevices = [];
                    badge.textContent = '0';
                    document.getElementById('devicesList').innerHTML = '<div class="empty-state" style="padding: 20px;">No device data available</div>';
                }
            } catch (error) {
                console.error('Error loading devices:', error);
                document.getElementById('devicesList').innerHTML = '<div class="empty-state" style="padding: 20px;">Error loading devices</div>';
            }
        }

        function renderDevices(devices) {
            const container = document.getElementById('devicesList');
            if (devices.length === 0) {
                container.innerHTML = '<div class="empty-state" style="padding: 20px;">No matching devices</div>';
                return;
            }

            const grouped = {};
            devices.forEach(d => {
                const cls = d.device_class || 'Other';
                if (!grouped[cls]) grouped[cls] = [];
                grouped[cls].push(d);
            });

            const classes = Object.keys(grouped).sort();
            let html = `<table class="devices-table">
                <thead><tr>
                    <th>Device</th>
                    <th>Manufacturer</th>
                    <th>Driver Version</th>
                    <th>Status</th>
                </tr></thead><tbody>`;

            classes.forEach(cls => {
                html += `<tr class="device-class-row"><td colspan="4">${escapeHtml(cls)} (${grouped[cls].length})</td></tr>`;
                grouped[cls].forEach(d => {
                    const statusClass = d.status === 'OK' ? 'device-status-ok' :
                        d.status === 'Error' ? 'device-status-error' :
                        d.status === 'Degraded' ? 'device-status-degraded' : '';
                    html += `<tr>
                        <td style="padding-left: 36px;">${escapeHtml(d.device_name)}</td>
                        <td>${escapeHtml(d.manufacturer || '-')}</td>
                        <td>${escapeHtml(d.driver_version || '-')}</td>
                        <td>${d.status ? `<span class="device-status ${statusClass}">${escapeHtml(d.status)}</span>` : '-'}</td>
                    </tr>`;
                });
            });

            html += '</tbody></table>';
            container.innerHTML = html;
        }

        function filterDevices() {
            const query = (document.getElementById('devicesSearch').value || '').toLowerCase();
            if (!query) {
                renderDevices(allDevices);
                return;
            }
            const filtered = allDevices.filter(d =>
                (d.device_name || '').toLowerCase().includes(query) ||
                (d.device_class || '').toLowerCase().includes(query) ||
                (d.manufacturer || '').toLowerCase().includes(query) ||
                (d.driver_version || '').toLowerCase().includes(query) ||
                (d.status || '').toLowerCase().includes(query)
            );
            renderDevices(filtered);
        }

        function switchDetailTab(tab) {
            document.querySelectorAll('.detail-tab').forEach(t => t.classList.toggle('active', t.dataset.dtab === tab));
            document.querySelectorAll('.detail-tab-panel').forEach(p => p.classList.toggle('active', p.dataset.dtabPanel === tab));
        }

        // Load Intune device data for this asset, if any. Renders a third tab when matched.
        async function loadIntuneDevice(assetId) {
            try {
                const response = await fetch(`../api/intune/get_intune_device.php?asset_id=${assetId}`);
                const data = await response.json();
                if (!data.success || !data.device) return;
                renderIntuneTab(data.device);
            } catch (e) {
                // Intune endpoint may not exist on older deployments — fail silently
            }
        }

        function renderIntuneTab(d) {
            const tabs = document.getElementById('detailTabs');
            const scrollContainer = tabs ? tabs.parentNode : null;
            if (!tabs || !scrollContainer) return;

            const tabBtn = document.createElement('button');
            tabBtn.className = 'detail-tab';
            tabBtn.dataset.dtab = 'intune';
            tabBtn.textContent = 'InTune';
            tabBtn.onclick = () => switchDetailTab('intune');
            tabs.appendChild(tabBtn);

            const panel = document.createElement('div');
            panel.className = 'detail-tab-panel';
            panel.dataset.dtabPanel = 'intune';
            panel.innerHTML = renderIntuneTabBody(d);
            scrollContainer.appendChild(panel);
        }

        function renderIntuneTabBody(d) {
            const totalGB = d.total_storage_bytes ? (d.total_storage_bytes / 1073741824).toFixed(1) : null;
            const freeGB  = d.free_storage_bytes  ? (d.free_storage_bytes  / 1073741824).toFixed(1) : null;
            const storage = (totalGB && freeGB) ? `${freeGB} GB free of ${totalGB} GB` : '-';

            const fields = [
                ['Compliance State',     d.compliance_state],
                ['Management State',     d.management_state],
                ['Owner Type',           d.managed_device_owner_type],
                ['Enrollment Type',      d.device_enrollment_type],
                ['Registration State',   d.device_registration_state],
                ['Enrolled',             d.enrolled_datetime ? formatDate(d.enrolled_datetime) : '-'],
                ['Last Check-in',        d.last_sync_datetime ? formatDateTime(d.last_sync_datetime) : '-'],
                ['Primary User',         d.user_display_name || '-'],
                ['User Principal Name',  d.user_principal_name || '-'],
                ['OS / Version',         (d.operating_system || '-') + (d.os_version ? ' ' + d.os_version : '')],
                ['Manufacturer',         d.manufacturer || '-'],
                ['Model',                d.model || '-'],
                ['Serial Number',        d.serial_number || '-'],
                ['Storage',              storage],
                ['Encrypted',            d.is_encrypted == 1 ? 'Yes' : (d.is_encrypted == 0 ? 'No' : '-')],
                ['Supervised',           d.is_supervised == 1 ? 'Yes' : (d.is_supervised == 0 ? 'No' : '-')],
                ['Jail Broken / Rooted', d.jail_broken || '-'],
                ['IMEI',                 d.imei || '-'],
                ['MEID',                 d.meid || '-'],
                ['Wi-Fi MAC',            d.wifi_mac_address || '-'],
                ['Ethernet MAC',         d.ethernet_mac_address || '-'],
                ['Azure AD Device ID',   d.azure_ad_device_id || '-'],
                ['Intune Device ID',     d.intune_id || '-'],
                ['Cached',               d.last_seen_local ? formatDateTime(d.last_seen_local) : '-'],
            ];

            return `<div class="asset-info-grid">${fields.map(([k, v]) => `
                <div class="info-item">
                    <span class="info-label">${escapeHtml(k)}</span>
                    <span class="info-value">${escapeHtml(v == null ? '-' : String(v))}</span>
                </div>`).join('')}</div>`;
        }

        // Load installed software for an asset
        async function loadInstalledSoftware(assetId) {
            activeSwFilter = 'apps';
            try {
                const response = await fetch(`${API_BASE}get_asset_software.php?asset_id=${assetId}`);
                const data = await response.json();

                if (data.success) {
                    allAssetSoftware = data.software;
                    updateSwTabCounts();
                    renderAssetSoftware();
                } else {
                    allAssetSoftware = [];
                    document.getElementById('softwareCountBadge').textContent = '0';
                    document.getElementById('installedSoftwareList').innerHTML = '<div class="empty-state" style="padding: 20px;">Error loading software</div>';
                }
            } catch (error) {
                console.error('Error loading installed software:', error);
                allAssetSoftware = [];
                document.getElementById('installedSoftwareList').innerHTML = '<div class="empty-state" style="padding: 20px;">Error loading software</div>';
                document.getElementById('softwareCountBadge').textContent = '0';
            }
        }

        function updateSwTabCounts() {
            const apps = allAssetSoftware.filter(s => !parseInt(s.system_component));
            const components = allAssetSoftware.filter(s => parseInt(s.system_component));
            document.getElementById('swCountApps').textContent = apps.length;
            document.getElementById('swCountComponents').textContent = components.length;
            document.getElementById('swCountAll').textContent = allAssetSoftware.length;
        }

        function switchSwTab(filter) {
            activeSwFilter = filter;
            document.querySelectorAll('.sw-filter-tab').forEach(tab => {
                tab.classList.toggle('active', tab.dataset.swfilter === filter);
            });
            renderAssetSoftware();
        }

        function renderAssetSoftware() {
            const container = document.getElementById('installedSoftwareList');
            const badge = document.getElementById('softwareCountBadge');

            let software = allAssetSoftware;
            if (activeSwFilter === 'apps') {
                software = software.filter(s => !parseInt(s.system_component));
            } else if (activeSwFilter === 'components') {
                software = software.filter(s => parseInt(s.system_component));
            }

            badge.textContent = software.length;

            if (software.length === 0) {
                container.innerHTML = '<div class="empty-state" style="padding: 20px;">No software inventory data for this asset</div>';
                return;
            }

            container.innerHTML = `
                <table class="software-table">
                    <thead>
                        <tr>
                            <th>Application</th>
                            <th>Publisher</th>
                            <th>Version</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${software.map(sw => `
                            <tr>
                                <td>${escapeHtml(sw.display_name)}</td>
                                <td>${escapeHtml(sw.publisher || '\u2014')}</td>
                                <td>${escapeHtml(sw.display_version || '\u2014')}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        // Open assign user modal
        function openAssignModal() {
            selectedUserForAssign = null;
            document.getElementById('userSearchInput').value = '';
            document.getElementById('userSearchResults').innerHTML = '<div class="empty-state" style="padding: 20px;">Type to search for users</div>';
            document.getElementById('assignBtn').disabled = true;
            document.getElementById('assignUserModal').classList.add('active');
            document.getElementById('userSearchInput').focus();
        }

        // Close assign modal
        function closeAssignModal() {
            document.getElementById('assignUserModal').classList.remove('active');
            selectedUserForAssign = null;
        }

        // Search users for assignment
        async function searchUsersForAssign() {
            const search = document.getElementById('userSearchInput').value;

            if (search.length < 2) {
                document.getElementById('userSearchResults').innerHTML = '<div class="empty-state" style="padding: 20px;">Type at least 2 characters to search</div>';
                return;
            }

            try {
                const response = await fetch(`${API_TICKETS}get_users.php?search=${encodeURIComponent(search)}`);
                const data = await response.json();

                const container = document.getElementById('userSearchResults');

                if (data.success && data.users.length > 0) {
                    container.innerHTML = data.users.map(user => `
                        <div class="user-search-item ${selectedUserForAssign == user.id ? 'selected' : ''}" onclick="selectUserForAssign(${user.id}, '${escapeHtml(user.display_name)}')">
                            <div class="user-search-name">${escapeHtml(user.display_name || 'Unknown')}</div>
                            <div class="user-search-email">${escapeHtml(user.email || '')}</div>
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = '<div class="empty-state" style="padding: 20px;">No users found</div>';
                }
            } catch (error) {
                console.error('Error searching users:', error);
            }
        }

        // Select a user for assignment
        function selectUserForAssign(userId, userName) {
            selectedUserForAssign = userId;
            document.getElementById('assignBtn').disabled = false;

            // Update UI to show selection
            document.querySelectorAll('.user-search-item').forEach(item => {
                item.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }

        // Re-assign: open the assign modal (will remove current user on confirm)
        function reassignUser() {
            openAssignModal();
        }

        // Confirm user assignment (handles both assign and re-assign)
        async function confirmAssignUser() {
            if (!selectedUserForAssign || !selectedAssetId) return;

            try {
                const previousUserId = currentAssignedUserId;

                // If re-assigning, remove current user first (skip audit, assign will log it)
                if (previousUserId) {
                    await fetch(API_BASE + 'unassign_asset_user.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            asset_id: selectedAssetId,
                            user_id: previousUserId,
                            skip_audit: true
                        })
                    });
                }

                const assignBody = {
                    asset_id: selectedAssetId,
                    user_id: selectedUserForAssign
                };
                if (previousUserId) {
                    assignBody.previous_user_id = previousUserId;
                }

                const response = await fetch(API_BASE + 'assign_asset_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(assignBody)
                });
                const data = await response.json();

                if (data.success) {
                    closeAssignModal();
                    // Refresh the asset details and list
                    loadAssets(document.getElementById('assetSearch').value);
                    selectAsset(selectedAssetId);
                } else {
                    alert('Error assigning user: ' + data.error);
                }
            } catch (error) {
                console.error('Error assigning user:', error);
                alert('Error assigning user');
            }
        }

        // Unassign a user from the asset
        async function unassignUser(userId) {
            if (!confirm('Are you sure you want to remove this user from the asset?')) return;

            try {
                const response = await fetch(API_BASE + 'unassign_asset_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        asset_id: selectedAssetId,
                        user_id: userId
                    })
                });
                const data = await response.json();

                if (data.success) {
                    // Refresh the asset details and list
                    loadAssets(document.getElementById('assetSearch').value);
                    selectAsset(selectedAssetId);
                } else {
                    alert('Error removing user: ' + data.error);
                }
            } catch (error) {
                console.error('Error removing user:', error);
                alert('Error removing user');
            }
        }

        // Escape HTML for safe display
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Format date for display
        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
        }

        // Close modal on outside click
        document.getElementById('assignUserModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAssignModal();
            }
        });

        // Asset History functions
        async function openHistoryModal(assetId) {
            document.getElementById('assetHistoryModal').classList.add('active');
            document.getElementById('historyModalBody').innerHTML = '<div class="loading"><div class="spinner"></div></div>';

            try {
                const response = await fetch(`${API_BASE}get_asset_history.php?asset_id=${assetId}`);
                const data = await response.json();

                if (data.success) {
                    renderHistory(data.history);
                } else {
                    document.getElementById('historyModalBody').innerHTML =
                        '<div class="empty-state" style="padding: 20px;">Error loading history: ' + escapeHtml(data.error) + '</div>';
                }
            } catch (error) {
                document.getElementById('historyModalBody').innerHTML =
                    '<div class="empty-state" style="padding: 20px;">Failed to load history</div>';
            }
        }

        function renderHistory(history) {
            const container = document.getElementById('historyModalBody');

            if (history.length === 0) {
                container.innerHTML = '<div class="empty-state" style="padding: 20px;">No history recorded for this asset</div>';
                return;
            }

            let html = `<table class="history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Field</th>
                        <th>Change</th>
                        <th>Analyst</th>
                    </tr>
                </thead>
                <tbody>`;

            history.forEach(entry => {
                const oldVal = entry.old_value ? escapeHtml(entry.old_value) : '<em style="color:#999;">None</em>';
                const newVal = entry.new_value ? escapeHtml(entry.new_value) : '<em style="color:#999;">None</em>';

                html += `<tr>
                    <td class="history-meta">${formatDateTime(entry.created_datetime)}</td>
                    <td><span class="history-field-badge">${escapeHtml(entry.field_name)}</span></td>
                    <td>
                        <span class="history-value-old">${oldVal}</span>
                        <span class="history-arrow">&rarr;</span>
                        <span class="history-value-new">${newVal}</span>
                    </td>
                    <td class="history-meta">${escapeHtml(entry.analyst_name || 'Unknown')}</td>
                </tr>`;
            });

            html += '</tbody></table>';
            container.innerHTML = html;
        }

        function formatDateTime(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString + 'Z');
            return date.toLocaleDateString('en-GB', {
                day: '2-digit', month: 'short', year: 'numeric'
            }) + ' ' + date.toLocaleTimeString('en-GB', {
                hour: '2-digit', minute: '2-digit'
            });
        }

        function closeHistoryModal() {
            document.getElementById('assetHistoryModal').classList.remove('active');
        }

        document.getElementById('assetHistoryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeHistoryModal();
            }
        });

        /* ─────────────────────────────────────────────
           Add Asset Manually
        ───────────────────────────────────────────── */

        function openAddAssetModal() {
            // Populate type / status dropdowns from already-loaded lists
            const typeSelect = document.getElementById('aa_asset_type_id');
            const statusSelect = document.getElementById('aa_asset_status_id');

            typeSelect.innerHTML = '<option value="">-- None --</option>' +
                assetTypes.map(t => `<option value="${t.id}">${escapeHtml(t.name)}</option>`).join('');
            statusSelect.innerHTML = '<option value="">-- None --</option>' +
                assetStatusTypes.map(s => `<option value="${s.id}">${escapeHtml(s.name)}</option>`).join('');

            // Clear all inputs
            ['aa_hostname','aa_service_tag','aa_manufacturer','aa_model',
             'aa_cpu_name','aa_speed','aa_memory','aa_bios_version',
             'aa_operating_system','aa_feature_release','aa_build_number'].forEach(id => {
                const el = document.getElementById(id);
                if (el) { el.value = ''; el.classList.remove('invalid'); }
            });
            typeSelect.value = '';
            statusSelect.value = '';

            // Clear disk rows
            clearDiskRows('aa');

            document.getElementById('addAssetError').style.display = 'none';
            document.getElementById('saveAssetBtn').disabled = false;
            document.getElementById('addAssetModal').classList.add('active');
            document.getElementById('aa_hostname').focus();
        }

        function closeAddAssetModal() {
            document.getElementById('addAssetModal').classList.remove('active');
        }

        document.getElementById('addAssetModal').addEventListener('click', function(e) {
            if (e.target === this) closeAddAssetModal();
        });

        async function saveNewAsset() {
            const hostnameEl = document.getElementById('aa_hostname');
            const hostname = hostnameEl.value.trim();

            // Validate
            if (!hostname) {
                hostnameEl.classList.add('invalid');
                hostnameEl.focus();
                showAddAssetError('Hostname is required.');
                return;
            }
            hostnameEl.classList.remove('invalid');

            document.getElementById('saveAssetBtn').disabled = true;
            document.getElementById('addAssetError').style.display = 'none';

            const payload = {
                hostname:          hostname,
                service_tag:       document.getElementById('aa_service_tag').value.trim(),
                manufacturer:      document.getElementById('aa_manufacturer').value.trim(),
                model:             document.getElementById('aa_model').value.trim(),
                cpu_name:          document.getElementById('aa_cpu_name').value.trim(),
                speed:             document.getElementById('aa_speed').value.trim(),
                memory:            document.getElementById('aa_memory').value.trim(),
                bios_version:      document.getElementById('aa_bios_version').value.trim(),
                operating_system:  document.getElementById('aa_operating_system').value.trim(),
                feature_release:   document.getElementById('aa_feature_release').value.trim(),
                build_number:      document.getElementById('aa_build_number').value.trim(),
                asset_type_id:     document.getElementById('aa_asset_type_id').value,
                asset_status_id:   document.getElementById('aa_asset_status_id').value,
                disks:             collectDiskRows('aa'),
            };

            try {
                const response = await fetch(API_BASE + 'create_asset.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();

                if (data.success) {
                    closeAddAssetModal();
                    await loadAssets(document.getElementById('assetSearch').value);
                    // Select the newly created asset
                    selectAsset(data.asset_id);
                } else {
                    showAddAssetError(data.error || 'Failed to create asset.');
                    document.getElementById('saveAssetBtn').disabled = false;
                }
            } catch (err) {
                showAddAssetError('Network error. Please try again.');
                document.getElementById('saveAssetBtn').disabled = false;
            }
        }

        function showAddAssetError(msg) {
            const el = document.getElementById('addAssetError');
            el.textContent = msg;
            el.style.display = 'block';
        }

        /* ─────────────────────────────────────────────
           Edit Asset
        ───────────────────────────────────────────── */

        let editingAssetId = null;

        function openEditAssetModal(assetId) {
            const asset = assets.find(a => a.id == assetId);
            if (!asset) return;
            editingAssetId = assetId;

            // Populate type / status dropdowns
            const typeSelect   = document.getElementById('ea_asset_type_id');
            const statusSelect = document.getElementById('ea_asset_status_id');
            typeSelect.innerHTML = '<option value="">-- None --</option>' +
                assetTypes.map(t => `<option value="${t.id}" ${t.id == asset.asset_type_id ? 'selected' : ''}>${escapeHtml(t.name)}</option>`).join('');
            statusSelect.innerHTML = '<option value="">-- None --</option>' +
                assetStatusTypes.map(s => `<option value="${s.id}" ${s.id == asset.asset_status_id ? 'selected' : ''}>${escapeHtml(s.name)}</option>`).join('');

            // Pre-fill all fields
            const map = {
                ea_hostname:         asset.hostname         || '',
                ea_service_tag:      asset.service_tag      || '',
                ea_manufacturer:     asset.manufacturer     || '',
                ea_model:            asset.model            || '',
                ea_cpu_name:         asset.cpu_name         || '',
                ea_speed:            asset.speed            || '',
                ea_memory:           asset.memory           || '',
                ea_bios_version:     asset.bios_version     || '',
                ea_operating_system: asset.operating_system || '',
                ea_feature_release:  asset.feature_release  || '',
                ea_build_number:     asset.build_number     || '',
            };
            Object.entries(map).forEach(([id, val]) => {
                const el = document.getElementById(id);
                if (el) { el.value = val; el.classList.remove('invalid'); }
            });

            // Load existing manual disks for this asset
            clearDiskRows('ea');
            loadDisksForEdit(assetId, 'ea');

            document.getElementById('editAssetError').style.display = 'none';
            document.getElementById('updateAssetBtn').disabled = false;
            document.getElementById('editAssetModal').classList.add('active');
            document.getElementById('ea_hostname').focus();
        }

        function closeEditAssetModal() {
            document.getElementById('editAssetModal').classList.remove('active');
            editingAssetId = null;
        }

        document.getElementById('editAssetModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditAssetModal();
        });

        async function saveEditedAsset() {
            const hostnameEl = document.getElementById('ea_hostname');
            const hostname   = hostnameEl.value.trim();

            if (!hostname) {
                hostnameEl.classList.add('invalid');
                hostnameEl.focus();
                showEditAssetError('Hostname is required.');
                return;
            }
            hostnameEl.classList.remove('invalid');

            document.getElementById('updateAssetBtn').disabled = true;
            document.getElementById('editAssetError').style.display = 'none';

            const payload = {
                asset_id:          editingAssetId,
                hostname:          hostname,
                service_tag:       document.getElementById('ea_service_tag').value.trim(),
                manufacturer:      document.getElementById('ea_manufacturer').value.trim(),
                model:             document.getElementById('ea_model').value.trim(),
                cpu_name:          document.getElementById('ea_cpu_name').value.trim(),
                speed:             document.getElementById('ea_speed').value.trim(),
                memory:            document.getElementById('ea_memory').value.trim(),
                bios_version:      document.getElementById('ea_bios_version').value.trim(),
                operating_system:  document.getElementById('ea_operating_system').value.trim(),
                feature_release:   document.getElementById('ea_feature_release').value.trim(),
                build_number:      document.getElementById('ea_build_number').value.trim(),
                asset_type_id:     document.getElementById('ea_asset_type_id').value,
                asset_status_id:   document.getElementById('ea_asset_status_id').value,
                disks:             collectDiskRows('ea'),
            };

            try {
                const response = await fetch(API_BASE + 'update_asset.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();

                if (data.success) {
                    closeEditAssetModal();
                    await loadAssets(document.getElementById('assetSearch').value);
                    selectAsset(editingAssetId);
                } else {
                    showEditAssetError(data.error || 'Failed to update asset.');
                    document.getElementById('updateAssetBtn').disabled = false;
                }
            } catch (err) {
                showEditAssetError('Network error. Please try again.');
                document.getElementById('updateAssetBtn').disabled = false;
            }
        }

        function showEditAssetError(msg) {
            const el = document.getElementById('editAssetError');
            el.textContent = msg;
            el.style.display = 'block';
        }

        /* ─────────────────────────────────────────────
           Disk rows helpers (shared by Add & Edit)
           prefix: 'aa' for Add modal, 'ea' for Edit modal
        ───────────────────────────────────────────── */

        let diskRowCounter = 0;

        function addDiskRow(prefix, data = {}) {
            const container = document.getElementById(`${prefix}_disk_rows`);
            const emptyHint = document.getElementById(`${prefix}_disk_empty`);
            if (emptyHint) emptyHint.style.display = 'none';

            const id = ++diskRowCounter;

            // Convert bytes → GB for display if coming from DB
            const sizeGB = data.size_bytes ? (data.size_bytes / 1073741824).toFixed(0) : '';
            const freeGB = data.free_bytes  ? (data.free_bytes  / 1073741824).toFixed(0) : '';

            const row = document.createElement('div');
            row.className = 'disk-row';
            row.dataset.rowId = id;
            row.innerHTML = `
                <input type="text"   class="form-input" placeholder="C:" data-field="drive"       value="${escapeHtml(data.drive || '')}" autocomplete="off">
                <input type="text"   class="form-input" placeholder="Windows" data-field="label"  value="${escapeHtml(data.label || '')}" autocomplete="off">
                <input type="text"   class="form-input" placeholder="NTFS" data-field="file_system" value="${escapeHtml(data.file_system || '')}" autocomplete="off">
                <input type="number" class="form-input" placeholder="256"  data-field="size_gb"   value="${sizeGB}" min="0" autocomplete="off">
                <input type="number" class="form-input" placeholder="128"  data-field="free_gb"   value="${freeGB}" min="0" autocomplete="off">
                <button type="button" class="btn-remove-disk" onclick="removeDiskRow(this, '${prefix}')" title="Remove">&times;</button>
            `;
            container.appendChild(row);
        }

        function removeDiskRow(btn, prefix) {
            const row = btn.closest('.disk-row');
            row.remove();
            const container = document.getElementById(`${prefix}_disk_rows`);
            const emptyHint = document.getElementById(`${prefix}_disk_empty`);
            if (emptyHint && container.querySelectorAll('.disk-row').length === 0) {
                emptyHint.style.display = '';
            }
        }

        function clearDiskRows(prefix) {
            const container = document.getElementById(`${prefix}_disk_rows`);
            if (!container) return;
            container.querySelectorAll('.disk-row').forEach(r => r.remove());
            const emptyHint = document.getElementById(`${prefix}_disk_empty`);
            if (emptyHint) emptyHint.style.display = '';
        }

        function collectDiskRows(prefix) {
            const rows = document.querySelectorAll(`#${prefix}_disk_rows .disk-row`);
            const disks = [];
            rows.forEach(row => {
                const drive       = row.querySelector('[data-field="drive"]').value.trim();
                const label       = row.querySelector('[data-field="label"]').value.trim();
                const file_system = row.querySelector('[data-field="file_system"]').value.trim();
                const sizeGB      = parseFloat(row.querySelector('[data-field="size_gb"]').value) || 0;
                const freeGB      = parseFloat(row.querySelector('[data-field="free_gb"]').value) || 0;

                if (!drive && !sizeGB) return; // skip empty rows

                const size_bytes = sizeGB ? Math.round(sizeGB * 1073741824) : null;
                const free_bytes = freeGB ? Math.round(freeGB * 1073741824) : null;

                disks.push({ drive, label, file_system, size_bytes, free_bytes });
            });
            return disks;
        }

        async function loadDisksForEdit(assetId, prefix) {
            try {
                const res  = await fetch(`${API_BASE}get_asset_disks.php?asset_id=${assetId}`);
                const data = await res.json();
                if (data.success && data.disks.length > 0) {
                    // Only pre-fill manually-entered disks; agent disks are read-only in detail view
                    const manualDisks = data.disks.filter(d => d.source === 'manual' || !d.source);
                    manualDisks.forEach(d => addDiskRow(prefix, d));
                }
            } catch (e) { /* silently skip */ }
        }

        /* ═══════════════════════════════════════════════
           EXPORT  (Excel via SheetJS, PDF via jsPDF)
        ═══════════════════════════════════════════════ */

        async function exportAssets(format) {
            if (!assets || assets.length === 0) {
                alert('No assets to export.');
                return;
            }

            const scope = document.getElementById('exportScopeSelect').value;

            // Fetch full detail (disks + assigned user) for every visible asset
            const fullData = await fetchFullAssetData(assets);

            if (scope === 'all') {
                const rows = buildRows(fullData);
                if (format === 'excel') exportExcel([{ title: 'All Assets', rows }]);
                else                    exportPDF  ([{ title: 'All Assets', rows }]);

            } else {
                // Group by type or status
                const groupKey  = scope === 'type'   ? 'asset_type_name'   : 'asset_status_name';
                const groupLabel= scope === 'type'   ? 'Asset Type'        : 'Asset Status';
                const groups    = {};
                fullData.forEach(a => {
                    const k = a[groupKey] || '— No ' + groupLabel + ' —';
                    if (!groups[k]) groups[k] = [];
                    groups[k].push(a);
                });
                const sheets = Object.keys(groups).sort((a,b)=>{
                    if (a.startsWith('—')) return 1;
                    if (b.startsWith('—')) return -1;
                    return a.localeCompare(b);
                }).map(k => ({ title: k, rows: buildRows(groups[k]) }));

                if (format === 'excel') exportExcel(sheets);
                else                    exportPDF  (sheets);
            }
        }

        /* Fetch disks + assigned user for all assets in parallel (batched) */
        async function fetchFullAssetData(assetList) {
            const BATCH = 10;
            const result = [...assetList]; // copy
            for (let i = 0; i < result.length; i += BATCH) {
                const slice = result.slice(i, i + BATCH);
                await Promise.all(slice.map(async (asset) => {
                    try {
                        const [diskRes, userRes] = await Promise.all([
                            fetch(`${API_BASE}get_asset_disks.php?asset_id=${asset.id}`),
                            fetch(`${API_BASE}get_asset_users.php?asset_id=${asset.id}`)
                        ]);
                        const diskData = await diskRes.json();
                        const userData = await userRes.json();
                        asset._disks = (diskData.success && diskData.disks) ? diskData.disks : [];
                        asset._user  = (userData.success && userData.users && userData.users[0])
                                       ? userData.users[0] : null;
                    } catch(e) {
                        asset._disks = [];
                        asset._user  = null;
                    }
                }));
            }
            return result;
        }

        /* Build flat row array for one group */
        function buildRows(assetList) {
            return assetList.map(a => {
                const mem  = a.memory  ? (a.memory  / 1073741824).toFixed(1) + ' GB' : '-';
                const spd  = a.speed   ? (a.speed   / 1000000000).toFixed(2) + ' GHz' : '-';
                const user = a._user   ? (a._user.display_name || '') + (a._user.email ? ' <' + a._user.email + '>' : '') : 'Unassigned';
                const diskStr = a._disks.length
                    ? a._disks.map(d => {
                        const sz  = d.size_bytes ? (d.size_bytes / 1073741824).toFixed(0) + 'GB' : '?';
                        const fr  = d.free_bytes  ? (d.free_bytes  / 1073741824).toFixed(0) + 'GB free' : '';
                        return `${d.drive || ''} ${sz}${fr ? ' / ' + fr : ''} ${d.file_system || ''}`.trim();
                      }).join(' | ')
                    : '-';
                return {
                    'Hostname':         a.hostname        || '-',
                    'Asset Type':       a.asset_type_name || '-',
                    'Asset Status':     a.asset_status_name || '-',
                    'Assigned To':      user,
                    'Manufacturer':     a.manufacturer    || '-',
                    'Model':            a.model           || '-',
                    'Service Tag':      a.service_tag     || '-',
                    'CPU':              a.cpu_name        || '-',
                    'CPU Speed':        spd,
                    'Memory':           mem,
                    'OS':               a.operating_system || '-',
                    'Feature Release':  a.feature_release || '-',
                    'Build Number':     a.build_number    || '-',
                    'BIOS Version':     a.bios_version    || '-',
                    'Storage':          diskStr,
                };
            });
        }

        /* ── Excel export ── */
        function exportExcel(sheets) {
            const wb = XLSX.utils.book_new();

            // Summary sheet
            const summaryData = [['Sheet Name', 'Asset Count']];
            sheets.forEach(s => summaryData.push([s.title, s.rows.length]));
            const summaryWs = XLSX.utils.aoa_to_sheet(summaryData);
            summaryWs['!cols'] = [{ wch: 35 }, { wch: 14 }];
            // Style header row
            ['A1','B1'].forEach(ref => {
                if (summaryWs[ref]) {
                    summaryWs[ref].s = { font: { bold: true }, fill: { fgColor: { rgb: '1D7044' } } };
                }
            });
            XLSX.utils.book_append_sheet(wb, summaryWs, 'Summary');

            sheets.forEach(({ title, rows }) => {
                if (rows.length === 0) return;
                const ws = XLSX.utils.json_to_sheet(rows);

                // Column widths
                const colWidths = {
                    'Hostname': 22, 'Asset Type': 16, 'Asset Status': 16,
                    'Assigned To': 30, 'Manufacturer': 14, 'Model': 18,
                    'Service Tag': 14, 'CPU': 28, 'CPU Speed': 12,
                    'Memory': 10, 'OS': 20, 'Feature Release': 16,
                    'Build Number': 16, 'BIOS Version': 14, 'Storage': 40
                };
                ws['!cols'] = Object.values(colWidths).map(w => ({ wch: w }));

                // Safe sheet name (max 31 chars, no special chars)
                const safeName = title.replace(/[:\\/?*\[\]]/g, '').substring(0, 31);
                XLSX.utils.book_append_sheet(wb, ws, safeName || 'Sheet');
            });

            const ts  = new Date().toISOString().slice(0,10);
            XLSX.writeFile(wb, `assets_export_${ts}.xlsx`);
        }

        /* ── PDF export ── */
        function exportPDF(sheets) {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });

            const COLS = ['Hostname','Asset Type','Asset Status','Assigned To','Manufacturer','Model','Service Tag','CPU','Memory','OS','Build Number','Storage'];
            const colWidths = [28, 20, 20, 32, 22, 22, 18, 35, 16, 28, 22, 40];

            let firstPage = true;
            sheets.forEach(({ title, rows }) => {
                if (rows.length === 0) return;
                if (!firstPage) doc.addPage();
                firstPage = false;

                // Section title
                doc.setFontSize(13);
                doc.setTextColor(30, 112, 68);
                doc.setFont(undefined, 'bold');
                doc.text(title, 14, 16);

                doc.setFontSize(9);
                doc.setTextColor(100);
                doc.setFont(undefined, 'normal');
                doc.text(`${rows.length} asset${rows.length !== 1 ? 's' : ''}  ·  Exported ${new Date().toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'})}`, 14, 21);

                const body = rows.map(r => COLS.map(c => r[c] || '-'));

                doc.autoTable({
                    head: [COLS],
                    body,
                    startY: 25,
                    styles: {
                        fontSize: 7.5,
                        cellPadding: 2,
                        overflow: 'linebreak',
                        valign: 'top',
                        lineColor: [220, 220, 220],
                        lineWidth: 0.2
                    },
                    headStyles: {
                        fillColor: [29, 112, 68],
                        textColor: 255,
                        fontStyle: 'bold',
                        fontSize: 7.5
                    },
                    alternateRowStyles: { fillColor: [245, 250, 247] },
                    columnStyles: Object.fromEntries(COLS.map((_, i) => [i, { cellWidth: colWidths[i] }])),
                    margin: { left: 14, right: 14 },
                    didDrawPage: (hookData) => {
                        // Footer
                        const pg = doc.internal.getCurrentPageInfo().pageNumber;
                        doc.setFontSize(7);
                        doc.setTextColor(160);
                        doc.text(`Page ${pg}`, doc.internal.pageSize.width - 20, doc.internal.pageSize.height - 5);
                        doc.text('Asset Management Export', 14, doc.internal.pageSize.height - 5);
                    }
                });
            });

            const ts = new Date().toISOString().slice(0,10);
            doc.save(`assets_export_${ts}.pdf`);
        }
    </script>
</body>
</html>