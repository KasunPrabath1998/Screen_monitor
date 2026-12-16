<?php
date_default_timezone_set('Asia/Colombo');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SERP Server Monitor</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230f172a'/%3E%3Cpath d='M12 36h10l6-16 8 28 6-12h10' fill='none' stroke='%2322c55e' stroke-width='5' stroke-linecap='round' stroke-linejoin='round'/%3E%3Ccircle cx='50' cy='16' r='5' fill='%2338bdf8'/%3E%3C/svg%3E">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        background: #0f172a;
        color: #e2e8f0;
        padding: 18px;
        min-height: 100vh;
    }
    .topbar, .summary-grid, .net-bar, .server-grid, .log-panel {
        position: relative;
        z-index: 1;
    }
    .topbar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 14px 18px;
        margin-bottom: 16px;
    }
    .title-area h1 {
        font-size: 20px;
        font-weight: 700;
        color: #f8fafc;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .live-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #22c55e;
        display: inline-block;
        animation: pulse 1.5s infinite;
    }
    .sub-info {
        font-size: 12px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    select, button {
        background: #0f172a;
        color: #e2e8f0;
        border: 1px solid #475569;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 12.5px;
        cursor: pointer;
    }
    #toneSelect { max-width: 195px; }
    button:hover, select:hover { border-color: #38bdf8; }
    button.primary { background: #0284c7; border-color: #0284c7; color: #fff; font-weight: 600; }
    button.primary:hover { background: #0369a1; }
    button.active-sound { background: #15803d; border-color: #22c55e; color: #fff; }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .sum-card {
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 12px 16px;
    }
    .sum-label { font-size: 12px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
    .sum-val { font-size: 26px; font-weight: 700; margin-top: 4px; }
    .c-online { color: #4ade80; }
    .c-slow { color: #facc15; }
    .c-hung { color: #fb923c; }
    .c-down { color: #f87171; }
    .c-blue { color: #38bdf8; }

    .net-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        background: #1e293b;
        border: 1px solid #334155;
        border-left: 5px solid #22c55e;
        border-radius: 10px;
        padding: 10px 16px;
        margin-bottom: 14px;
        font-size: 13px;
    }
    .net-bar.net-slow { border-left-color: #eab308; }
    .net-bar.net-hung { border-left-color: #f97316; background: #271a12; }
    .net-bar.net-down { border-left-color: #ef4444; background: #2a1418; }

    .server-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    .srv-card {
        background: #1e293b;
        border: 1px solid #334155;
        border-left: 5px solid #4ade80;
        border-radius: 10px;
        padding: 14px 16px;
        transition: transform 0.15s;
    }
    .srv-card.status-online { border-left-color: #22c55e; }
    .srv-card.status-slow { border-left-color: #eab308; }
    .srv-card.status-hung { border-left-color: #f97316; background: #271a12; }
    .srv-card.status-down { border-left-color: #ef4444; background: #2a1418; animation: alertBorder 1.2s infinite; }

    .srv-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 6px;
    }
    .srv-name {
        font-size: 17px;
        font-weight: 700;
        color: #f8fafc;
        text-transform: uppercase;
    }
    .badge {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 12px;
        letter-spacing: 0.4px;
    }
    .badge-online { background: rgba(34,197,94,0.18); color: #4ade80; border: 1px solid rgba(34,197,94,0.4); }
    .badge-slow { background: rgba(234,179,8,0.18); color: #facc15; border: 1px solid rgba(234,179,8,0.4); }
    .badge-hung { background: rgba(249,115,22,0.22); color: #fb923c; border: 1px solid rgba(249,115,22,0.5); }
    .badge-down { background: rgba(239,68,68,0.25); color: #fca5a5; border: 1px solid rgba(239,68,68,0.6); }

    .srv-url {
        font-size: 12px;
        color: #94a3b8;
        margin-bottom: 12px;
        word-break: break-all;
    }
    .srv-url a { color: #7dd3fc; text-decoration: none; }
    .srv-url a:hover { text-decoration: underline; }

    .speed-row {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        margin-bottom: 6px;
    }
    .speed-big { font-size: 26px; font-weight: 700; }
    .speed-meta { font-size: 12px; color: #94a3b8; }

    .bar-bg {
        width: 100%;
        height: 6px;
        background: #0f172a;
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 10px;
    }
    .bar-fill {
        height: 100%;
        transition: width 0.3s;
    }

    .gauge-wrap {
        display: flex;
        justify-content: center;
        margin: 4px 0 8px 0;
    }
    .gauge-needle {
        transition: transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .spark-wrap {
        background: #0f172a;
        border-radius: 6px;
        padding: 6px;
        height: 46px;
        margin-bottom: 8px;
    }
    .srv-reason {
        font-size: 12px;
        color: #cbd5e1;
        min-height: 16px;
    }

    .log-panel {
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 14px 16px;
    }
    .log-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        font-size: 14px;
        font-weight: 600;
    }
    .log-list {
        max-height: 180px;
        overflow-y: auto;
        font-family: Consolas, monospace;
        font-size: 12px;
        background: #0f172a;
        padding: 10px;
        border-radius: 6px;
    }
    .log-item { padding: 3px 0; border-bottom: 1px solid #1e293b; }
    .log-empty { color: #64748b; }

    .modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.7);
        justify-content: center;
        align-items: center;
        padding: 16px;
        z-index: 99;
    }
    .modal-box {
        background: #1e293b;
        border: 1px solid #475569;
        border-radius: 10px;
        width: 100%;
        max-width: 1060px;
        max-height: 85vh;
        display: flex;
        flex-direction: column;
        padding: 18px;
    }
    .modal-body {
        overflow-y: auto;
        margin: 12px 0;
    }
    .srv-edit-row {
        display: grid;
        grid-template-columns: 82px 1fr 122px 82px 80px 90px 68px 64px 64px 36px;
        gap: 8px;
        margin-bottom: 8px;
        align-items: center;
    }
    .sms-edit-row {
        display: grid;
        grid-template-columns: 1fr 1fr 150px 36px;
        gap: 8px;
        margin-bottom: 8px;
        align-items: center;
    }
    .sms-edit-row input, .sms-edit-row select {
        background: #0f172a;
        border: 1px solid #475569;
        color: #f8fafc;
        padding: 6px 8px;
        border-radius: 5px;
        font-size: 13px;
        width: 100%;
    }
    .srv-edit-row input, .srv-edit-row select {
        background: #0f172a;
        border: 1px solid #475569;
        color: #f8fafc;
        padding: 6px 8px;
        border-radius: 5px;
        font-size: 13px;
        width: 100%;
    }
    .btn-del {
        background: #7f1d1d;
        border-color: #dc2626;
        color: #fff;
        padding: 6px 0;
        text-align: center;
    }

    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.3; }
    }
    @keyframes alertBorder {
        0%, 100% { border-color: #ef4444; }
        50% { border-color: #7f1d1d; }
    }
    .req-arrows {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #0f172a;
        border: 1px solid #334155;
        padding: 2px 8px;
        border-radius: 6px;
    }
    .req-arrow {
        display: inline-block;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
        transition: color 0.3s;
    }
    .req-arrow.up.active {
        animation: reqFlashUp 0.9s ease-out forwards;
    }
    .req-arrow.down.active {
        animation: reqFlashDown 0.9s ease-out 0.45s forwards;
    }
    @keyframes reqFlashUp {
        0% { color: #22c55e; text-shadow: 0 0 8px #22c55e; transform: scale(1.25); }
        60% { color: #22c55e; text-shadow: 0 0 6px #22c55e; transform: scale(1.1); }
        100% { color: #475569; text-shadow: none; transform: scale(1); }
    }
    @keyframes reqFlashDown {
        0% { color: #ef4444; text-shadow: 0 0 8px #ef4444; transform: scale(1.25); }
        60% { color: #ef4444; text-shadow: 0 0 6px #ef4444; transform: scale(1.1); }
        100% { color: #475569; text-shadow: none; transform: scale(1); }
    }
    body.tv-fullscreen {
        padding: 10px 14px;
        height: 100vh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    body.tv-fullscreen .topbar,
    body.tv-fullscreen .summary-grid,
    body.tv-fullscreen .log-panel {
        display: none !important;
    }
    body.tv-fullscreen .net-bar {
        flex-shrink: 0;
        margin-bottom: 10px;
        padding: 8px 14px;
    }
    body.tv-fullscreen .server-grid {
        flex: 1;
        min-height: 0;
        margin-bottom: 0;
        gap: 10px;
        align-content: stretch;
    }
    body.tv-fullscreen .srv-card {
        padding: 8px 10px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 0;
        overflow: hidden;
    }
    body.tv-fullscreen .srv-header { margin-bottom: 2px; }
    body.tv-fullscreen .srv-name { font-size: 14px; }
    body.tv-fullscreen .srv-url { margin-bottom: 2px; font-size: 10px; }
    body.tv-fullscreen .gauge-wrap { margin: 0; flex: 1; min-height: 0; align-items: center; }
    body.tv-fullscreen .gauge-wrap svg { width: 100%; height: 100%; max-width: 195px; max-height: 165px; }
    body.tv-fullscreen .speed-row { margin-top: 2px; }
    body.tv-fullscreen .speed-meta { font-size: 10px; }
    body.tv-fullscreen .db-meta-line { font-size: 9.2px; letter-spacing: -0.2px; margin-bottom: 3px !important; }
    body.tv-fullscreen .spark-wrap { height: 26px; padding: 3px; margin-bottom: 3px; }
    body.tv-fullscreen .srv-reason { font-size: 11px; min-height: 14px; }
    .tv-exit-btn {
        display: none;
        position: fixed;
        top: 8px;
        right: 10px;
        z-index: 9999;
        background: rgba(15, 23, 42, 0.82);
        border: 1px solid #475569;
        color: #e2e8f0;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: 12px;
        align-items: center;
        gap: 6px;
        opacity: 0.35;
        transition: opacity 0.2s, border-color 0.2s;
    }
    .tv-exit-btn:hover { opacity: 1; border-color: #38bdf8; }
    body.tv-fullscreen .tv-exit-btn { display: inline-flex; }
    .topbar, .summary-grid, .net-bar, .server-grid, .log-panel { position: relative; z-index: 1; }
    #keepAwakeVideo {
        position: fixed;
        bottom: 8px;
        right: 8px;
        width: 260px;
        height: 160px;
        opacity: 0.85;
        pointer-events: none;
        z-index: 0;
        object-fit: fill;
        background: #0f172a;
    }
    body.tv-fullscreen #keepAwakeVideo {
        top: 0;
        left: 0;
        right: auto;
        bottom: auto;
        width: 100vw;
        height: 100vh;
    }
</style>
</head>
<body>

<div class="topbar">
    <div class="title-area">
        <h1><span class="live-dot" id="liveDot"></span> SERP Real-Time Server Monitor</h1>
        <div class="sub-info">
            Last Check: <strong id="lastCheck">-</strong> | Next in: <strong id="countdown">-</strong>s | 24/7 Worker: <strong id="workerStatus">-</strong> | TV Awake: <strong id="tvAwakeStatus" style="color:#facc15;">Starting...</strong>
        </div>
    </div>
    <div class="controls">
        <button id="soundBtn" class="active-sound" onclick="toggleSound()">Sound: ON</button>
        <select id="toneSelect" onchange="changeTone()" title="Select DOWN Alert Tone">
            <option value="keek">Tone: Keeek 1</option>
            <option value="fast">Tone: Keeek Fast (2100 Hz)</option>
            <option value="ultra_slow">Tone: Keeek Ultra Slow (2100 Hz)</option>
            <option value="rapid">Tone: Keeek Rapid (2400 Hz)</option>
            <option value="double_sharp">Tone: Keeek Double (2200 Hz)</option>
            <option value="red_buzzer">Tone: Red Light Buzzer (680 Hz)</option>
            <option value="voice_female">Voice: US Girl (Sweet &amp; Clear)</option>
            <option value="voice_uk_girl">Voice: UK Girl (British Soft)</option>
            <option value="voice_soft_slow">Voice: Soft Girl (Gentle &amp; Calm)</option>
        </select>
        <button id="testDownBtn" onclick="requireSecurityCode('Test Down', toggleTestDown)">Test Down</button>
        <button onclick="requireSecurityCode('SMS Numbers', openSmsModal)">SMS Numbers</button>
        <button onclick="requireSecurityCode('Manage Servers', openModal)">Manage Servers</button>
        <button class="primary" id="checkBtn" onclick="runCheck(true)">Check Now</button>
        <button id="printReportBtn" onclick="downloadDailyPdfReport()" title="Download Today's Status Report PDF (12:00 AM to Now)" style="display:inline-flex;align-items:center;gap:6px;">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            Print
        </button>
        <button id="tvFullscreenBtn" onclick="toggleTvFullscreen()" title="TV Fullscreen Mode" style="display:inline-flex;align-items:center;gap:6px;">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>
            Full
        </button>
    </div>
</div>

<button class="tv-exit-btn" id="tvExitBtn" onclick="toggleTvFullscreen()" title="Exit Fullscreen (ESC)">
    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 14 10 14 10 20"></polyline><polyline points="20 10 14 10 14 4"></polyline><line x1="14" y1="10" x2="21" y2="3"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>
    Exit
</button>

<div class="summary-grid">
    <div class="sum-card"><div class="sum-label">Total Servers</div><div class="sum-val c-blue" id="sumTotal">0</div></div>
    <div class="sum-card"><div class="sum-label">Online (Fast)</div><div class="sum-val c-online" id="sumOnline">0</div></div>
    <div class="sum-card"><div class="sum-label">Slow</div><div class="sum-val c-slow" id="sumSlow">0</div></div>
    <div class="sum-card"><div class="sum-label">Stuck</div><div class="sum-val c-hung" id="sumHung">0</div></div>
    <div class="sum-card"><div class="sum-label">Down</div><div class="sum-val c-down" id="sumDown">0</div></div>
    <div class="sum-card"><div class="sum-label">Avg Speed</div><div class="sum-val" id="sumAvg">-</div></div>
</div>

<div class="net-bar" id="netBar">
    <div><strong>My Computer Network:</strong> <span id="myNetText">Checking...</span></div>
    <div id="myNetWarn" style="font-size:12px;color:#94a3b8;">Laptop internet status</div>
</div>

<div class="server-grid" id="serverGrid"></div>

<div class="log-panel">
    <div class="log-header">
        <span>Real-Time Incident &amp; Status Log</span>
        <button onclick="clearLogs()" style="padding:4px 10px;font-size:12px;">Clear Log</button>
    </div>
    <div class="log-list" id="logList">
        <div class="log-empty">Monitoring started... waiting for status changes.</div>
    </div>
</div>

<div class="modal-backdrop" id="srvModal">
    <div class="modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3>Manage Servers</h3>
            <button onclick="closeModal()">X</button>
        </div>
        <div style="font-size:12px;color:#94a3b8;margin-top:6px;">
            Columns: Name | URL | DB Host (IP,Port) | DB Name | DB User | DB Pass | Check (s) | Long (s) | Min Long
        </div>
        <div class="modal-body" id="modalList"></div>
        <div style="display:flex;justify-content:space-between;gap:8px;">
            <button onclick="addServerRow()">+ Add Server</button>
            <div>
                <button onclick="closeModal()">Cancel</button>
                <button class="primary" onclick="saveServers()">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="smsModal">
    <div class="modal-box" style="max-width:780px;">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3>SMS Alert Numbers</h3>
            <button onclick="closeSmsModal()">X</button>
        </div>
        <div style="font-size:12px;color:#94a3b8;margin-top:6px;">
            Columns: Name | Phone Number | Alert Team (Network = Web/DB Down, Developer = Query Blocked/Long, All = Both)
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px 14px;background:#0f172a;border:1px solid #334155;border-radius:8px;padding:10px 12px;margin-top:10px;font-size:13px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:#e2e8f0;white-space:nowrap;">
                    <input type="checkbox" id="chkSmsWebDown" checked> Web Down (SMS &amp; Tone)
                </label>
                <select id="toneSmsWebDown" class="alert-tone-sel" onchange="previewAlertTone(this.value)" style="background:#1e293b;color:#f8fafc;border:1px solid #475569;border-radius:5px;padding:3px 6px;font-size:12px;max-width:155px;"></select>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:#e2e8f0;white-space:nowrap;">
                    <input type="checkbox" id="chkSmsDbDown" checked> DB Down (SMS &amp; Tone)
                </label>
                <select id="toneSmsDbDown" class="alert-tone-sel" onchange="previewAlertTone(this.value)" style="background:#1e293b;color:#f8fafc;border:1px solid #475569;border-radius:5px;padding:3px 6px;font-size:12px;max-width:155px;"></select>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:#e2e8f0;white-space:nowrap;">
                    <input type="checkbox" id="chkSmsDbBlocked" checked> DB Blocked (SMS &amp; Tone)
                </label>
                <select id="toneSmsDbBlocked" class="alert-tone-sel" onchange="previewAlertTone(this.value)" style="background:#1e293b;color:#f8fafc;border:1px solid #475569;border-radius:5px;padding:3px 6px;font-size:12px;max-width:155px;"></select>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:#e2e8f0;white-space:nowrap;">
                    <input type="checkbox" id="chkSmsDbLong" checked> DB Long (SMS &amp; Tone)
                </label>
                <select id="toneSmsDbLong" class="alert-tone-sel" onchange="previewAlertTone(this.value)" style="background:#1e293b;color:#f8fafc;border:1px solid #475569;border-radius:5px;padding:3px 6px;font-size:12px;max-width:155px;"></select>
            </div>
        </div>
        <div class="modal-body" id="smsModalList"></div>
        <div style="display:flex;justify-content:space-between;gap:8px;">
            <button onclick="addSmsRow()">+ Add Number</button>
            <div>
                <button onclick="closeSmsModal()">Cancel</button>
                <button class="primary" onclick="saveSmsNumbers()">Save Numbers</button>
            </div>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="securityModal" onclick="if(event.target===this) closeSecurityModal()">
    <div class="modal-box" style="max-width:380px;">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3>Security Code Required</h3>
            <button onclick="closeSecurityModal()">X</button>
        </div>
        <div id="secModalSub" style="font-size:12px;color:#94a3b8;margin-top:6px;">Enter security code to continue</div>
        <div style="margin:14px 0;">
            <input type="password" id="secCodeInput" autocomplete="off" placeholder="Enter security code" style="width:100%;background:#0f172a;color:#f8fafc;border:1px solid #475569;border-radius:6px;padding:9px 12px;font-size:15px;letter-spacing:3px;" onkeydown="if(event.key==='Enter') submitSecurityCode()">
            <div id="secCodeErr" style="color:#f87171;font-size:12px;margin-top:6px;min-height:16px;"></div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button onclick="closeSecurityModal()">Cancel</button>
            <button class="primary" id="secUnlockBtn" onclick="submitSecurityCode()">Unlock</button>
        </div>
    </div>
</div>

<script>
var historyMap = {};
var lastStatusMap = {};
var logs = [];
var soundEnabled = true;
var audioCtx = null;
var alarmLoopId = null;
var alarmTimeoutId = null;
var alarmActive = false;
var hasDownServer = false;
var downServerNames = [];
if (window.speechSynthesis && window.speechSynthesis.getVoices) {
    try { window.speechSynthesis.getVoices(); } catch (e) {}
}
var testDownMode = false;
var countdownVal = 5;
var timerId = null;
var checking = false;

function getAudioCtx() {
    if (!audioCtx) {
        var Ctx = window.AudioContext || window.webkitAudioContext;
        if (Ctx) audioCtx = new Ctx();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume().catch(function() {});
    }
    return audioCtx;
}

document.addEventListener('click', function() {
    getAudioCtx();
}, { once: true });

function toggleSound() {
    soundEnabled = !soundEnabled;
    var btn = document.getElementById('soundBtn');
    btn.textContent = soundEnabled ? 'Sound: ON' : 'Sound: OFF';
    btn.className = soundEnabled ? 'active-sound' : '';
    if (soundEnabled) {
        getAudioCtx();
        if (hasDownServer) startDownAlarm();
    } else {
        stopDownAlarm();
    }
}

function toggleTestDown() {
    getAudioCtx();
    testDownMode = !testDownMode;
    var btn = document.getElementById('testDownBtn');
    btn.textContent = testDownMode ? 'Stop Test' : 'Test Down';
    btn.className = testDownMode ? 'btn-del' : '';
    runCheck();
}

function isVoiceTone(t) {
    return t === 'voice_female' || t === 'voice_uk_girl' || t === 'voice_soft_slow';
}

var activeAlarmGen = 0;
var toneChangeTs = 0;
var activePlayingTone = '';
var appSmsAlerts = { web_down: true, db_down: true, db_blocked: true, db_long: true };
var appAlertTones = {};

function previewAlertTone(val) {
    getAudioCtx();
    if (soundEnabled) {
        playDownAlarm(val);
    }
}

function startDownAlarm(overrideTone) {
    var tUse = overrideTone || selectedTone;
    if (!soundEnabled) return;
    if (alarmActive && activePlayingTone === tUse) return;
    if (alarmActive) stopDownAlarm();
    alarmActive = true;
    activePlayingTone = tUse;
    var myGen = activeAlarmGen;
    if (isVoiceTone(tUse) && window.speechSynthesis && typeof SpeechSynthesisUtterance !== 'undefined') {
        var runVoiceCycle = function() {
            if (myGen !== activeAlarmGen || !alarmActive || !soundEnabled || !hasDownServer || !isVoiceTone(activePlayingTone)) {
                return;
            }
            if (window.speechSynthesis.speaking) {
                alarmTimeoutId = setTimeout(runVoiceCycle, 500);
                return;
            }
            playFemaleVoiceAlert(function() {
                if (myGen !== activeAlarmGen || !alarmActive || !soundEnabled || !hasDownServer || !isVoiceTone(activePlayingTone)) {
                    return;
                }
                alarmTimeoutId = setTimeout(runVoiceCycle, 3500);
            }, activePlayingTone);
        };
        runVoiceCycle();
        return;
    }
    playDownAlarm(tUse);
    var gap = (tUse === 'ultra_slow') ? 4500 : 1850;
    alarmLoopId = setInterval(function() {
        if (myGen === activeAlarmGen && soundEnabled && hasDownServer) {
            playDownAlarm(activePlayingTone);
        } else {
            stopDownAlarm();
        }
    }, gap);
}

function stopDownAlarm() {
    activeAlarmGen++;
    alarmActive = false;
    activePlayingTone = '';
    if (alarmLoopId) {
        clearInterval(alarmLoopId);
        alarmLoopId = null;
    }
    if (alarmTimeoutId) {
        clearTimeout(alarmTimeoutId);
        alarmTimeoutId = null;
    }
    if (window._voiceDelayId) {
        clearTimeout(window._voiceDelayId);
        window._voiceDelayId = null;
    }
    if (window.speechSynthesis) {
        try { window.speechSynthesis.cancel(); } catch (e) {}
    }
}

var selectedTone = (function() {
    try { return localStorage.getItem('serp_alarm_tone') || 'keek'; } catch (e) { return 'keek'; }
})();
(function() {
    var sel = document.getElementById('toneSelect');
    if (sel) sel.value = selectedTone;
})();

function changeTone() {
    var sel = document.getElementById('toneSelect');
    if (!sel) return;
    selectedTone = sel.value || 'keek';
    toneChangeTs = Date.now();
    try { localStorage.setItem('serp_alarm_tone', selectedTone); } catch (e) {}
    fetch('monitor_api.php?action=save_settings', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ alarm_tone: selectedTone })
    }).catch(function() {});
    getAudioCtx();
    stopDownAlarm();
    var myGen = activeAlarmGen;
    if (soundEnabled) {
        setTimeout(function() {
            if (myGen !== activeAlarmGen || !soundEnabled) return;
            if (hasDownServer) {
                startDownAlarm();
            } else {
                playDownAlarm();
            }
        }, 150);
    }
}

(function loadSavedTone() {
    fetch('monitor_api.php?action=get_settings')
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.ok && res.alarm_tone) {
                selectedTone = res.alarm_tone;
                var sel = document.getElementById('toneSelect');
                if (sel) sel.value = selectedTone;
                try { localStorage.setItem('serp_alarm_tone', selectedTone); } catch (e) {}
            }
        })
        .catch(function() {});
})();

function playSoftPaChime() {
    try {
        var ctx = getAudioCtx();
        if (!ctx) return;
        var now = ctx.currentTime;
        var notes = [659.25, 880.0]; // Soft E5 -> A5 chime
        for (var i = 0; i < notes.length; i++) {
            var t0 = now + i * 0.22;
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(notes[i], t0);
            gain.gain.setValueAtTime(0.001, t0);
            gain.gain.linearRampToValueAtTime(0.14, t0 + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, t0 + 0.45);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(t0);
            osc.stop(t0 + 0.46);
        }
    } catch (e) {}
}

function playFemaleVoiceAlert(onDone, toneOverride) {
    if (!soundEnabled) {
        if (onDone) onDone();
        return;
    }
    var curTone = toneOverride || activePlayingTone || selectedTone;
    var names = (typeof downServerNames !== 'undefined' && downServerNames.length > 0)
        ? downServerNames.join(', ')
        : 'SERP';
    var verb = (typeof downServerNames !== 'undefined' && downServerNames.length > 1) ? 'servers are down' : 'server is down';
    var text = 'Attention please ' + names + ' ' + verb;
    if (window.speechSynthesis && typeof SpeechSynthesisUtterance !== 'undefined') {
        try {
            if (!onDone && (window.speechSynthesis.speaking || window.speechSynthesis.pending)) {
                window.speechSynthesis.cancel();
            }
            var utter = new SpeechSynthesisUtterance(text);
            var voices = window.speechSynthesis.getVoices() || [];
            var femaleVoice = null;
            var preferred;
            var targetLang = 'en-US';
            var targetPitch = 1.0;
            var targetRate = 0.95;
            if (curTone === 'voice_uk_girl') {
                preferred = [
                    'google uk english female', 'sonia online', 'libby online',
                    'sonia', 'libby', 'hazel', 'fiona', 'kate', 'serena', 'martha', 'female'
                ];
                targetLang = 'en-GB';
                targetPitch = 1.0;
                targetRate = 0.94;
            } else if (curTone === 'voice_soft_slow') {
                preferred = [
                    'emma online', 'aria online', 'google uk english female',
                    'samantha', 'karen', 'moira', 'google us english', 'zira', 'female'
                ];
                targetLang = 'en-US';
                targetPitch = 1.0;
                targetRate = 0.90;
            } else {
                preferred = [
                    'ava online', 'jenny online', 'aria online', 'google us english',
                    'jenny', 'aria', 'ava', 'samantha', 'victoria', 'zira', 'female'
                ];
                targetLang = 'en-US';
                targetPitch = 1.0;
                targetRate = 0.95;
            }
            for (var p = 0; p < preferred.length && !femaleVoice; p++) {
                for (var v = 0; v < voices.length; v++) {
                    if (voices[v].name && voices[v].name.toLowerCase().indexOf(preferred[p]) !== -1) {
                        femaleVoice = voices[v];
                        break;
                    }
                }
            }
            if (!femaleVoice && targetLang === 'en-GB') {
                for (var g = 0; g < voices.length; g++) {
                    if (voices[g].lang && voices[g].lang.toLowerCase() === 'en-gb') {
                        femaleVoice = voices[g];
                        break;
                    }
                }
            }
            if (!femaleVoice) {
                for (var e = 0; e < voices.length; e++) {
                    if (voices[e].lang && voices[e].lang.toLowerCase().indexOf('en') === 0) {
                        femaleVoice = voices[e];
                        break;
                    }
                }
            }
            if (voices.length === 0) {
                playSoftPaChime();
                setTimeout(function() {
                    if (soundEnabled) playStuckBeep();
                    if (onDone) onDone();
                }, 480);
                return;
            }
            if (femaleVoice) utter.voice = femaleVoice;
            utter.lang = (femaleVoice && femaleVoice.lang) ? femaleVoice.lang : targetLang;
            utter.pitch = targetPitch;
            utter.rate = targetRate;
            utter.volume = 1.0;
            window._activeUtter = utter;
            var doneCalled = false;
            var fallbackTimer = null;
            var finish = function() {
                if (doneCalled) return;
                doneCalled = true;
                if (fallbackTimer) {
                    clearTimeout(fallbackTimer);
                    fallbackTimer = null;
                }
                if (onDone) onDone();
            };
            utter.onend = finish;
            utter.onerror = function(e) {
                var errType = e && e.error ? String(e.error) : '';
                if (errType === 'interrupted' || errType === 'canceled') {
                    finish();
                    return;
                }
                if (femaleVoice && !femaleVoice.localService && soundEnabled) {
                    try {
                        var localV = null;
                        for (var lv = 0; lv < voices.length; lv++) {
                            if (voices[lv].localService && voices[lv].lang && voices[lv].lang.toLowerCase().indexOf('en') === 0) {
                                localV = voices[lv];
                                break;
                            }
                        }
                        if (localV) {
                            var u2 = new SpeechSynthesisUtterance(text);
                            u2.voice = localV;
                            u2.lang = localV.lang || 'en-US';
                            u2.pitch = targetPitch;
                            u2.rate = targetRate;
                            u2.volume = 1.0;
                            u2.onend = finish;
                            u2.onerror = finish;
                            window._activeUtter = u2;
                            window.speechSynthesis.resume();
                            window.speechSynthesis.speak(u2);
                            return;
                        }
                    } catch (e2) {}
                }
                finish();
            };
            if (onDone) {
                fallbackTimer = setTimeout(finish, 12000);
            }
            if (window._voiceDelayId) {
                clearTimeout(window._voiceDelayId);
                window._voiceDelayId = null;
            }
            window._voiceDelayId = setTimeout(function() {
                window._voiceDelayId = null;
                if (soundEnabled && (!onDone || (alarmActive && hasDownServer))) {
                    try { window.speechSynthesis.resume(); } catch (e3) {}
                    window.speechSynthesis.speak(utter);
                } else {
                    finish();
                }
            }, 120);
            return;
        } catch (err) {}
    }
    playSoftPaChime();
    if (onDone) setTimeout(onDone, 600);
}

function playDownAlarm(toneOverride) {
    if (!soundEnabled) return;
    var curTone = toneOverride || activePlayingTone || selectedTone;
    if (isVoiceTone(curTone)) {
        if (window.speechSynthesis && typeof SpeechSynthesisUtterance !== 'undefined') {
            playFemaleVoiceAlert(null, curTone);
            return;
        }
        playSoftPaChime();
    }
    try {
        var ctx = getAudioCtx();
        if (!ctx) return;
        var now = ctx.currentTime;
        if (curTone === 'ultra_slow') {
            var oscU = ctx.createOscillator();
            var gainU = ctx.createGain();
            oscU.type = 'square';
            oscU.frequency.setValueAtTime(2100, now);
            gainU.gain.setValueAtTime(0.001, now);
            gainU.gain.linearRampToValueAtTime(0.18, now + 0.012);
            gainU.gain.setValueAtTime(0.16, now + 0.325);
            gainU.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
            oscU.connect(gainU);
            gainU.connect(ctx.destination);
            oscU.start(now);
            oscU.stop(now + 0.35);
        } else if (curTone === 'fast') {
            var fTimes = [0.00, 0.26, 0.52, 0.78, 1.04];
            for (var i = 0; i < fTimes.length; i++) {
                var t0 = now + fTimes[i];
                var osc = ctx.createOscillator();
                var gain = ctx.createGain();
                osc.type = 'square';
                osc.frequency.setValueAtTime(2100, t0);
                gain.gain.setValueAtTime(0.001, t0);
                gain.gain.linearRampToValueAtTime(0.18, t0 + 0.01);
                gain.gain.setValueAtTime(0.16, t0 + 0.14);
                gain.gain.exponentialRampToValueAtTime(0.001, t0 + 0.16);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(t0);
                osc.stop(t0 + 0.16);
            }
        } else if (curTone === 'rapid') {
            var rTimes = [0.00, 0.17, 0.34, 0.51, 0.68, 0.85];
            for (var r = 0; r < rTimes.length; r++) {
                var rt = now + rTimes[r];
                var oscR = ctx.createOscillator();
                var gainR = ctx.createGain();
                oscR.type = 'square';
                oscR.frequency.setValueAtTime(2400, rt);
                gainR.gain.setValueAtTime(0.001, rt);
                gainR.gain.linearRampToValueAtTime(0.18, rt + 0.008);
                gainR.gain.setValueAtTime(0.16, rt + 0.085);
                gainR.gain.exponentialRampToValueAtTime(0.001, rt + 0.10);
                oscR.connect(gainR);
                gainR.connect(ctx.destination);
                oscR.start(rt);
                oscR.stop(rt + 0.10);
            }
        } else if (curTone === 'double_sharp') {
            var dTimes = [0.00, 0.18, 0.56, 0.74, 1.12, 1.30];
            for (var d = 0; d < dTimes.length; d++) {
                var dt = now + dTimes[d];
                var oscD = ctx.createOscillator();
                var gainD = ctx.createGain();
                oscD.type = 'square';
                oscD.frequency.setValueAtTime(2200, dt);
                gainD.gain.setValueAtTime(0.001, dt);
                gainD.gain.linearRampToValueAtTime(0.18, dt + 0.008);
                gainD.gain.setValueAtTime(0.16, dt + 0.10);
                gainD.gain.exponentialRampToValueAtTime(0.001, dt + 0.12);
                oscD.connect(gainD);
                gainD.connect(ctx.destination);
                oscD.start(dt);
                oscD.stop(dt + 0.12);
            }
        } else if (curTone === 'red_buzzer') {
            for (var b = 0; b < 2; b++) {
                var bt0 = now + b * 0.85;
                var oscB1 = ctx.createOscillator();
                var oscB2 = ctx.createOscillator();
                var filterB = ctx.createBiquadFilter();
                var gainB = ctx.createGain();
                oscB1.type = 'sawtooth';
                oscB2.type = 'sawtooth';
                oscB1.frequency.setValueAtTime(680, bt0);
                oscB2.frequency.setValueAtTime(686, bt0);
                filterB.type = 'lowpass';
                filterB.frequency.setValueAtTime(2000, bt0);
                gainB.gain.setValueAtTime(0.001, bt0);
                gainB.gain.linearRampToValueAtTime(0.22, bt0 + 0.02);
                gainB.gain.setValueAtTime(0.20, bt0 + 0.42);
                gainB.gain.exponentialRampToValueAtTime(0.001, bt0 + 0.50);
                oscB1.connect(filterB);
                oscB2.connect(filterB);
                filterB.connect(gainB);
                gainB.connect(ctx.destination);
                oscB1.start(bt0);
                oscB2.start(bt0);
                oscB1.stop(bt0 + 0.50);
                oscB2.stop(bt0 + 0.50);
            }
        } else {
            // Steady "keeek... keeek... keeek... keeek..." buzzer alarm
            var times = [0.00, 0.42, 0.84, 1.26];
            var dur = 0.24;
            for (var m = 0; m < times.length; m++) {
                var t1 = now + times[m];
                var osc1 = ctx.createOscillator();
                var osc2 = ctx.createOscillator();
                var gain1 = ctx.createGain();
                osc1.type = 'sawtooth';
                osc2.type = 'square';
                osc1.frequency.setValueAtTime(1480, t1);
                osc2.frequency.setValueAtTime(1488, t1);
                gain1.gain.setValueAtTime(0.001, t1);
                gain1.gain.linearRampToValueAtTime(0.18, t1 + 0.015);
                gain1.gain.setValueAtTime(0.16, t1 + dur - 0.03);
                gain1.gain.exponentialRampToValueAtTime(0.001, t1 + dur);
                osc1.connect(gain1);
                osc2.connect(gain1);
                gain1.connect(ctx.destination);
                osc1.start(t1);
                osc2.start(t1);
                osc1.stop(t1 + dur);
                osc2.stop(t1 + dur);
            }
        }
    } catch (e) {}
}

function playStuckBeep() {
    if (!soundEnabled) return;
    try {
        var ctx = getAudioCtx();
        if (!ctx) return;
        var now = ctx.currentTime;
        for (var i = 0; i < 2; i++) {
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(820, now + i * 0.22);
            gain.gain.setValueAtTime(0.15, now + i * 0.22);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + i * 0.22);
            osc.stop(now + i * 0.22 + 0.15);
        }
    } catch (e) {}
}

function statusLabel(st, srv) {
    if (st === 'online') return 'ONLINE';
    if (st === 'slow') {
        if (srv) {
            var isWebSlow = (srv.total_ms >= (srv.slow_ms || 2000));
            var lVal = (srv.db_info && srv.db_info.max_db_long !== undefined) ? srv.db_info.max_db_long : (srv.db_info ? srv.db_info.long_queries : 0);
            var isDbSlow = (srv.db_info && srv.db_info.db_ok && lVal >= (srv.db_info.long_min || 3)) ||
                (srv.reason && srv.reason.indexOf('DB ') === 0);
            if (isWebSlow && isDbSlow) return 'WEB & QUERY SLOW';
            if (isDbSlow) return 'QUERY RUNNING LONG';
            if (isWebSlow) return 'WEB SLOW';
        }
        return 'SLOW';
    }
    if (st === 'hung') {
        if (srv && srv.db_info && srv.db_info.db_ok && srv.db_info.blocked > 0) {
            return 'QUERY BLOCKED';
        }
        return 'STUCK';
    }
    return 'DOWN';
}

function speedColor(st) {
    if (st === 'online') return '#22c55e';
    if (st === 'slow') return '#eab308';
    if (st === 'hung') return '#f97316';
    return '#ef4444';
}

function polarToXY(cx, cy, r, deg) {
    var rad = (deg - 90) * Math.PI / 180;
    return {
        x: cx + r * Math.cos(rad),
        y: cy + r * Math.sin(rad)
    };
}

function arcPath(cx, cy, r, startDeg, endDeg) {
    var s = polarToXY(cx, cy, r, startDeg);
    var e = polarToXY(cx, cy, r, endDeg);
    var large = (endDeg - startDeg) > 180 ? 1 : 0;
    return 'M ' + s.x.toFixed(1) + ' ' + s.y.toFixed(1) + ' A ' + r + ' ' + r + ' 0 ' + large + ' 1 ' + e.x.toFixed(1) + ' ' + e.y.toFixed(1);
}

function buildSpeedometer(s) {
    var cx = 110, cy = 102, rOuter = 82, rInner = 68;
    var maxMs = s.hung_ms || 5000;
    var ratio = s.status === 'down' ? 1 : Math.min(1, Math.max(0, s.total_ms / maxMs));
    var needleDeg = -135 + (ratio * 270);
    var col = speedColor(s.status);
    var valText = (s.status === 'down' && s.total_ms === 0) ? 'ERR' : s.total_ms;

    // 6 colored segments from -135 to +135 (each 42 deg + 3 deg gap)
    var segColors = ['#22c55e', '#84cc16', '#eab308', '#f97316', '#ea580c', '#ef4444'];
    var segs = '';
    for (var i = 0; i < 6; i++) {
        var a1 = -135 + (i * 45);
        var a2 = a1 + 41;
        segs += '<path d="' + arcPath(cx, cy, rOuter, a1, a2) + '" fill="none" stroke="' + segColors[i] + '" stroke-width="10" stroke-linecap="butt" />';
    }

    var ticks = '';
    for (var t = 0; t <= 10; t++) {
        var td = -135 + (t * 27);
        var p1 = polarToXY(cx, cy, rInner, td);
        var p2 = polarToXY(cx, cy, rInner - (t % 2 === 0 ? 8 : 4), td);
        ticks += '<line x1="' + p1.x.toFixed(1) + '" y1="' + p1.y.toFixed(1) + '" x2="' + p2.x.toFixed(1) + '" y2="' + p2.y.toFixed(1) + '" stroke="#94a3b8" stroke-width="' + (t % 2 === 0 ? '1.8' : '1') + '" />';
        if (t % 2 === 0) {
            var lblVal = Math.round((t / 10) * (maxMs / 1000)) + 's';
            if (t === 0) lblVal = '0';
            var lp = polarToXY(cx, cy, rInner - 18, td);
            ticks += '<text x="' + lp.x.toFixed(1) + '" y="' + (lp.y + 3).toFixed(1) + '" fill="#94a3b8" font-size="9" text-anchor="middle">' + lblVal + '</text>';
        }
    }

    var tip = polarToXY(cx, cy, rInner - 6, 0);
    return '<div class="gauge-wrap">' +
        '<svg viewBox="0 0 220 185" width="210" height="176">' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="94" fill="#0b1120" stroke="#334155" stroke-width="2" />' +
            segs +
            '<path d="' + arcPath(cx, cy, rInner, -135, 135) + '" fill="none" stroke="#64748b" stroke-width="1.5" />' +
            ticks +
            '<text x="' + cx + '" y="' + (cy - 22) + '" fill="' + col + '" font-size="25" font-weight="700" font-family="Consolas, monospace" text-anchor="middle">' + valText + '</text>' +
            '<text x="' + cx + '" y="' + (cy - 10) + '" fill="#cbd5e1" font-size="11" font-weight="600" text-anchor="middle">' + (valText === 'ERR' ? 'DOWN' : 'ms') + '</text>' +
            '<g class="gauge-needle" transform="rotate(' + needleDeg.toFixed(1) + ' ' + cx + ' ' + cy + ')">' +
                '<polygon points="' + (cx - 2.5) + ',' + (cy + 12) + ' ' + (cx + 2.5) + ',' + (cy + 12) + ' ' + tip.x.toFixed(1) + ',' + tip.y.toFixed(1) + '" fill="#ef4444" />' +
            '</g>' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="8" fill="#cbd5e1" stroke="#475569" stroke-width="2" />' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="3.5" fill="#ef4444" />' +
            '<text x="' + cx + '" y="' + (cy + 58) + '" fill="#22d3ee" font-size="15" font-weight="700" font-family="Consolas, monospace" text-anchor="middle">' + escapeHtml(s.name.toUpperCase()) + '</text>' +
        '</svg>' +
    '</div>';
}

function buildSparkline(points, color) {
    if (!points || points.length < 2) {
        return '<svg width="100%" height="34"></svg>';
    }
    var max = 1000;
    for (var i = 0; i < points.length; i++) {
        if (points[i] > max) max = points[i];
    }
    var w = 260;
    var h = 34;
    var step = w / (points.length - 1);
    var coords = [];
    for (var j = 0; j < points.length; j++) {
        var x = (j * step).toFixed(1);
        var y = (h - (points[j] / max) * (h - 4) - 2).toFixed(1);
        coords.push(x + ',' + y);
    }
    return '<svg viewBox="0 0 ' + w + ' ' + h + '" width="100%" height="34" preserveAspectRatio="none">' +
        '<polyline fill="none" stroke="' + color + '" stroke-width="2" points="' + coords.join(' ') + '" />' +
        '</svg>';
}

function addLog(msg, status) {
    var now = new Date().toLocaleTimeString();
    var color = speedColor(status);
    logs.unshift('<div class="log-item"><span style="color:#64748b">[' + now + ']</span> <span style="color:' + color + '">' + msg + '</span></div>');
    if (logs.length > 60) logs.pop();
    document.getElementById('logList').innerHTML = logs.join('');
}

function clearLogs() {
    logs = [];
    document.getElementById('logList').innerHTML = '<div class="log-empty">Log cleared.</div>';
}

function renderResults(data) {
    if (data && data.alarm_tone && (Date.now() - toneChangeTs) > 8000) {
        var changedFromRemote = (selectedTone !== data.alarm_tone);
        selectedTone = data.alarm_tone;
        var tSel = document.getElementById('toneSelect');
        if (tSel) tSel.value = selectedTone;
        if (changedFromRemote && alarmActive) {
            stopDownAlarm();
        }
    }
    document.getElementById('lastCheck').textContent = data.checked_at;
    var ws = document.getElementById('workerStatus');
    if (ws) {
        if (data.worker_running) {
            ws.textContent = 'ON (Auto)';
            ws.style.color = '#4ade80';
        } else {
            ws.textContent = 'OFF';
            ws.style.color = '#f87171';
        }
    }
    if (data.sms_ip && !window._smsIpLogged) {
        window._smsIpLogged = true;
        console.log('SMS IP:', data.sms_ip);
    }

    var myNetDown = false;
    if (data.my_network) {
        var mn = data.my_network;
        var netBar = document.getElementById('netBar');
        netBar.className = 'net-bar net-' + mn.status;
        var netLabel = mn.status === 'online' ? 'GOOD' : (mn.status === 'slow' ? 'WEAK' : (mn.status === 'hung' ? 'VERY WEAK' : 'NO INTERNET'));
        document.getElementById('myNetText').innerHTML = '<span class="badge badge-' + mn.status + '">' + netLabel + '</span> ' + escapeHtml(mn.message);
        if (mn.status !== 'online') {
            myNetDown = true;
            document.getElementById('myNetWarn').innerHTML = '<span style="color:#fca5a5;">Network unstable — paused checks until connection recovers.</span>';
        } else {
            document.getElementById('myNetWarn').textContent = 'Laptop internet OK';
        }
    }

    if (data.skipped_servers) {
        hasDownServer = false;
        stopDownAlarm();
        if (data.paused) {
            if (!document.getElementById('serverGrid').querySelector('.srv-card')) {
                document.getElementById('serverGrid').innerHTML = '<div class="sum-card" style="grid-column:1/-1;text-align:center;color:#94a3b8;padding:24px;font-size:15px;">Monitoring is Paused — switch to Working or click Check Now.</div>';
            }
            return;
        }
        if (!document.getElementById('serverGrid').querySelector('.srv-card')) {
            document.getElementById('sumOnline').textContent = '-';
            document.getElementById('sumSlow').textContent = '-';
            document.getElementById('sumHung').textContent = '-';
            document.getElementById('sumDown').textContent = '-';
            document.getElementById('sumAvg').textContent = '-';
            document.getElementById('serverGrid').innerHTML = '<div class="sum-card" style="grid-column:1/-1;text-align:center;color:#fca5a5;padding:24px;font-size:15px;">My Computer Network is not GOOD — waiting for internet to recover.</div>';
        }
        return;
    }

    if (data && data.sms_alerts) {
        appSmsAlerts = data.sms_alerts;
    }
    if (data && data.alert_tones) {
        appAlertTones = data.alert_tones;
    }
    var list = data.results || [];

    var cOnline = 0, cSlow = 0, cHung = 0, cDown = 0, cActiveDown = 0;
    var hasWebDown = false, hasDbDown = false, hasDbBlocked = false, hasDbLong = false;
    downServerNames = [];
    var speedSum = 0, speedCnt = 0;
    var needBeep = false;
    var html = '';

    for (var i = 0; i < list.length; i++) {
        var s = list[i];
        if (s.status === 'online') cOnline++;
        else if (s.status === 'slow') cSlow++;
        else if (s.status === 'hung') cHung++;
        else {
            cDown++;
            if (s.check_interval !== 0) {
                cActiveDown++;
                downServerNames.push(s.name || 'SERP');
                var isDbD = s.reason && (s.reason.indexOf('DB Down') === 0 || s.reason.indexOf('Database') !== -1);
                if (isDbD) hasDbDown = true;
                else hasWebDown = true;
            }
        }
        if (s.check_interval !== 0 && s.db_info && s.db_info.db_ok) {
            if (s.db_info.blocked > 0) hasDbBlocked = true;
            var lValA = (s.db_info.max_db_long !== undefined) ? s.db_info.max_db_long : s.db_info.long_queries;
            if (lValA >= (s.db_info.long_min || 3)) hasDbLong = true;
        }

        if (s.status !== 'down') {
            speedSum += s.total_ms;
            speedCnt++;
        }

        if (!historyMap[s.name]) historyMap[s.name] = [];
        if (s.just_checked || historyMap[s.name].length === 0) {
            historyMap[s.name].push(s.total_ms);
            if (historyMap[s.name].length > 20) historyMap[s.name].shift();
        }

        var prev = lastStatusMap[s.name];
        if (prev && prev !== s.status) {
            addLog(s.name.toUpperCase() + ' changed ' + statusLabel(prev) + ' -> ' + statusLabel(s.status) + ' (' + s.reason + ')', s.status);
            if (s.check_interval !== 0 && (s.status === 'down' || s.status === 'hung')) needBeep = true;
        } else if (!prev && (s.status === 'down' || s.status === 'hung')) {
            addLog(s.name.toUpperCase() + ' is ' + statusLabel(s.status) + ' (' + s.reason + ')', s.status);
            if (s.check_interval !== 0) needBeep = true;
        }
        lastStatusMap[s.name] = s.status;

        var pct = Math.min(100, Math.round((s.total_ms / s.hung_ms) * 100));
        if (s.status === 'down') pct = 100;
        var col = speedColor(s.status);

        var dbLine = '';
        if (s.db_info && s.db_info.db_ok) {
            var lSec = s.db_info.long_sec ? s.db_info.long_sec : 10;
            dbLine = '<div class="speed-meta db-meta-line" style="margin-bottom:6px;color:#cbd5e1;display:flex;flex-wrap:wrap;align-items:center;gap:2px 5px;">' +
                '<span style="white-space:nowrap;">DB: <strong>' + escapeHtml(s.db_info.db_name || '-') + '</strong></span>' +
                '<span style="color:#475569;">|</span>' +
                '<span style="white-space:nowrap;">Blocked: <strong style="color:' + (s.db_info.blocked > 0 ? '#fb923c' : '#4ade80') + '">' + s.db_info.blocked + '</strong></span>' +
                '<span style="color:#475569;">|</span>' +
                '<span style="white-space:nowrap;">Long(&gt;' + lSec + 's): <strong style="color:' + (s.db_info.long_queries > 0 ? '#facc15' : '#4ade80') + '">' + s.db_info.long_queries + '</strong></span>' +
            '</div>';
        }

        html += '<div class="srv-card status-' + s.status + '">' +
            '<div class="srv-head">' +
                '<div class="srv-name">' + escapeHtml(s.name) + '</div>' +
                '<span class="req-arrows">' +
                    '<span class="req-arrow up' + (s.just_checked ? ' active' : '') + '" title="Request sent">&#9650;</span>' +
                    '<span class="req-arrow down' + (s.just_checked ? ' active' : '') + '" title="Response received">&#9660;</span>' +
                '</span>' +
                '<span class="badge badge-' + s.status + '">' + statusLabel(s.status, s) + '</span>' +
            '</div>' +
            '<div class="srv-url"><a href="' + escapeHtml(s.url) + '" target="_blank">' + escapeHtml(s.url) + '</a> ' + (s.check_interval === 0 ? '<strong style="color:#f87171;">(Paused)</strong>' : '<span style="color:#64748b;">(' + (s.check_interval || 5) + 's)</span>') + '</div>' +
            buildSpeedometer(s) +
            '<div class="speed-row">' +
                '<div class="speed-meta">TCP: <strong>' + s.connect_ms + 'ms</strong> | HTTP: <strong>' + (s.http_code || '-') + '</strong></div>' +
                '<div class="speed-meta">TTFB: <strong>' + s.ttfb_ms + 'ms</strong></div>' +
            '</div>' +
            dbLine +
            '<div class="spark-wrap">' + buildSparkline(historyMap[s.name], col) + '</div>' +
            '<div class="srv-reason">' + escapeHtml(s.reason) + '</div>' +
            '<div class="speed-meta" style="margin-top:4px;text-align:right;color:#94a3b8;">' +
                'Checked: <strong>' + escapeHtml(s.last_checked || '-') + '</strong>' +
            '</div>' +
        '</div>';
    }

    document.getElementById('serverGrid').innerHTML = html;
    fitTvGrid();
    document.getElementById('sumTotal').textContent = list.length;
    document.getElementById('sumOnline').textContent = cOnline;
    document.getElementById('sumSlow').textContent = cSlow;
    document.getElementById('sumHung').textContent = cHung;
    document.getElementById('sumDown').textContent = cDown;
    document.getElementById('sumAvg').textContent = speedCnt > 0 ? Math.round(speedSum / speedCnt) + ' ms' : '-';

    var targetAlertTone = '';
    if (!myNetDown) {
        if (hasWebDown && appSmsAlerts.web_down !== false) {
            targetAlertTone = appAlertTones.web_down || selectedTone;
        } else if (hasDbDown && appSmsAlerts.db_down !== false) {
            targetAlertTone = appAlertTones.db_down || selectedTone;
        } else if (hasDbBlocked && appSmsAlerts.db_blocked !== false) {
            targetAlertTone = appAlertTones.db_blocked || selectedTone;
        } else if (hasDbLong && appSmsAlerts.db_long !== false) {
            targetAlertTone = appAlertTones.db_long || selectedTone;
        }
    }

    if (targetAlertTone !== '') {
        hasDownServer = true;
        startDownAlarm(targetAlertTone);
    } else {
        hasDownServer = false;
        stopDownAlarm();
        if (needBeep && !myNetDown) {
            playStuckBeep();
        }
    }
}

function escapeHtml(str) {
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function showBrowserOfflineUi(reasonText, isBrowserOffline) {
    hasDownServer = false;
    stopDownAlarm();
    var netBar = document.getElementById('netBar');
    if (netBar) netBar.className = 'net-bar net-down';
    var myNetText = document.getElementById('myNetText');
    if (myNetText) {
        myNetText.innerHTML = '<span class="badge badge-down">NO INTERNET</span> ' + escapeHtml(isBrowserOffline ? 'Laptop / Device Disconnected' : reasonText);
    }
    var myNetWarn = document.getElementById('myNetWarn');
    if (myNetWarn) {
        myNetWarn.innerHTML = '<span style="color:#fca5a5;">' + escapeHtml(isBrowserOffline ? 'No internet connection — auto-retrying when online.' : 'Cannot reach monitor server (' + reasonText + ').') + '</span>';
    }
    var grid = document.getElementById('serverGrid');
    if (grid && !grid.querySelector('.srv-card')) {
        document.getElementById('sumOnline').textContent = '-';
        document.getElementById('sumSlow').textContent = '-';
        document.getElementById('sumHung').textContent = '-';
        document.getElementById('sumDown').textContent = '-';
        document.getElementById('sumAvg').textContent = '-';
        var msg = isBrowserOffline
            ? 'No Internet on this Computer / TV — waiting for internet to recover.'
            : ('Cannot reach monitor server (' + reasonText + ') — Check your internet or AWS server.');
        grid.innerHTML = '<div class="sum-card" style="grid-column:1/-1;text-align:center;color:#fca5a5;padding:24px;font-size:15px;">' + escapeHtml(msg) + '</div>';
    }
}

var activeFetchCtrl = null;
var activeFetchGen = 0;
var browserOfflineLogged = false;

window.addEventListener('offline', function() {
    activeFetchGen++;
    if (activeFetchCtrl) {
        try { activeFetchCtrl.abort(); } catch (e) {}
        activeFetchCtrl = null;
    }
    checking = false;
    var btn = document.getElementById('checkBtn');
    if (btn) {
        btn.textContent = 'Check Now';
        btn.disabled = false;
    }
    if (!browserOfflineLogged) {
        browserOfflineLogged = true;
        addLog('My Computer Network: No Internet (Disconnected)', 'down');
    }
    showBrowserOfflineUi('No Internet', true);
});
window.addEventListener('online', function() {
    browserOfflineLogged = false;
    activeFetchGen++;
    if (activeFetchCtrl) {
        try { activeFetchCtrl.abort(); } catch (e) {}
        activeFetchCtrl = null;
    }
    checking = false;
    var btn = document.getElementById('checkBtn');
    if (btn) {
        btn.textContent = 'Check Now';
        btn.disabled = false;
    }
    runCheck();
});

function runCheck(isForce) {
    if (checking) return;
    if (typeof navigator !== 'undefined' && navigator.onLine === false) {
        if (!browserOfflineLogged) {
            browserOfflineLogged = true;
            addLog('My Computer Network: No Internet (Disconnected)', 'down');
        }
        showBrowserOfflineUi('No Internet', true);
        return;
    }
    checking = true;
    var myFetchGen = ++activeFetchGen;
    var btn = document.getElementById('checkBtn');
    btn.textContent = 'Checking...';
    btn.disabled = true;

    var apiUrl = 'monitor_api.php?action=check&_t=' + Date.now();
    if (isForce) apiUrl += '&force=1';
    if (testDownMode) apiUrl += '&test_down=1';

    var ctrl = (typeof AbortController !== 'undefined') ? new AbortController() : null;
    activeFetchCtrl = ctrl;
    var reqTimeoutId = setTimeout(function() {
        if (ctrl) {
            try { ctrl.abort(); } catch (e) {}
        }
    }, 30000);
    var safetyResetId = setTimeout(function() {
        if (myFetchGen === activeFetchGen && checking) {
            checking = false;
            btn.textContent = 'Check Now';
            btn.disabled = false;
            countdownVal = 5;
        }
    }, 35000);

    var fetchOpts = ctrl ? { signal: ctrl.signal } : {};
    fetch(apiUrl, fetchOpts)
        .then(function(r) {
            return r.text().then(function(txt) {
                if (!r.ok) {
                    throw new Error('HTTP ' + r.status);
                }
                try {
                    return JSON.parse(txt);
                } catch (e) {
                    throw new Error('Invalid API response');
                }
            });
        })
        .then(function(data) {
            if (myFetchGen !== activeFetchGen) return;
            browserOfflineLogged = false;
            renderResults(data);
        })
        .catch(function(err) {
            if (myFetchGen !== activeFetchGen) return;
            var isOff = (typeof navigator !== 'undefined' && navigator.onLine === false);
            var reason = (err && err.name === 'AbortError')
                ? 'Request timeout (30s)'
                : ((err && err.message) ? err.message : 'Connection failed');
            if (isOff) {
                if (!browserOfflineLogged) {
                    browserOfflineLogged = true;
                    addLog('My Computer Network: No Internet (Disconnected)', 'down');
                }
            } else {
                addLog('Cannot reach monitor server (' + reason + ')', 'down');
            }
            showBrowserOfflineUi(reason, isOff);
        })
        .finally(function() {
            clearTimeout(reqTimeoutId);
            clearTimeout(safetyResetId);
            if (myFetchGen === activeFetchGen) {
                activeFetchCtrl = null;
                checking = false;
                btn.textContent = 'Check Now';
                btn.disabled = false;
                countdownVal = 5;
            }
        });
}

function resetTimer() {
    if (timerId) clearInterval(timerId);
    var rate = 5;
    countdownVal = rate;
    document.getElementById('countdown').textContent = countdownVal;
    timerId = setInterval(function() {
        if (checking) return;
        countdownVal--;
        if (countdownVal <= 0) {
            runCheck();
            countdownVal = rate;
        }
        document.getElementById('countdown').textContent = countdownVal;
    }, 1000);
}

function openModal() {
    fetch('monitor_api.php?action=get_servers')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var list = data.servers || [];
            var html = '';
            for (var i = 0; i < list.length; i++) {
                html += rowTemplate(list[i].name, list[i].url, list[i].db_host, list[i].slow_ms, list[i].hung_ms, list[i].db_name, list[i].db_user, list[i].db_pass, list[i].check_interval, list[i].long_query_sec, list[i].long_query_min);
            }
            document.getElementById('modalList').innerHTML = html;
            document.getElementById('srvModal').style.display = 'flex';
        });
}

function rowTemplate(name, url, dbHost, slow, hung, dbName, dbUser, dbPass, checkInterval, longQuerySec, longQueryMin) {
    var iv = (checkInterval !== undefined && checkInterval !== null && checkInterval !== '') ? parseInt(checkInterval, 10) : 5;
    if (isNaN(iv)) iv = 5;
    var lsec = (longQuerySec !== undefined && longQuerySec !== null && longQuerySec !== '') ? parseInt(longQuerySec, 10) : 10;
    if (isNaN(lsec) || lsec < 1) lsec = 10;
    var lmin = (longQueryMin !== undefined && longQueryMin !== null && longQueryMin !== '') ? parseInt(longQueryMin, 10) : 3;
    if (isNaN(lmin) || lmin < 1) lmin = 3;
    return '<div class="srv-edit-row" data-slow="' + (slow || 2000) + '" data-hung="' + (hung || 5000) + '">' +
        '<input type="text" class="e-name" value="' + escapeHtml(name || '') + '" placeholder="svr8">' +
        '<input type="text" class="e-url" value="' + escapeHtml(url || '') + '" placeholder="https://delmo.onlineserp.com/svr8/">' +
        '<input type="text" class="e-dbhost" value="' + escapeHtml(dbHost || '') + '" placeholder="124.43.6.85,1453">' +
        '<input type="text" class="e-dbname" value="' + escapeHtml(dbName || '') + '" placeholder="master">' +
        '<input type="text" class="e-dbuser" value="' + escapeHtml(dbUser || '') + '" placeholder="dev1">' +
        '<input type="password" class="e-dbpass" value="' + escapeHtml(dbPass || '') + '" placeholder="password">' +
        '<select class="e-interval">' +
            '<option value="5"' + (iv === 5 ? ' selected' : '') + '>5s</option>' +
            '<option value="10"' + (iv === 10 ? ' selected' : '') + '>10s</option>' +
            '<option value="30"' + (iv === 30 ? ' selected' : '') + '>30s</option>' +
            '<option value="60"' + (iv === 60 ? ' selected' : '') + '>60s</option>' +
            '<option value="0"' + (iv === 0 ? ' selected' : '') + '>Paused</option>' +
        '</select>' +
        '<input type="number" min="1" max="3600" class="e-longsec" value="' + lsec + '" title="Long query threshold in seconds (default 10)" placeholder="10">' +
        '<input type="number" min="1" max="500" class="e-longmin" value="' + lmin + '" title="Minimum long queries to mark DB SLOW / send SMS (default 3)" placeholder="3">' +
        '<button class="btn-del" onclick="this.parentNode.remove()">X</button>' +
    '</div>';
}

function addServerRow() {
    document.getElementById('modalList').insertAdjacentHTML('beforeend', rowTemplate('', '', '', 2000, 5000, '', '', '', 5, 10, 3));
}

function closeModal() {
    document.getElementById('srvModal').style.display = 'none';
}

function saveServers() {
    var rows = document.querySelectorAll('#modalList .srv-edit-row');
    var payload = [];
    for (var i = 0; i < rows.length; i++) {
        var name = rows[i].querySelector('.e-name').value.trim();
        var url = rows[i].querySelector('.e-url').value.trim();
        var dbHost = rows[i].querySelector('.e-dbhost').value.trim();
        var dbName = rows[i].querySelector('.e-dbname').value.trim();
        var dbUser = rows[i].querySelector('.e-dbuser').value.trim();
        var dbPass = rows[i].querySelector('.e-dbpass').value;
        var rawIv = rows[i].querySelector('.e-interval').value;
        var checkInterval = rawIv === '0' ? 0 : (parseInt(rawIv, 10) || 5);
        var longSec = parseInt(rows[i].querySelector('.e-longsec').value, 10);
        if (isNaN(longSec) || longSec < 1) longSec = 10;
        var longMin = parseInt(rows[i].querySelector('.e-longmin').value, 10);
        if (isNaN(longMin) || longMin < 1) longMin = 3;
        var slow = parseInt(rows[i].getAttribute('data-slow'), 10) || 2000;
        var hung = parseInt(rows[i].getAttribute('data-hung'), 10) || 5000;
        if (name && url) {
            payload.push({
                name: name,
                url: url,
                db_host: dbHost,
                db_name: dbName,
                db_user: dbUser,
                db_pass: dbPass,
                check_interval: checkInterval,
                long_query_sec: longSec,
                long_query_min: longMin,
                slow_ms: slow,
                hung_ms: hung
            });
        }
    }
    fetch('monitor_api.php?action=save_servers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ servers: payload, security_code: lastVerifiedCode })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.ok) {
            closeModal();
            runCheck();
        }
    });
}

function openSmsModal() {
    fetch('monitor_api.php?action=get_sms_numbers')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var list = data.numbers || [];
            var html = '';
            for (var i = 0; i < list.length; i++) {
                html += smsRowTemplate(list[i].name, list[i].number, list[i].role || 'all');
            }
            if (list.length === 0) {
                html += smsRowTemplate('', '', 'all');
            }
            var sa = data.sms_alerts || {};
            var at = data.alert_tones || {};
            var toneOptsHtml = document.getElementById('toneSelect') ? document.getElementById('toneSelect').innerHTML : '';
            var tIds = [
                ['toneSmsWebDown', at.web_down || selectedTone],
                ['toneSmsDbDown', at.db_down || selectedTone],
                ['toneSmsDbBlocked', at.db_blocked || selectedTone],
                ['toneSmsDbLong', at.db_long || selectedTone]
            ];
            for (var ti = 0; ti < tIds.length; ti++) {
                var selEl = document.getElementById(tIds[ti][0]);
                if (selEl) {
                    if (toneOptsHtml) selEl.innerHTML = toneOptsHtml;
                    selEl.value = tIds[ti][1];
                }
            }
            document.getElementById('chkSmsWebDown').checked = (sa.web_down !== false);
            document.getElementById('chkSmsDbDown').checked = (sa.db_down !== false);
            document.getElementById('chkSmsDbBlocked').checked = (sa.db_blocked !== false);
            document.getElementById('chkSmsDbLong').checked = (sa.db_long !== false);
            document.getElementById('smsModalList').innerHTML = html;
            document.getElementById('smsModal').style.display = 'flex';
        });
}

function smsRowTemplate(name, number, role) {
    var r = role || 'all';
    return '<div class="sms-edit-row">' +
        '<input type="text" class="s-name" value="' + escapeHtml(name || '') + '" placeholder="Name (e.g. Kasun)">' +
        '<input type="text" class="s-number" value="' + escapeHtml(number || '') + '" placeholder="0710819319">' +
        '<select class="s-role">' +
            '<option value="all"' + (r === 'all' ? ' selected' : '') + '>All</option>' +
            '<option value="network"' + (r === 'network' ? ' selected' : '') + '>Network Team</option>' +
            '<option value="developer"' + (r === 'developer' ? ' selected' : '') + '>Developer</option>' +
        '</select>' +
        '<button class="btn-del" onclick="this.parentNode.remove()">X</button>' +
    '</div>';
}

function addSmsRow() {
    document.getElementById('smsModalList').insertAdjacentHTML('beforeend', smsRowTemplate('', '', 'all'));
}

function closeSmsModal() {
    document.getElementById('smsModal').style.display = 'none';
}

function saveSmsNumbers() {
    var rows = document.querySelectorAll('#smsModalList .sms-edit-row');
    var payload = [];
    for (var i = 0; i < rows.length; i++) {
        var name = rows[i].querySelector('.s-name').value.trim();
        var number = rows[i].querySelector('.s-number').value.trim();
        var role = rows[i].querySelector('.s-role').value || 'all';
        if (number) {
            payload.push({ name: name, number: number, role: role });
        }
    }
    var smsAlerts = {
        web_down: !!document.getElementById('chkSmsWebDown').checked,
        db_down: !!document.getElementById('chkSmsDbDown').checked,
        db_blocked: !!document.getElementById('chkSmsDbBlocked').checked,
        db_long: !!document.getElementById('chkSmsDbLong').checked
    };
    var alertTones = {
        web_down: document.getElementById('toneSmsWebDown').value || selectedTone,
        db_down: document.getElementById('toneSmsDbDown').value || selectedTone,
        db_blocked: document.getElementById('toneSmsDbBlocked').value || selectedTone,
        db_long: document.getElementById('toneSmsDbLong').value || selectedTone
    };
    fetch('monitor_api.php?action=save_sms_numbers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ numbers: payload, sms_alerts: smsAlerts, alert_tones: alertTones, security_code: lastVerifiedCode })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.ok) {
            appSmsAlerts = smsAlerts;
            appAlertTones = alertTones;
            closeSmsModal();
            runCheck();
        }
    });
}

var pendingSecCallback = null;
var lastVerifiedCode = '';

function requireSecurityCode(actionLabel, callback) {
    if (lastVerifiedCode !== '') {
        if (typeof callback === 'function') callback();
        return;
    }
    pendingSecCallback = callback;
    document.getElementById('secModalSub').textContent = 'Enter security code to access ' + actionLabel;
    document.getElementById('secCodeErr').textContent = '';
    var inp = document.getElementById('secCodeInput');
    inp.value = '';
    document.getElementById('securityModal').style.display = 'flex';
    setTimeout(function() { inp.focus(); }, 50);
}

function closeSecurityModal() {
    document.getElementById('securityModal').style.display = 'none';
    document.getElementById('secCodeInput').value = '';
    document.getElementById('secCodeErr').textContent = '';
    pendingSecCallback = null;
}

function submitSecurityCode() {
    var code = document.getElementById('secCodeInput').value;
    if (!code) {
        document.getElementById('secCodeErr').textContent = 'Please enter the security code.';
        return;
    }
    var btn = document.getElementById('secUnlockBtn');
    btn.disabled = true;
    btn.textContent = 'Checking...';
    fetch('monitor_api.php?action=verify_security_code', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code: code })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        btn.disabled = false;
        btn.textContent = 'Unlock';
        if (res && res.ok) {
            lastVerifiedCode = code;
            var cb = pendingSecCallback;
            closeSecurityModal();
            if (typeof cb === 'function') cb();
        } else {
            document.getElementById('secCodeErr').textContent = (res && res.message) ? res.message : 'Security code invalid, ask from developer';
            document.getElementById('secCodeInput').select();
        }
    })
    .catch(function() {
        btn.disabled = false;
        btn.textContent = 'Unlock';
        document.getElementById('secCodeErr').textContent = 'Verification failed.';
    });
}

(function initTvKeepAwake() {
    var wakeLockObj = null;
    var wakeVideo = null;
    var wakeStarted = false;

    function setAwakeLabel(text, color) {
        var el = document.getElementById('tvAwakeStatus');
        if (el) {
            el.textContent = text;
            el.style.color = color;
        }
    }

    function requestScreenWakeLock() {
        try {
            if ('wakeLock' in navigator && navigator.wakeLock && typeof navigator.wakeLock.request === 'function') {
                navigator.wakeLock.request('screen').then(function(lock) {
                    wakeLockObj = lock;
                    lock.addEventListener('release', function() { wakeLockObj = null; });
                }).catch(function() {});
            }
        } catch (e) {}
    }

    var silentAudioStarted = false;
    var streamUpgraded = false;
    function startSilentAudioKeepAlive() {
        if (silentAudioStarted) return;
        try {
            var ctx = getAudioCtx();
            if (!ctx) return;
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(100, ctx.currentTime);
            gain.gain.setValueAtTime(0.00001, ctx.currentTime);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            silentAudioStarted = true;
        } catch (e) {}
    }

    function upgradeVideoToLiveStream() {
        if (streamUpgraded || !wakeVideo) return;
        try {
            var ctx = getAudioCtx();
            var cvs = document.createElement('canvas');
            cvs.width = 260;
            cvs.height = 160;
            var c2d = cvs.getContext('2d');
            if (!ctx || !c2d || typeof cvs.captureStream !== 'function' || typeof ctx.createMediaStreamDestination !== 'function' || typeof MediaStream === 'undefined') {
                if (wakeStarted) setAwakeLabel('ON (MP4)', '#4ade80');
                return;
            }
            var tick = 0;
            var drawFrame = function() {
                tick = (tick + 1) % 2;
                c2d.fillStyle = '#0f172a';
                c2d.fillRect(0, 0, 260, 160);
                c2d.fillStyle = tick === 0 ? '#111a2f' : '#131d34';
                c2d.fillRect(0, 0, 8, 8);
            };
            drawFrame();
            setInterval(drawFrame, 500);

            var vStream = cvs.captureStream(10);
            var dest = ctx.createMediaStreamDestination();
            var sOsc = ctx.createOscillator();
            var sGain = ctx.createGain();
            sOsc.type = 'sine';
            sOsc.frequency.setValueAtTime(120, ctx.currentTime);
            sGain.gain.setValueAtTime(0.00005, ctx.currentTime);
            sOsc.connect(sGain);
            sGain.connect(dest);
            sOsc.start();

            var tracks = vStream.getVideoTracks().concat(dest.stream.getAudioTracks());
            var combined = new MediaStream(tracks);
            wakeVideo.srcObject = combined;
            wakeVideo.muted = false;
            wakeVideo.removeAttribute('muted');
            wakeVideo.volume = 0.02;
            var p = wakeVideo.play();
            if (p && typeof p.then === 'function') {
                p.then(function() {
                    streamUpgraded = true;
                    wakeStarted = true;
                    setAwakeLabel('ON (Live)', '#4ade80');
                }).catch(function() {
                    wakeVideo.muted = true;
                    wakeVideo.srcObject = null;
                    wakeVideo.src = 'keepawake.mp4';
                    wakeVideo.play().catch(function(){});
                });
            } else {
                streamUpgraded = true;
                wakeStarted = true;
                setAwakeLabel('ON (Live)', '#4ade80');
            }
        } catch (e) {}
    }

    function startHiddenVideo() {
        try {
            if (!wakeVideo) {
                wakeVideo = document.createElement('video');
                wakeVideo.id = 'keepAwakeVideo';
                wakeVideo.src = 'keepawake.mp4';
                wakeVideo.muted = true;
                wakeVideo.loop = true;
                wakeVideo.autoplay = true;
                wakeVideo.playsInline = true;
                wakeVideo.setAttribute('playsinline', '');
                wakeVideo.setAttribute('webkit-playsinline', '');
                wakeVideo.setAttribute('muted', '');
                wakeVideo.setAttribute('loop', '');
                document.body.appendChild(wakeVideo);

                setInterval(function() {
                    if (wakeStarted && wakeVideo && wakeVideo.paused) {
                        wakeVideo.play().catch(function(){});
                    }
                    if (document.visibilityState === 'visible' && !wakeLockObj) {
                        requestScreenWakeLock();
                    }
                }, 15000);
            }
            var p = wakeVideo.play();
            if (p && typeof p.then === 'function') {
                p.then(function() {
                    wakeStarted = true;
                    if (!streamUpgraded) {
                        var isSecure = window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
                        setAwakeLabel(isSecure ? 'ON (MP4)' : 'Click Once (Keep On)', isSecure ? '#4ade80' : '#facc15');
                    }
                }).catch(function() {
                    setAwakeLabel('Press OK / Click', '#facc15');
                });
            } else {
                wakeStarted = true;
                if (!streamUpgraded) setAwakeLabel('ON (MP4)', '#4ade80');
            }
        } catch (e) {
            setAwakeLabel('WakeLock Only', '#94a3b8');
        }
    }

    function activateAll(ev) {
        requestScreenWakeLock();
        startSilentAudioKeepAlive();
        if (!wakeStarted) {
            startHiddenVideo();
        }
        if (ev && !streamUpgraded) {
            upgradeVideoToLiveStream();
        }
    }

    activateAll();
    document.addEventListener('click', activateAll);
    document.addEventListener('keydown', activateAll);
    document.addEventListener('touchstart', activateAll);
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            requestScreenWakeLock();
            if (wakeVideo && wakeVideo.paused) {
                startHiddenVideo();
            }
        }
    });
})();

function fitTvGrid() {
    var grid = document.getElementById('serverGrid');
    if (!grid) return;
    grid.style.zoom = '';
    if (!document.body.classList.contains('tv-fullscreen')) {
        grid.style.gridTemplateColumns = '';
        grid.style.gridTemplateRows = '';
        return;
    }
    var cards = grid.querySelectorAll('.srv-card');
    var n = cards.length;
    if (n === 0) return;

    var netBar = document.getElementById('netBar');
    var netH = netBar ? (netBar.offsetHeight + 10) : 48;
    var availW = Math.max(320, window.innerWidth - 28);
    var availH = Math.max(240, window.innerHeight - netH - 20);

    var bestCols = 1;
    var bestScore = -1;
    for (var c = 1; c <= n; c++) {
        var r = Math.ceil(n / c);
        var cellW = (availW - (c - 1) * 10) / c;
        var cellH = (availH - (r - 1) * 10) / r;
        var ratio = Math.min(cellW / 240, cellH / 260);
        if (ratio > bestScore) {
            bestScore = ratio;
            bestCols = c;
        }
    }

    var rows = Math.ceil(n / bestCols);
    grid.style.gridTemplateColumns = 'repeat(' + bestCols + ', minmax(0, 1fr))';
    grid.style.gridTemplateRows = 'repeat(' + rows + ', minmax(0, 1fr))';
}

function toggleTvFullscreen() {
    var isFs = document.body.classList.toggle('tv-fullscreen');
    if (isFs) {
        try {
            var el = document.documentElement;
            if (el.requestFullscreen) el.requestFullscreen().catch(function(){});
            else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
            else if (el.msRequestFullscreen) el.msRequestFullscreen();
        } catch (e) {}
    } else {
        try {
            if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen().catch(function(){});
            else if (document.webkitFullscreenElement && document.webkitExitFullscreen) document.webkitExitFullscreen();
        } catch (e) {}
    }
    setTimeout(fitTvGrid, 60);
}

document.addEventListener('fullscreenchange', function() {
    if (!document.fullscreenElement && document.body.classList.contains('tv-fullscreen')) {
        document.body.classList.remove('tv-fullscreen');
        fitTvGrid();
    } else {
        setTimeout(fitTvGrid, 60);
    }
});
window.addEventListener('resize', fitTvGrid);

function canvasToPdfBlob(canvases) {
    var list = Array.isArray(canvases) ? canvases : [canvases];
    var enc = new TextEncoder();
    var parts = [];
    var offsets = [0];
    var byteLen = 0;

    function pushStr(s) {
        var b = enc.encode(s);
        parts.push(b);
        byteLen += b.length;
    }
    function pushBytes(b) {
        parts.push(b);
        byteLen += b.length;
    }

    var pageW = 841.89;
    var pageH = 595.28;
    var kids = [];
    for (var p = 0; p < list.length; p++) {
        kids.push((3 + p * 3) + ' 0 R');
    }

    pushStr('%PDF-1.4\n%\xFF\xFF\xFF\xFF\n');

    offsets[1] = byteLen;
    pushStr('1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n');

    offsets[2] = byteLen;
    pushStr('2 0 obj\n<< /Type /Pages /Kids [' + kids.join(' ') + '] /Count ' + list.length + ' >>\nendobj\n');

    for (var pi = 0; pi < list.length; pi++) {
        var cvs = list[pi];
        var dataUrl = cvs.toDataURL('image/jpeg', 0.92);
        var b64 = dataUrl.split(',')[1];
        var binStr = atob(b64);
        var imgBytes = new Uint8Array(binStr.length);
        for (var i = 0; i < binStr.length; i++) {
            imgBytes[i] = binStr.charCodeAt(i);
        }

        var pageObj = 3 + pi * 3;
        var imgObj = 4 + pi * 3;
        var contObj = 5 + pi * 3;
        var imName = '/Im' + pi;
        var streamContent = 'q ' + pageW.toFixed(2) + ' 0 0 ' + pageH.toFixed(2) + ' 0 0 cm ' + imName + ' Do Q\n';

        offsets[pageObj] = byteLen;
        pushStr(pageObj + ' 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + pageW.toFixed(2) + ' ' + pageH.toFixed(2) + '] /Resources << /XObject << ' + imName + ' ' + imgObj + ' 0 R >> >> /Contents ' + contObj + ' 0 R >>\nendobj\n');

        offsets[imgObj] = byteLen;
        pushStr(imgObj + ' 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + cvs.width + ' /Height ' + cvs.height + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + imgBytes.length + ' >>\nstream\n');
        pushBytes(imgBytes);
        pushStr('\nendstream\nendobj\n');

        offsets[contObj] = byteLen;
        pushStr(contObj + ' 0 obj\n<< /Length ' + streamContent.length + ' >>\nstream\n' + streamContent + 'endstream\nendobj\n');
    }

    var totalObjs = 2 + list.length * 3;
    var xrefPos = byteLen;
    pushStr('xref\n0 ' + (totalObjs + 1) + '\n0000000000 65535 f \n');
    for (var o = 1; o <= totalObjs; o++) {
        var offStr = String(offsets[o]);
        while (offStr.length < 10) offStr = '0' + offStr;
        pushStr(offStr + ' 00000 n \n');
    }
    pushStr('trailer\n<< /Size ' + (totalObjs + 1) + ' /Root 1 0 R >>\nstartxref\n' + xrefPos + '\n%%EOF');

    return new Blob(parts, { type: 'application/pdf' });
}

function drawRoundedRect(ctx, x, y, w, h, r, fill, stroke) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + w - r, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + r);
    ctx.lineTo(x + w, y + h - r);
    ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    ctx.lineTo(x + r, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
    if (fill) { ctx.fillStyle = fill; ctx.fill(); }
    if (stroke) { ctx.strokeStyle = stroke; ctx.stroke(); }
}

async function downloadDailyPdfReport() {
    var btn = document.getElementById('printReportBtn');
    var origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Generating...';
    }
    try {
        var res = await fetch('monitor_api.php?action=daily_report&_t=' + Date.now(), { cache: 'no-store' });
        var data = await res.json();
        if (!data || !data.ok || !data.history) {
            throw new Error('Invalid report data');
        }
        var hist = data.history;
        var hours = hist.hours || {};
        var serversMap = hist.servers || {};
        var incidents = Array.isArray(hist.incidents) ? hist.incidents : [];
        var nowHour = typeof data.now_hour === 'number' ? data.now_hour : new Date().getHours();

        var W = 1754, H = 1240;

        function drawPageHeader(cCtx, titleText, pageLbl) {
            cCtx.fillStyle = '#ffffff';
            cCtx.fillRect(0, 0, W, H);
            cCtx.fillStyle = '#0f172a';
            cCtx.fillRect(0, 0, W, 112);
            cCtx.fillStyle = '#0284c7';
            cCtx.fillRect(0, 108, W, 4);

            cCtx.fillStyle = '#ffffff';
            cCtx.font = 'bold 34px Segoe UI, Arial, sans-serif';
            cCtx.fillText(titleText, 44, 48);

            cCtx.fillStyle = '#cbd5e1';
            cCtx.font = '20px Segoe UI, Arial, sans-serif';
            var subText = 'Date: ' + data.date + '   |   Period: 12:00 AM - ' + data.now_time;
            cCtx.fillText(subText, 44, 84);

            cCtx.fillStyle = '#94a3b8';
            cCtx.font = 'bold 16px Segoe UI, Arial, sans-serif';
            cCtx.textAlign = 'right';
            cCtx.fillText(pageLbl, W - 44, 84);
            cCtx.textAlign = 'left';

            if (hist.started_at && hist.started_at.indexOf('00:0') === -1) {
                cCtx.fillStyle = '#94a3b8';
                cCtx.font = '14px Segoe UI, Arial, sans-serif';
                cCtx.textAlign = 'right';
                cCtx.fillText('Tracking started at ' + hist.started_at, W - 44, 44);
                cCtx.textAlign = 'left';
            }
        }

        // ===== PAGE 1: KPIs + FULL-SIZE 4-SET BAR CHART =====
        var canvas1 = document.createElement('canvas');
        canvas1.width = W;
        canvas1.height = H;
        var ctx = canvas1.getContext('2d');
        drawPageHeader(ctx, 'SERP Real-Time Server Monitor', 'Page 1 of 2');

        // Compute Totals (Web Down, DB Down, Long Query, Blocked)
        var totWebDown = 0, totDbDown = 0, totLong = 0, totBlocked = 0;
        var srvList = Object.keys(serversMap).map(function(k) { return serversMap[k]; });
        srvList.sort(function(a, b) { return String(a.name).localeCompare(String(b.name)); });
        srvList.forEach(function(s) {
            totWebDown += (s.web_down || 0);
            totDbDown += (s.db_down || 0);
            totLong += (s.long || 0);
            totBlocked += (s.blocked || 0);
        });

        // 4 Simple Summary KPI Cards (Professional Blue Palette)
        var longSec = data.long_sec || 10;
        var srvLongMap = data.server_long_sec || {};
        var longLabel = 'LONG QUERY (>' + longSec + 's)';
        var kpis = [
            { label: 'WEB DOWN', val: String(totWebDown), color: '#1e3a8a', bg: '#eff6ff', border: '#bfdbfe' },
            { label: 'DB DOWN', val: String(totDbDown), color: '#2563eb', bg: '#eff6ff', border: '#93c5fd' },
            { label: longLabel, val: String(totLong), color: '#0284c7', bg: '#f0f9ff', border: '#bae6fd' },
            { label: 'QUERY BLOCK', val: String(totBlocked), color: '#0ea5e9', bg: '#f0f9ff', border: '#7dd3fc' }
        ];
        var kpiW = 400, kpiGap = 22, kpiY = 132;
        for (var k = 0; k < kpis.length; k++) {
            var kx = 44 + k * (kpiW + kpiGap);
            drawRoundedRect(ctx, kx, kpiY, kpiW, 92, 10, kpis[k].bg, kpis[k].border);
            ctx.fillStyle = '#475569';
            ctx.font = 'bold 15px Segoe UI, Arial, sans-serif';
            ctx.fillText(kpis[k].label, kx + 20, kpiY + 30);
            ctx.fillStyle = kpis[k].color;
            ctx.font = 'bold 38px Segoe UI, Arial, sans-serif';
            ctx.fillText(kpis[k].val, kx + 20, kpiY + 74);
        }

        // Main Chart: 4 Status Sets on X-axis (Web Down | DB Down | Long Query | Query Block)
        var c1X = 44, c1Y = 244, c1W = W - 88, c1H = 944;
        drawRoundedRect(ctx, c1X, c1Y, c1W, c1H, 12, '#f8fafc', '#cbd5e1');
        ctx.fillStyle = '#0f172a';
        ctx.font = 'bold 24px Segoe UI, Arial, sans-serif';
        ctx.fillText('Server Status Chart (12:00 AM - ' + data.now_time + ')', c1X + 24, c1Y + 42);

        var sets = [
            { key: 'web_down', label: 'WEB DOWN', color: '#1e3a8a', bg: '#eff6ff', border: '#93c5fd' },
            { key: 'db_down', label: 'DB DOWN', color: '#2563eb', bg: '#eff6ff', border: '#60a5fa' },
            { key: 'long', label: longLabel, color: '#0284c7', bg: '#f0f9ff', border: '#7dd3fc' },
            { key: 'blocked', label: 'QUERY BLOCK', color: '#0ea5e9', bg: '#f0f9ff', border: '#38bdf8' }
        ];

        var plotX = c1X + 76, plotY = c1Y + 76, plotW = c1W - 104, plotH = 640;
        var maxVal = 5;
        srvList.forEach(function(s) {
            sets.forEach(function(st) {
                var v = s[st.key] || 0;
                if (v > maxVal) maxVal = v;
            });
        });
        var yStep = Math.ceil(maxVal / 5);
        if (yStep < 1) yStep = 1;
        var yMax = yStep * 5;

        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1;
        for (var g = 0; g <= 5; g++) {
            var gy = plotY + (plotH * g) / 5;
            ctx.beginPath();
            ctx.moveTo(plotX, gy);
            ctx.lineTo(plotX + plotW, gy);
            ctx.stroke();
            ctx.fillStyle = '#64748b';
            ctx.font = 'bold 14px Segoe UI, Arial, sans-serif';
            ctx.textAlign = 'right';
            ctx.fillText(String(yMax - g * yStep), plotX - 12, gy + 5);
        }
        ctx.textAlign = 'left';

        if (srvList.length === 0) {
            ctx.fillStyle = '#64748b';
            ctx.font = '20px Segoe UI, Arial, sans-serif';
            ctx.fillText('No server check records available yet for today.', plotX + 20, plotY + 60);
        } else {
            var nSrv = srvList.length;
            var setGap = 48;
            var setW = (plotW - setGap * 3) / 4;
            var barSlot = setW / nSrv;
            var singleBarW = Math.min(30, Math.max(8, barSlot * 0.72));

            for (var si = 0; si < sets.length; si++) {
                var stDef = sets[si];
                var setStartX = plotX + si * (setW + setGap);

                drawRoundedRect(ctx, setStartX - 8, plotY, setW + 16, plotH, 8, 'rgba(255,255,255,0.75)', '#e2e8f0');

                var maxInSet = 0;
                for (var mi = 0; mi < nSrv; mi++) {
                    var mv = srvList[mi][stDef.key] || 0;
                    if (mv > maxInSet) maxInSet = mv;
                }

                for (var bi = 0; bi < nSrv; bi++) {
                    var sv = srvList[bi];
                    var val = sv[stDef.key] || 0;
                    var bx = setStartX + bi * barSlot + (barSlot - singleBarW) / 2;
                    var bh = (val / yMax) * plotH;
                    if (val > 0 && bh < 6) bh = 6;
                    var barColor = (val > 0 && val === maxInSet) ? '#dc2626' : stDef.color;

                    if (val > 0) {
                        ctx.fillStyle = barColor;
                        ctx.fillRect(bx, plotY + plotH - bh, singleBarW, bh);
                        ctx.fillStyle = barColor;
                        ctx.font = 'bold 13px Segoe UI, Arial, sans-serif';
                        ctx.textAlign = 'center';
                        ctx.fillText(String(val), bx + singleBarW / 2, plotY + plotH - bh - 7);
                    } else {
                        ctx.fillStyle = '#cbd5e1';
                        ctx.fillRect(bx, plotY + plotH - 3, singleBarW, 3);
                    }

                    // Server name under each bar (crisp & readable)
                    ctx.save();
                    ctx.translate(bx + singleBarW / 2, plotY + plotH + 14);
                    ctx.rotate(-Math.PI / 4);
                    ctx.fillStyle = '#1e293b';
                    ctx.font = 'bold 13px Segoe UI, Arial, sans-serif';
                    ctx.textAlign = 'right';
                    ctx.fillText(String(sv.name || '').toUpperCase().slice(0, 14), 0, 5);
                    ctx.restore();
                }

                // Set Title Pill below the server names
                var pillY = plotY + plotH + 142;
                drawRoundedRect(ctx, setStartX + 12, pillY, setW - 24, 42, 10, stDef.bg, stDef.border || stDef.color);
                ctx.fillStyle = stDef.color;
                ctx.font = 'bold 18px Segoe UI, Arial, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(stDef.label, setStartX + setW / 2, pillY + 27);
                ctx.textAlign = 'left';
            }
        }

        ctx.fillStyle = '#64748b';
        ctx.font = '14px Segoe UI, Arial, sans-serif';
        ctx.fillText('Generated by SERP Real-Time Server Monitor on ' + data.date + ' at ' + data.now_time, 44, H - 22);

        // ===== PAGE 2: FULL-PAGE SERVER SUMMARY TABLE =====
        var canvas2 = document.createElement('canvas');
        canvas2.width = W;
        canvas2.height = H;
        var ctx2 = canvas2.getContext('2d');
        drawPageHeader(ctx2, 'SERP Real-Time Server Monitor — Server Summary Table', 'Page 2 of 2');

        var c2X = 44, c2Y = 136, c2W = W - 88, c2H = 1052;
        drawRoundedRect(ctx2, c2X, c2Y, c2W, c2H, 12, '#f8fafc', '#cbd5e1');
        ctx2.fillStyle = '#0f172a';
        ctx2.font = 'bold 24px Segoe UI, Arial, sans-serif';
        ctx2.fillText('Server-by-Server Summary Table (12:00 AM - ' + data.now_time + ')', c2X + 24, c2Y + 42);

        ctx2.fillStyle = '#e2e8f0';
        ctx2.fillRect(c2X + 24, c2Y + 62, c2W - 48, 44);
        ctx2.fillStyle = '#1e293b';
        ctx2.font = 'bold 17px Segoe UI, Arial, sans-serif';
        ctx2.fillText('SERVER NAME', c2X + 44, c2Y + 90);
        ctx2.fillText('WEB DOWN', c2X + 460, c2Y + 90);
        ctx2.fillText('DB DOWN', c2X + 700, c2Y + 90);
        ctx2.fillText(longLabel, c2X + 920, c2Y + 90);
        ctx2.fillText('QUERY BLOCK', c2X + 1220, c2Y + 90);
        ctx2.fillText('UPTIME', c2X + 1480, c2Y + 90);

        var maxTableRows = Math.min(srvList.length, 22);
        var tRowH = Math.min(48, Math.floor((c2H - 128) / Math.max(maxTableRows, 1)));
        for (var tr = 0; tr < maxTableRows; tr++) {
            var tsv = srvList[tr];
            var tryY = c2Y + 116 + tr * tRowH;
            if (tr % 2 === 1) {
                ctx2.fillStyle = '#f1f5f9';
                ctx2.fillRect(c2X + 24, tryY - 12, c2W - 48, tRowH);
            }
            var wd = tsv.web_down || 0;
            var dd = tsv.db_down || 0;
            var lg = tsv.long || 0;
            var bl = tsv.blocked || 0;
            var totC = tsv.total || 0;
            var upP = totC > 0 ? (((tsv.online || 0) / totC) * 100).toFixed(1) + '%' : '0.0%';
            var svLs = srvLongMap[tsv.name] || longSec;
            var lgText = (svLs !== longSec) ? (lg + ' (>' + svLs + 's)') : String(lg);

            ctx2.fillStyle = '#0f172a';
            ctx2.font = 'bold 18px Segoe UI, Arial, sans-serif';
            ctx2.fillText(String(tsv.name || '').toUpperCase().slice(0, 26), c2X + 44, tryY + 18);

            ctx2.font = (wd > 0 ? 'bold ' : '') + '18px Segoe UI, Arial, sans-serif';
            ctx2.fillStyle = wd > 0 ? '#1e3a8a' : '#94a3b8';
            ctx2.fillText(String(wd), c2X + 495, tryY + 18);

            ctx2.font = (dd > 0 ? 'bold ' : '') + '18px Segoe UI, Arial, sans-serif';
            ctx2.fillStyle = dd > 0 ? '#2563eb' : '#94a3b8';
            ctx2.fillText(String(dd), c2X + 730, tryY + 18);

            ctx2.font = (lg > 0 ? 'bold ' : '') + '18px Segoe UI, Arial, sans-serif';
            ctx2.fillStyle = lg > 0 ? '#0284c7' : '#94a3b8';
            ctx2.fillText(lgText, c2X + 980, tryY + 18);

            ctx2.font = (bl > 0 ? 'bold ' : '') + '18px Segoe UI, Arial, sans-serif';
            ctx2.fillStyle = bl > 0 ? '#0ea5e9' : '#94a3b8';
            ctx2.fillText(String(bl), c2X + 1265, tryY + 18);

            ctx2.fillStyle = '#0369a1';
            ctx2.font = 'bold 18px Segoe UI, Arial, sans-serif';
            ctx2.fillText(upP, c2X + 1480, tryY + 18);
        }

        ctx2.fillStyle = '#64748b';
        ctx2.font = '14px Segoe UI, Arial, sans-serif';
        ctx2.fillText('Generated by SERP Real-Time Server Monitor on ' + data.date + ' at ' + data.now_time, 44, H - 22);

        var pdfBlob = canvasToPdfBlob([canvas1, canvas2]);
        var dlUrl = URL.createObjectURL(pdfBlob);
        var a = document.createElement('a');
        a.href = dlUrl;
        a.download = 'SERP_Status_Report_' + (data.now_file_ts || data.date) + '.pdf';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function() { URL.revokeObjectURL(dlUrl); }, 5000);
    } catch (err) {
        alert('PDF Report Error: ' + (err && err.message ? err.message : 'Unable to generate report'));
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}

resetTimer();
runCheck();
</script>
</body>
</html>
