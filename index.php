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
        gap: 8px;
    }
    select, button {
        background: #0f172a;
        color: #e2e8f0;
        border: 1px solid #475569;
        border-radius: 6px;
        padding: 7px 12px;
        font-size: 13px;
        cursor: pointer;
    }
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
        max-width: 920px;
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
        grid-template-columns: 90px 1fr 130px 95px 95px 105px 75px 36px;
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
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 0;
    }
    body.tv-fullscreen .srv-url { margin-bottom: 4px; }
    body.tv-fullscreen .gauge-wrap { margin: 2px 0; }
    body.tv-fullscreen .spark-wrap { height: 34px; padding: 4px; margin-bottom: 4px; }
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
            Columns: Name | URL | DB Host (IP,Port) | DB Name | DB User | DB Pass | Check (s)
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
    <div class="modal-box" style="max-width:640px;">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3>SMS Alert Numbers</h3>
            <button onclick="closeSmsModal()">X</button>
        </div>
        <div style="font-size:12px;color:#94a3b8;margin-top:6px;">
            Columns: Name | Phone Number | Alert Team (Network = Web/DB Down, Developer = Query Blocked/Long, All = Both)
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

function startDownAlarm() {
    if (!soundEnabled || alarmActive) return;
    alarmActive = true;
    if (isVoiceTone(selectedTone) && window.speechSynthesis && typeof SpeechSynthesisUtterance !== 'undefined') {
        var runVoiceCycle = function() {
            if (!alarmActive || !soundEnabled || !hasDownServer || !isVoiceTone(selectedTone)) {
                stopDownAlarm();
                return;
            }
            playFemaleVoiceAlert(function() {
                if (!alarmActive || !soundEnabled || !hasDownServer || !isVoiceTone(selectedTone)) {
                    stopDownAlarm();
                    return;
                }
                alarmTimeoutId = setTimeout(runVoiceCycle, 3500);
            });
        };
        runVoiceCycle();
        return;
    }
    playDownAlarm();
    var gap = (selectedTone === 'ultra_slow') ? 2200 : 1850;
    alarmLoopId = setInterval(function() {
        if (soundEnabled && hasDownServer) {
            playDownAlarm();
        } else {
            stopDownAlarm();
        }
    }, gap);
}

function stopDownAlarm() {
    alarmActive = false;
    if (alarmLoopId) {
        clearInterval(alarmLoopId);
        alarmLoopId = null;
    }
    if (alarmTimeoutId) {
        clearTimeout(alarmTimeoutId);
        alarmTimeoutId = null;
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
    try { localStorage.setItem('serp_alarm_tone', selectedTone); } catch (e) {}
    fetch('monitor_api.php?action=save_settings', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ alarm_tone: selectedTone })
    }).catch(function() {});
    getAudioCtx();
    stopDownAlarm();
    if (soundEnabled) {
        if (hasDownServer) {
            startDownAlarm();
        } else {
            playDownAlarm();
        }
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

function playFemaleVoiceAlert(onDone) {
    if (!soundEnabled) {
        if (onDone) onDone();
        return;
    }
    var names = (typeof downServerNames !== 'undefined' && downServerNames.length > 0)
        ? downServerNames.join(', ')
        : 'SERP';
    var verb = (typeof downServerNames !== 'undefined' && downServerNames.length > 1) ? 'servers are down.' : 'server is down.';
    var text = 'Attention please, ' + names + ' ' + verb;
    if (window.speechSynthesis && typeof SpeechSynthesisUtterance !== 'undefined') {
        try {
            window.speechSynthesis.cancel();
            playSoftPaChime();
            var utter = new SpeechSynthesisUtterance(text);
            var voices = window.speechSynthesis.getVoices() || [];
            var femaleVoice = null;
            var preferred;
            var targetLang = 'en-US';
            var targetPitch = 1.05;
            var targetRate = 0.90;
            if (selectedTone === 'voice_uk_girl') {
                preferred = [
                    'google uk english female', 'sonia online', 'libby online',
                    'sonia', 'libby', 'hazel', 'fiona', 'kate', 'serena', 'martha', 'female'
                ];
                targetLang = 'en-GB';
                targetPitch = 1.04;
                targetRate = 0.90;
            } else if (selectedTone === 'voice_soft_slow') {
                preferred = [
                    'emma online', 'aria online', 'google uk english female',
                    'samantha', 'karen', 'moira', 'google us english', 'zira', 'female'
                ];
                targetLang = 'en-US';
                targetPitch = 1.12;
                targetRate = 0.84;
            } else {
                preferred = [
                    'ava online', 'jenny online', 'aria online', 'google us english',
                    'jenny', 'aria', 'ava', 'samantha', 'victoria', 'zira', 'female'
                ];
                targetLang = 'en-US';
                targetPitch = 1.05;
                targetRate = 0.90;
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
            if (femaleVoice) utter.voice = femaleVoice;
            utter.lang = (femaleVoice && femaleVoice.lang) ? femaleVoice.lang : targetLang;
            utter.pitch = targetPitch;
            utter.rate = targetRate;
            utter.volume = 1.0;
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
            utter.onerror = finish;
            if (onDone) {
                fallbackTimer = setTimeout(finish, 10000);
            }
            setTimeout(function() {
                if (soundEnabled) window.speechSynthesis.speak(utter);
                else finish();
            }, 420);
            return;
        } catch (err) {}
    }
    if (onDone) onDone();
}

function playDownAlarm() {
    if (!soundEnabled) return;
    if (isVoiceTone(selectedTone)) {
        playFemaleVoiceAlert();
        if (window.speechSynthesis && typeof SpeechSynthesisUtterance !== 'undefined') return;
    }
    try {
        var ctx = getAudioCtx();
        if (!ctx) return;
        var now = ctx.currentTime;
        if (selectedTone === 'ultra_slow') {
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
        } else if (selectedTone === 'fast') {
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
        } else if (selectedTone === 'rapid') {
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
        } else if (selectedTone === 'double_sharp') {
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
        } else if (selectedTone === 'red_buzzer') {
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

function statusLabel(st) {
    if (st === 'online') return 'ONLINE';
    if (st === 'slow') return 'SLOW';
    if (st === 'hung') return 'STUCK';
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
    if (data && data.alarm_tone) {
        selectedTone = data.alarm_tone;
        var tSel = document.getElementById('toneSelect');
        if (tSel) tSel.value = selectedTone;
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
            document.getElementById('myNetWarn').innerHTML = '<span style="color:#fca5a5;">My Computer Network GOOD nathi nisa server check karanne na (GOOD unama auto check wenawa).</span>';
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
        document.getElementById('sumOnline').textContent = '-';
        document.getElementById('sumSlow').textContent = '-';
        document.getElementById('sumHung').textContent = '-';
        document.getElementById('sumDown').textContent = '-';
        document.getElementById('sumAvg').textContent = '-';
        document.getElementById('serverGrid').innerHTML = '<div class="sum-card" style="grid-column:1/-1;text-align:center;color:#fca5a5;padding:24px;font-size:15px;">My Computer Network is not GOOD — Server meters hidden until internet recovers.</div>';
        return;
    }

    var list = data.results || [];

    var cOnline = 0, cSlow = 0, cHung = 0, cDown = 0, cActiveDown = 0;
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
            }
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
            dbLine = '<div class="speed-meta" style="margin-bottom:6px;color:#cbd5e1;">' +
                'DB: <strong>' + escapeHtml(s.db_info.db_name || '-') + '</strong> | ' +
                'Blocked: <strong style="color:' + (s.db_info.blocked > 0 ? '#fb923c' : '#4ade80') + '">' + s.db_info.blocked + '</strong> | ' +
                'Long(&gt;10s): <strong style="color:' + (s.db_info.long_queries > 0 ? '#facc15' : '#4ade80') + '">' + s.db_info.long_queries + '</strong>' +
            '</div>';
        }

        html += '<div class="srv-card status-' + s.status + '">' +
            '<div class="srv-head">' +
                '<div class="srv-name">' + escapeHtml(s.name) + '</div>' +
                '<span class="req-arrows">' +
                    '<span class="req-arrow up' + (s.just_checked ? ' active' : '') + '" title="Request sent">&#9650;</span>' +
                    '<span class="req-arrow down' + (s.just_checked ? ' active' : '') + '" title="Response received">&#9660;</span>' +
                '</span>' +
                '<span class="badge badge-' + s.status + '">' + statusLabel(s.status) + '</span>' +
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

    if (cActiveDown > 0 && !myNetDown) {
        hasDownServer = true;
        startDownAlarm();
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

function runCheck(isForce) {
    if (checking) return;
    checking = true;
    var btn = document.getElementById('checkBtn');
    btn.textContent = 'Checking...';
    btn.disabled = true;

    var apiUrl = 'monitor_api.php?action=check&_t=' + Date.now();
    if (isForce) apiUrl += '&force=1';
    if (testDownMode) apiUrl += '&test_down=1';

    fetch(apiUrl)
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
            renderResults(data);
        })
        .catch(function(err) {
            hasDownServer = false;
            stopDownAlarm();
            var reason = (err && err.message) ? err.message : 'Connection failed';
            addLog('Monitor deploy server not working (' + reason + ')', 'down');
            var grid = document.getElementById('serverGrid');
            if (grid && grid.innerHTML.trim() === '') {
                grid.innerHTML = '<div class="sum-card" style="grid-column:1/-1;text-align:center;color:#fca5a5;padding:24px;font-size:15px;">Monitor deploy server not working (' + escapeHtml(reason) + ')</div>';
            }
        })
        .finally(function() {
            checking = false;
            btn.textContent = 'Check Now';
            btn.disabled = false;
            countdownVal = 5;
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
                html += rowTemplate(list[i].name, list[i].url, list[i].db_host, list[i].slow_ms, list[i].hung_ms, list[i].db_name, list[i].db_user, list[i].db_pass, list[i].check_interval);
            }
            document.getElementById('modalList').innerHTML = html;
            document.getElementById('srvModal').style.display = 'flex';
        });
}

function rowTemplate(name, url, dbHost, slow, hung, dbName, dbUser, dbPass, checkInterval) {
    var iv = (checkInterval !== undefined && checkInterval !== null && checkInterval !== '') ? parseInt(checkInterval, 10) : 5;
    if (isNaN(iv)) iv = 5;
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
        '<button class="btn-del" onclick="this.parentNode.remove()">X</button>' +
    '</div>';
}

function addServerRow() {
    document.getElementById('modalList').insertAdjacentHTML('beforeend', rowTemplate('', '', '', 2000, 5000, '', '', '', 5));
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
    fetch('monitor_api.php?action=save_sms_numbers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ numbers: payload, security_code: lastVerifiedCode })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.ok) {
            closeSmsModal();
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

    function startHiddenVideo() {
        try {
            if (!wakeVideo) {
                wakeVideo = document.createElement('video');
                wakeVideo.src = 'keepawake.mp4';
                wakeVideo.muted = true;
                wakeVideo.loop = true;
                wakeVideo.autoplay = true;
                wakeVideo.playsInline = true;
                wakeVideo.setAttribute('playsinline', '');
                wakeVideo.setAttribute('webkit-playsinline', '');
                wakeVideo.setAttribute('muted', '');
                wakeVideo.setAttribute('loop', '');
                wakeVideo.style.cssText = 'position:fixed;bottom:2px;right:2px;width:16px;height:16px;opacity:0.15;pointer-events:none;z-index:1;';
                document.body.appendChild(wakeVideo);

                setInterval(function() {
                    if (wakeStarted && wakeVideo && wakeVideo.paused) {
                        wakeVideo.play().catch(function(){});
                    }
                }, 15000);
            }
            var p = wakeVideo.play();
            if (p && typeof p.then === 'function') {
                p.then(function() {
                    wakeStarted = true;
                    setAwakeLabel('ON (MP4)', '#4ade80');
                }).catch(function() {
                    setAwakeLabel('Press OK / Click', '#facc15');
                });
            } else {
                wakeStarted = true;
                setAwakeLabel('ON (MP4)', '#4ade80');
            }
        } catch (e) {
            setAwakeLabel('WakeLock Only', '#94a3b8');
        }
    }

    function activateAll() {
        requestScreenWakeLock();
        if (!wakeStarted) {
            startHiddenVideo();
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
    if (!document.body.classList.contains('tv-fullscreen')) {
        grid.style.gridTemplateColumns = '';
        grid.style.gridTemplateRows = '';
        grid.style.zoom = '';
        return;
    }
    var cards = grid.querySelectorAll('.srv-card');
    var n = cards.length;
    if (n === 0) return;

    grid.style.zoom = '';
    var netBar = document.getElementById('netBar');
    var netH = netBar ? (netBar.offsetHeight + 10) : 48;
    var availW = Math.max(320, window.innerWidth - 28);
    var availH = Math.max(240, window.innerHeight - netH - 20);

    var bestCols = 1;
    var bestScale = 0;
    var cardMinW = 290;
    var cardMinH = 385;

    for (var c = 1; c <= n; c++) {
        var r = Math.ceil(n / c);
        var cellW = (availW - (c - 1) * 10) / c;
        var cellH = (availH - (r - 1) * 10) / r;
        var sc = Math.min(cellW / cardMinW, cellH / cardMinH);
        if (sc > bestScale) {
            bestScale = sc;
            bestCols = c;
        }
    }

    var rows = Math.ceil(n / bestCols);
    var z = Math.min(1, Math.max(0.45, bestScale));
    grid.style.zoom = z < 0.99 ? z.toFixed(3) : '';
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

resetTimer();
runCheck();
</script>
</body>
</html>
