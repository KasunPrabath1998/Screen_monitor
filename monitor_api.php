<?php
@ini_set('display_errors', '0');
error_reporting(0);
@set_time_limit(php_sapi_name() === 'cli' ? 60 : 35);
if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('Content-Type: application/json');
}
date_default_timezone_set('Asia/Colombo');

$servers_file = __DIR__ . '/servers.json';
$sms_state_file = __DIR__ . '/sms_state.json';
$sms_numbers_file = __DIR__ . '/sms_numbers.json';
$settings_file = __DIR__ . '/settings.json';
$daily_history_file = __DIR__ . '/daily_history.json';
$security_code_hash = '$2y$10$zlvv3cCWOLptX3A6hwUEieA6jxMUwpQzJIRc.PId2CRx2NlAVQFju';

$action = isset($_GET['action']) ? $_GET['action'] : 'check';
$sms_ip = 'supervision.lk';
//$sms_ip = 'supervision.lk';


function loadServers($file) {
    if (!file_exists($file)) {
        return array();
    }
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : array();
}

function loadMonitorSettings($file) {
    $defaults = array(
        'alarm_tone' => 'keek',
        'sms_web_down' => true,
        'sms_db_down' => true,
        'sms_db_blocked' => true,
        'sms_db_long' => true,
        'tone_web_down' => 'keek',
        'tone_db_down' => 'keek',
        'tone_db_blocked' => 'keek',
        'tone_db_long' => 'keek'
    );
    if (!file_exists($file)) {
        return $defaults;
    }
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) {
        return $defaults;
    }
    $allowed = array('keek', 'fast', 'ultra_slow', 'rapid', 'double_sharp', 'red_buzzer', 'voice_female', 'voice_uk_girl', 'voice_soft_slow');
    $tone = isset($data['alarm_tone']) && in_array($data['alarm_tone'], $allowed, true) ? $data['alarm_tone'] : 'keek';
    $pickTone = function($k) use ($data, $allowed, $tone) {
        return isset($data[$k]) && in_array($data[$k], $allowed, true) ? $data[$k] : $tone;
    };
    return array(
        'alarm_tone' => $tone,
        'sms_web_down' => array_key_exists('sms_web_down', $data) ? !empty($data['sms_web_down']) : true,
        'sms_db_down' => array_key_exists('sms_db_down', $data) ? !empty($data['sms_db_down']) : true,
        'sms_db_blocked' => array_key_exists('sms_db_blocked', $data) ? !empty($data['sms_db_blocked']) : true,
        'sms_db_long' => array_key_exists('sms_db_long', $data) ? !empty($data['sms_db_long']) : true,
        'tone_web_down' => $pickTone('tone_web_down'),
        'tone_db_down' => $pickTone('tone_db_down'),
        'tone_db_blocked' => $pickTone('tone_db_blocked'),
        'tone_db_long' => $pickTone('tone_db_long')
    );
}

function verifySecurityCode($hash, $given) {
    $code = (string)$given;
    if ($hash === '' || $code === '') {
        return false;
    }
    return password_verify($code, $hash);
}

function loadSmsNumbers($file, $fallbackList) {
    $allowedRoles = array('network', 'developer', 'all');
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        if (is_array($data)) {
            foreach ($data as &$row) {
                $r = isset($row['role']) ? strtolower(trim((string)$row['role'])) : 'all';
                $row['role'] = in_array($r, $allowedRoles, true) ? $r : 'all';
            }
            unset($row);
            return $data;
        }
    }
    $list = array();
    foreach ($fallbackList as $n) {
        $num = trim((string)$n);
        if ($num !== '') {
            $list[] = array('name' => '', 'number' => $num, 'role' => 'all');
        }
    }
    return $list;
}

function filterSmsNumbers($list, $alertType) {
    $out = array();
    foreach ($list as $row) {
        $role = isset($row['role']) ? strtolower(trim((string)$row['role'])) : 'all';
        if ($role === 'all' || ($alertType === 'down' && $role === 'network') || ($alertType === 'query' && $role === 'developer')) {
            $out[] = $row;
        }
    }
    return $out;
}

function sendDownSms($mobileNumbers, $msgText) {
    global $sms_ip;
    if (!is_array($mobileNumbers)) {
        $mobileNumbers = array($mobileNumbers);  
    }
    $message = urlencode($msgText);
    $mh = curl_multi_init();
    $handles = array();

    foreach ($mobileNumbers as $item) {
        $rawNum = is_array($item) ? (isset($item['number']) ? $item['number'] : '') : $item;
        $mobileNumber = trim((string)$rawNum); 
        if ($mobileNumber === '') {
            continue;
        }
       
        $url = "https://{$sms_ip}/sms/send_sms.php?api_key=5494031051&number=$mobileNumber&message=$message";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_multi_add_handle($mh, $ch);
        $handles[$mobileNumber] = $ch;
    }

    if (empty($handles)) {
        curl_multi_close($mh);
        return false;
    }

    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running > 0) {
            curl_multi_select($mh, 0.2);
        }
    } while ($running > 0);

    $any_ok = false;
    foreach ($handles as $mobileNumber => $ch) {
        $resp = curl_multi_getcontent($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        if ($err === '' && trim((string)$resp) === '0') {
            $any_ok = true;
        }
        $log_file = __DIR__ . '/sms_log.txt';
        $log_line = '[' . date('Y-m-d H:i:s') . '] TO=' . $mobileNumber . ' HTTP=' . $code . ' RESP=' . trim((string)$resp) . ($err !== '' ? ' ERR=' . $err : '') . ' | ' . $msgText . "\n";
        @file_put_contents($log_file, $log_line, FILE_APPEND);
    }

    curl_multi_close($mh);
    return $any_ok;
}

if ($action === 'check_env') {
    echo json_encode(array(
        'php_version' => phpversion(),
        'curl' => function_exists('curl_init'),
        'sqlsrv' => function_exists('sqlsrv_connect')
    ));
    exit;
}

if ($action === 'get_settings') {
    echo json_encode(array_merge(array('ok' => true), loadMonitorSettings($settings_file)));
    exit;
}

if ($action === 'save_settings') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    $cur = loadMonitorSettings($settings_file);
    $allowed = array('keek', 'fast', 'ultra_slow', 'rapid', 'double_sharp', 'red_buzzer', 'voice_female', 'voice_uk_girl', 'voice_soft_slow');
    $tone = is_array($input) && isset($input['alarm_tone']) && in_array($input['alarm_tone'], $allowed, true)
        ? $input['alarm_tone']
        : $cur['alarm_tone'];
    $cur['alarm_tone'] = $tone;
    file_put_contents($settings_file, json_encode($cur, JSON_PRETTY_PRINT));
    echo json_encode(array('ok' => true, 'alarm_tone' => $tone));
    exit;
}

if ($action === 'verify_security_code') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    $code = is_array($input) && isset($input['code']) ? (string)$input['code'] : '';
    if (!verifySecurityCode($security_code_hash, $code)) {
        http_response_code(403);
        echo json_encode(array('ok' => false, 'message' => 'Security code invalid, ask from developer'));
        exit;
    }
    echo json_encode(array('ok' => true));
    exit;
}

if ($action === 'get_servers') {
    echo json_encode(array('servers' => loadServers($servers_file)));
    exit;
}

if ($action === 'get_sms_numbers') {
    $st = loadMonitorSettings($settings_file);
    echo json_encode(array(
        'numbers' => loadSmsNumbers($sms_numbers_file, $sms_mobiles),
        'sms_alerts' => array(
            'web_down' => $st['sms_web_down'],
            'db_down' => $st['sms_db_down'],
            'db_blocked' => $st['sms_db_blocked'],
            'db_long' => $st['sms_db_long']
        ),
        'alert_tones' => array(
            'web_down' => $st['tone_web_down'],
            'db_down' => $st['tone_db_down'],
            'db_blocked' => $st['tone_db_blocked'],
            'db_long' => $st['tone_db_long']
        )
    ));
    exit;
}

if ($action === 'save_sms_numbers') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input) || !verifySecurityCode($security_code_hash, isset($input['security_code']) ? $input['security_code'] : '')) {
        http_response_code(403);
        echo json_encode(array('ok' => false, 'message' => 'Security code invalid, ask from developer'));
        exit;
    }
    if (!isset($input['numbers']) || !is_array($input['numbers'])) {
        http_response_code(400);
        echo json_encode(array('ok' => false, 'message' => 'Invalid number list'));
        exit;
    }

    $clean = array();
    $allowedRoles = array('network', 'developer', 'all');
    foreach ($input['numbers'] as $row) {
        $name = trim(isset($row['name']) ? $row['name'] : '');
        $number = trim(isset($row['number']) ? $row['number'] : '');
        $role = isset($row['role']) ? strtolower(trim((string)$row['role'])) : 'all';
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'all';
        }
        if ($number === '') {
            continue;
        }
        $clean[] = array(
            'name' => $name,
            'number' => $number,
            'role' => $role
        );
    }

    file_put_contents($sms_numbers_file, json_encode($clean, JSON_PRETTY_PRINT));
    $curSt = loadMonitorSettings($settings_file);
    $settingsChanged = false;
    if (isset($input['sms_alerts']) && is_array($input['sms_alerts'])) {
        $sa = $input['sms_alerts'];
        $curSt['sms_web_down'] = array_key_exists('web_down', $sa) ? !empty($sa['web_down']) : $curSt['sms_web_down'];
        $curSt['sms_db_down'] = array_key_exists('db_down', $sa) ? !empty($sa['db_down']) : $curSt['sms_db_down'];
        $curSt['sms_db_blocked'] = array_key_exists('db_blocked', $sa) ? !empty($sa['db_blocked']) : $curSt['sms_db_blocked'];
        $curSt['sms_db_long'] = array_key_exists('db_long', $sa) ? !empty($sa['db_long']) : $curSt['sms_db_long'];
        $settingsChanged = true;
    }
    if (isset($input['alert_tones']) && is_array($input['alert_tones'])) {
        $at = $input['alert_tones'];
        $allowedT = array('keek', 'fast', 'ultra_slow', 'rapid', 'double_sharp', 'red_buzzer', 'voice_female', 'voice_uk_girl', 'voice_soft_slow');
        if (isset($at['web_down']) && in_array($at['web_down'], $allowedT, true)) $curSt['tone_web_down'] = $at['web_down'];
        if (isset($at['db_down']) && in_array($at['db_down'], $allowedT, true)) $curSt['tone_db_down'] = $at['db_down'];
        if (isset($at['db_blocked']) && in_array($at['db_blocked'], $allowedT, true)) $curSt['tone_db_blocked'] = $at['db_blocked'];
        if (isset($at['db_long']) && in_array($at['db_long'], $allowedT, true)) $curSt['tone_db_long'] = $at['db_long'];
        $settingsChanged = true;
    }
    if ($settingsChanged) {
        file_put_contents($settings_file, json_encode($curSt, JSON_PRETTY_PRINT));
    }
    echo json_encode(array(
        'ok' => true,
        'numbers' => $clean,
        'sms_alerts' => array(
            'web_down' => $curSt['sms_web_down'],
            'db_down' => $curSt['sms_db_down'],
            'db_blocked' => $curSt['sms_db_blocked'],
            'db_long' => $curSt['sms_db_long']
        ),
        'alert_tones' => array(
            'web_down' => $curSt['tone_web_down'],
            'db_down' => $curSt['tone_db_down'],
            'db_blocked' => $curSt['tone_db_blocked'],
            'db_long' => $curSt['tone_db_long']
        )
    ));
    exit;
}

if ($action === 'save_servers') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input) || !verifySecurityCode($security_code_hash, isset($input['security_code']) ? $input['security_code'] : '')) {
        http_response_code(403);
        echo json_encode(array('ok' => false, 'message' => 'Security code invalid, ask from developer'));
        exit;
    }
    if (!isset($input['servers']) || !is_array($input['servers'])) {
        http_response_code(400);
        echo json_encode(array('ok' => false, 'message' => 'Invalid server list'));
        exit;
    }

    $clean = array();
    foreach ($input['servers'] as $srv) {
        $name = trim(isset($srv['name']) ? $srv['name'] : '');
        $url = trim(isset($srv['url']) ? $srv['url'] : '');
        if ($name === '' || $url === '') {
            continue;
        }
        $clean[] = array(
            'name' => $name,
            'url' => $url,
            'slow_ms' => isset($srv['slow_ms']) && (int)$srv['slow_ms'] > 0 ? (int)$srv['slow_ms'] : 2000,
            'hung_ms' => isset($srv['hung_ms']) && (int)$srv['hung_ms'] > 0 ? (int)$srv['hung_ms'] : 5000,
            'check_interval' => isset($srv['check_interval']) ? ((int)$srv['check_interval'] === 0 ? 0 : ((int)$srv['check_interval'] > 0 ? (int)$srv['check_interval'] : 5)) : 5,
            'long_query_sec' => isset($srv['long_query_sec']) && (int)$srv['long_query_sec'] >= 1 ? (int)$srv['long_query_sec'] : 10,
            'long_query_min' => isset($srv['long_query_min']) && (int)$srv['long_query_min'] >= 1 ? (int)$srv['long_query_min'] : 3,
            'db_host' => trim(isset($srv['db_host']) ? $srv['db_host'] : ''),
            'db_name' => trim(isset($srv['db_name']) ? $srv['db_name'] : ''),
            'db_user' => trim(isset($srv['db_user']) ? $srv['db_user'] : ''),
            'db_pass' => isset($srv['db_pass']) ? (string)$srv['db_pass'] : ''
        );
    }

    file_put_contents($servers_file, json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo json_encode(array('ok' => true, 'servers' => $clean));
    exit;
}

function loadDailyHistory($file, $today, $now_str = '') {
    $empty = array(
        'date' => $today,
        'started_at' => $now_str !== '' ? $now_str : ($today . ' 00:00:00'),
        'updated_at' => $now_str,
        'total_checks' => 0,
        'hours' => array(),
        'servers' => array(),
        'incidents' => array()
    );
    if (!file_exists($file)) {
        return $empty;
    }
    $data = json_decode(@file_get_contents($file), true);
    if (!is_array($data) || !isset($data['date']) || $data['date'] !== $today) {
        return $empty;
    }
    if (!isset($data['hours']) || !is_array($data['hours'])) $data['hours'] = array();
    if (!isset($data['servers']) || !is_array($data['servers'])) $data['servers'] = array();
    if (!isset($data['incidents']) || !is_array($data['incidents'])) $data['incidents'] = array();
    return $data;
}

function recordDailyHistory(&$history, $results, $now_ts, $checked_at) {
    $hr = date('H', $now_ts);
    if (!isset($history['hours'][$hr])) {
        $history['hours'][$hr] = array(
            'online' => 0, 'slow' => 0, 'blocked' => 0, 'long' => 0, 'hung' => 0, 'down' => 0,
            'web_down' => 0, 'db_down' => 0,
            'total' => 0, 'ms_sum' => 0
        );
    }
    if (!isset($history['hours'][$hr]['web_down'])) $history['hours'][$hr]['web_down'] = 0;
    if (!isset($history['hours'][$hr]['db_down'])) $history['hours'][$hr]['db_down'] = 0;
    $history['updated_at'] = $checked_at;
    $any_checked = false;

    foreach ($results as $r) {
        if (empty($r['just_checked'])) {
            continue;
        }
        $any_checked = true;
        $srv_key = isset($r['name']) ? (string)$r['name'] : 'server';
        $st = isset($r['status']) ? (string)$r['status'] : 'online';
        $reason_str = isset($r['reason']) ? (string)$r['reason'] : '';
        $db = isset($r['db_info']) && is_array($r['db_info']) ? $r['db_info'] : array();
        $blocked_cnt = isset($db['blocked']) ? (int)$db['blocked'] : 0;
        $long_cnt = isset($db['long_queries']) ? (int)$db['long_queries'] : 0;
        $long_min = isset($r['long_query_min']) ? max(1, (int)$r['long_query_min']) : 3;
        $ms = isset($r['total_ms']) ? (int)$r['total_ms'] : 0;

        $is_db_down_ev = ($st === 'down') && (strpos($reason_str, 'DB Down') !== false || (isset($db['db_ok']) && $db['db_ok'] === false));
        $is_web_down_ev = ($st === 'down') && (!$is_db_down_ev || strpos($reason_str, 'Web Server Down') !== false);

        if ($st === 'down') {
            $cat = 'down';
        } elseif ($blocked_cnt > 0) {
            $cat = 'blocked';
        } elseif ($long_cnt >= $long_min) {
            $cat = 'long';
        } elseif ($st === 'hung') {
            $cat = 'hung';
        } elseif ($st === 'slow') {
            $cat = 'slow';
        } else {
            $cat = 'online';
        }

        $history['hours'][$hr][$cat]++;
        if ($is_web_down_ev) $history['hours'][$hr]['web_down']++;
        if ($is_db_down_ev) $history['hours'][$hr]['db_down']++;
        $history['hours'][$hr]['total']++;
        $history['hours'][$hr]['ms_sum'] += $ms;

        if (!isset($history['servers'][$srv_key])) {
            $history['servers'][$srv_key] = array(
                'name' => $srv_key,
                'online' => 0, 'slow' => 0, 'blocked' => 0, 'long' => 0, 'hung' => 0, 'down' => 0,
                'web_down' => 0, 'db_down' => 0,
                'total' => 0, 'ms_sum' => 0, 'max_ms' => 0, 'last_status' => 'online'
            );
        }
        if (!isset($history['servers'][$srv_key]['web_down'])) $history['servers'][$srv_key]['web_down'] = 0;
        if (!isset($history['servers'][$srv_key]['db_down'])) $history['servers'][$srv_key]['db_down'] = 0;
        $prev_cat = isset($history['servers'][$srv_key]['last_status']) ? $history['servers'][$srv_key]['last_status'] : 'online';
        $history['servers'][$srv_key][$cat]++;
        if ($is_web_down_ev) $history['servers'][$srv_key]['web_down']++;
        if ($is_db_down_ev) $history['servers'][$srv_key]['db_down']++;
        $history['servers'][$srv_key]['total']++;
        $history['servers'][$srv_key]['ms_sum'] += $ms;
        if ($ms > $history['servers'][$srv_key]['max_ms']) {
            $history['servers'][$srv_key]['max_ms'] = $ms;
        }
        $history['servers'][$srv_key]['last_status'] = $cat;

        if ($cat !== $prev_cat && ($cat !== 'online' || $prev_cat !== 'online')) {
            $inc_status = $is_db_down_ev && !$is_web_down_ev ? 'db_down' : ($is_web_down_ev ? 'web_down' : $cat);
            $history['incidents'][] = array(
                'time' => date('h:i:s A', $now_ts),
                'server' => $srv_key,
                'status' => $inc_status,
                'reason' => $reason_str
            );
            if (count($history['incidents']) > 250) {
                $history['incidents'] = array_slice($history['incidents'], -250);
            }
        }
    }

    if ($any_checked) {
        $history['total_checks']++;
    }
}

if ($action === 'daily_report') {
    $now_ts = time();
    $today = date('Y-m-d', $now_ts);
    $history = loadDailyHistory($daily_history_file, $today, date('Y-m-d H:i:s', $now_ts));
    if (empty($history['servers']) && file_exists($sms_state_file)) {
        $st_data = json_decode(@file_get_contents($sms_state_file), true);
        if (is_array($st_data)) {
            foreach ($st_data as $k => $v) {
                if ($k === '__test_down' || !is_array($v) || !isset($v['last_result'])) continue;
                $lr = $v['last_result'];
                $lr['just_checked'] = true;
                recordDailyHistory($history, array($lr), $now_ts, date('Y-m-d H:i:s', $now_ts));
            }
        }
    }
    $srv_list_cfg = loadServers($servers_file);
    $srv_long_map = array();
    $default_long_sec = 10;
    foreach ($srv_list_cfg as $sc) {
        if (!empty($sc['name'])) {
            $ls = isset($sc['long_query_sec']) && (int)$sc['long_query_sec'] >= 1 ? (int)$sc['long_query_sec'] : 10;
            $srv_long_map[(string)$sc['name']] = $ls;
            $default_long_sec = $ls;
        }
    }
    echo json_encode(array(
        'ok' => true,
        'date' => $today,
        'now_time' => date('h:i:s A', $now_ts),
        'now_file_ts' => date('Y-m-d_H-i', $now_ts),
        'now_hour' => (int)date('G', $now_ts),
        'long_sec' => $default_long_sec,
        'server_long_sec' => $srv_long_map,
        'history' => $history
    ));
    exit;
}

function isWorkerRunning() {
    $w_lock = @fopen(__DIR__ . '/worker.lock', 'c');
    if (!$w_lock) {
        return false;
    }
    $can_lock = @flock($w_lock, LOCK_EX | LOCK_NB);
    if ($can_lock) {
        @flock($w_lock, LOCK_UN);
        @fclose($w_lock);
        return false;
    }
    @fclose($w_lock);
    return true;
}

function ensureWorkerRunning() {
    if (php_sapi_name() === 'cli') {
        return;
    }
    if (isset($_SERVER['SCRIPT_NAME'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $port = isset($_SERVER['SERVER_PORT']) ? (int)$_SERVER['SERVER_PORT'] : 80;
        $script_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        $local_url = $scheme . '://127.0.0.1' . (($port !== 80 && $port !== 443) ? (':' . $port) : '') . $script_dir . '/monitor_api.php?action=check&from_worker=1';
        @file_put_contents(__DIR__ . '/worker_url.txt', $local_url);
    }
    if (isset($_GET['from_worker']) && $_GET['from_worker'] === '1') {
        return;
    }
    $worker_file = __DIR__ . DIRECTORY_SEPARATOR . 'worker.php';
    if (!file_exists($worker_file) || isWorkerRunning()) {
        return;
    }
    $php_exe = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php.exe';
    if (!file_exists($php_exe)) {
        $php_exe = file_exists('C:\\xampp\\php\\php.exe') ? 'C:\\xampp\\php\\php.exe' : 'php';
    }
    if (stripos(PHP_OS, 'WIN') === 0) {
        @pclose(@popen('start /B "" "' . $php_exe . '" -f "' . $worker_file . '" > NUL 2>&1', 'r'));
    } else {
        @exec('nohup ' . escapeshellarg($php_exe) . ' -f ' . escapeshellarg($worker_file) . ' >/dev/null 2>&1 &');
    }
}

if (php_sapi_name() === 'cli' && !function_exists('sqlsrv_connect')) {
    exit(0);
}

ensureWorkerRunning();

$lock_fp = @fopen(__DIR__ . '/monitor.lock', 'c');
if ($lock_fp) {
    @flock($lock_fp, LOCK_EX);
}

function checkInternetConnectivity() {
    $urls = array(
        'https://www.google.com/generate_204',
        'https://1.1.1.1/'
    );
    $best_ms = null;
    $any_ok = false;

    for ($attempt = 0; $attempt < 2 && (!$any_ok || $best_ms >= 1000); $attempt++) {
        $nmh = curl_multi_init();
        $nchs = array();
        foreach ($urls as $u) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $u);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
            curl_multi_add_handle($nmh, $ch);
            $nchs[] = $ch;
        }
        $nrun = null;
        do {
            $mrc = curl_multi_exec($nmh, $nrun);
            if ($nrun > 0) {
                curl_multi_select($nmh, 0.2);
            }
        } while ($nrun > 0 && $mrc === CURLM_OK);

        foreach ($nchs as $ch) {
            $errno = curl_errno($ch);
            $info = curl_getinfo($ch);
            $code = (int)$info['http_code'];
            $ms = (int)round($info['total_time'] * 1000);
            if ($errno === 0 && $code > 0) {
                $any_ok = true;
                if ($best_ms === null || $ms < $best_ms) {
                    $best_ms = $ms;
                }
            }
            curl_multi_remove_handle($nmh, $ch);
            curl_close($ch);
        }
        curl_multi_close($nmh);
    }

    if (!$any_ok) {
        return array('status' => 'down', 'ms' => 0, 'message' => 'No Internet / Disconnected', 'skip' => true);
    }
    if ($best_ms >= 2500) {
        return array('status' => 'hung', 'ms' => $best_ms, 'message' => 'Very Weak / Unstable (' . $best_ms . ' ms)', 'skip' => true);
    }
    if ($best_ms >= 1000) {
        return array('status' => 'slow', 'ms' => $best_ms, 'message' => 'Weak / Slow (' . $best_ms . ' ms)', 'skip' => true);
    }
    return array('status' => 'online', 'ms' => $best_ms, 'message' => 'Good (' . $best_ms . ' ms)', 'skip' => false);
}

$net_res = checkInternetConnectivity();
$net_status = $net_res['status'];
$net_ms = $net_res['ms'];
$net_msg = $net_res['message'];

$force_check = isset($_GET['force']) && $_GET['force'] === '1';

if (!empty($net_res['skip'])) {
    echo json_encode(array(
        'checked_at' => date('Y-m-d H:i:s'),
        'skipped_servers' => true,
        'worker_running' => isWorkerRunning(),
        'my_network' => array(
            'status' => $net_status,
            'ms' => $net_ms,
            'message' => $net_msg
        ),
        'results' => array()
    ));
    exit;
}

$servers = loadServers($servers_file);
$test_down = isset($_GET['test_down']) && $_GET['test_down'] === '1';
$now_ts = time();
$sms_state = file_exists($sms_state_file) ? json_decode(file_get_contents($sms_state_file), true) : array();
if (!is_array($sms_state)) {
    $sms_state = array();
}

$due_flags = array();
$mh = curl_multi_init();
$handles = array();

foreach ($servers as $idx => $srv) {
    $srv_key = $srv['name'];
    $interval = isset($srv['check_interval']) ? (int)$srv['check_interval'] : 5;
    $prev_entry = isset($sms_state[$srv_key]) && is_array($sms_state[$srv_key]) ? $sms_state[$srv_key] : array();
    $last_check_ts = isset($prev_entry['last_check_ts']) ? (int)$prev_entry['last_check_ts'] : 0;
    $has_cached = isset($prev_entry['last_result']) && is_array($prev_entry['last_result']);
    if ($interval === 0 && !$force_check) {
        $is_due = false;
    } else {
        $is_due = $force_check || $test_down || !$has_cached || $last_check_ts === 0 || ($now_ts - $last_check_ts) >= ($interval - 1);
    }
    $due_flags[$idx] = $is_due;

    if (!$is_due || ($test_down && $idx === 0)) {
        continue;
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $srv['url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, 9);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'SERP-Monitor/1.0');
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
    curl_setopt($ch, CURLOPT_FORBID_REUSE, true);

    curl_multi_add_handle($mh, $ch);
    $handles[$idx] = $ch;
}

$running = null;
do {
    curl_multi_exec($mh, $running);
    if ($running > 0) {
        curl_multi_select($mh, 0.2);
    }
} while ($running > 0);

$results = array();
foreach ($servers as $idx => $srv) {
    $interval = isset($srv['check_interval']) ? (int)$srv['check_interval'] : 5;
    if (!$due_flags[$idx]) {
        if (isset($sms_state[$srv['name']]['last_result']) && is_array($sms_state[$srv['name']]['last_result'])) {
            $cached = $sms_state[$srv['name']]['last_result'];
            $cached['check_interval'] = $interval;
            $cached['just_checked'] = false;
            $results[] = $cached;
        } else {
            $results[] = array(
                'name' => $srv['name'],
                'url' => $srv['url'],
                'status' => 'slow',
                'reason' => 'Paused (not checked yet)',
                'http_code' => 0,
                'connect_ms' => 0,
                'ttfb_ms' => 0,
                'total_ms' => 0,
                'slow_ms' => isset($srv['slow_ms']) ? (int)$srv['slow_ms'] : 2000,
                'hung_ms' => isset($srv['hung_ms']) ? (int)$srv['hung_ms'] : 5000,
                'check_interval' => $interval,
                'last_checked' => '-',
                'just_checked' => false,
                'db_info' => null
            );
        }
        continue;
    }
    if ($test_down && $idx === 0) {
        $results[] = array(
            'name' => $srv['name'],
            'url' => $srv['url'],
            'status' => 'down',
            'reason' => 'TEST: Simulated no response',
            'http_code' => 0,
            'connect_ms' => 0,
            'ttfb_ms' => 0,
            'total_ms' => 0,
            'slow_ms' => isset($srv['slow_ms']) ? (int)$srv['slow_ms'] : 2000,
            'hung_ms' => isset($srv['hung_ms']) ? (int)$srv['hung_ms'] : 5000,
            'check_interval' => $interval,
            'db_info' => null
        );
        continue;
    }
    $ch = $handles[$idx];
    curl_multi_exec($mh, $running);

    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $info = curl_getinfo($ch);
    $body = curl_multi_getcontent($ch);

    $http_code = (int)$info['http_code'];
    $connect_ms = (int)round($info['connect_time'] * 1000);
    $ttfb_ms = (int)round($info['starttransfer_time'] * 1000);
    $total_ms = (int)round($info['total_time'] * 1000);

    $slow_ms = isset($srv['slow_ms']) ? (int)$srv['slow_ms'] : 2000;
    $hung_ms = isset($srv['hung_ms']) ? (int)$srv['hung_ms'] : 5000;

    $status = 'online';
    $reason = 'OK';
    $db_info = null;
    $web_down = false;

    // TCP connected but response timed out or took too long -> server is hung/stuck
    if ($errno === CURLE_OPERATION_TIMEDOUT && $connect_ms > 0) {
        $status = 'hung';
        $reason = 'Response timed out (' . $total_ms . ' ms)';
    } else if ($http_code === 504) {
        $status = 'hung';
        $reason = 'HTTP 504 Gateway Timeout';
    } else if ($errno !== 0 || $http_code === 0) {
        $status = 'down';
        $web_down = true;
        $reason = 'Web Server Down (' . ($err !== '' ? $err : 'Connection failed') . ')';
    } else if ($http_code >= 500) {
        $status = 'down';
        $web_down = true;
        $reason = 'Web Server Down (HTTP ' . $http_code . ' Server Error)';
    } else if ($http_code >= 400) {
        $status = 'down';
        $web_down = true;
        $reason = 'Web Server Down (HTTP ' . $http_code . ')';
    } else if (strpos($body, 'SQLSTATE') !== false) {
        $status = 'down';
        $reason = 'Database connection failed';
    } else if ($total_ms >= $hung_ms) {
        $status = 'hung';
        $reason = 'Very slow / Stuck (' . $total_ms . ' ms)';
    } else if ($total_ms >= $slow_ms) {
        $status = 'slow';
        $reason = 'Slow response (' . $total_ms . ' ms)';
    }

    if ($body !== '' && $body[0] === '{') {
        $hc = json_decode($body, true);
        if (is_array($hc) && array_key_exists('db_ok', $hc)) {
            $db_info = $hc;
            if (!$hc['db_ok']) {
                $status = 'down';
                $reason = isset($hc['error']) ? $hc['error'] : 'DB check failed';
            } else if (isset($hc['blocked']) && (int)$hc['blocked'] > 0) {
                $status = 'hung';
                $reason = 'DB Blocked queries: ' . (int)$hc['blocked'];
            } else if (isset($hc['long_queries']) && (int)$hc['long_queries'] >= 3) {
                $status = 'hung';
                $reason = 'DB Long queries (>10s): ' . (int)$hc['long_queries'];
            } else if (isset($hc['long_queries']) && (int)$hc['long_queries'] > 0 && $status === 'online') {
                $status = 'slow';
                $reason = 'DB Slow query (' . (int)$hc['long_queries'] . ' running >10s)';
            }
        }
    }

    $db_host = trim(isset($srv['db_host']) ? $srv['db_host'] : '');
    if ($db_host !== '' && $db_info === null) {
        $parts = preg_split('/[,:]/', $db_host);
        $d_host = trim($parts[0]);
        $d_port = isset($parts[1]) && (int)$parts[1] > 0 ? (int)$parts[1] : 1433;
        $d_user = trim(isset($srv['db_user']) ? $srv['db_user'] : '');
        $d_pass = isset($srv['db_pass']) ? (string)$srv['db_pass'] : '';
        $d_name = trim(isset($srv['db_name']) ? $srv['db_name'] : '');

        if (!function_exists('sqlsrv_connect')) {
            $status = 'down';
            $reason = 'DB Check Error: sqlsrv extension not enabled';
            $db_info = array('db_ok' => false, 'db_name' => $db_host);
        } else if ($d_user === '' || $d_pass === '') {
            $status = 'down';
            $reason = 'DB Check Error: db_user / db_pass missing';
            $db_info = array('db_ok' => false, 'db_name' => $db_host);
        } else {
            $connInfo = array(
                'UID' => $d_user,
                'PWD' => $d_pass,
                'Database' => $d_name !== '' ? $d_name : 'master',
                'LoginTimeout' => 3,
                'TrustServerCertificate' => true
            );
            $d_conn = @sqlsrv_connect($d_host . ',' . $d_port, $connInfo);
            if ($d_conn === false) {
                $status = 'down';
                $reason = $web_down ? ('Web Server Down + DB Down (' . $db_host . ')') : ('DB Down (' . $db_host . ')');
                $db_info = array('db_ok' => false, 'db_name' => $db_host);
            } else {
                $long_sec = isset($srv['long_query_sec']) && (int)$srv['long_query_sec'] >= 1 ? (int)$srv['long_query_sec'] : 10;
                $long_min = isset($srv['long_query_min']) && (int)$srv['long_query_min'] >= 1 ? (int)$srv['long_query_min'] : 3;
                $long_ms_thresh = $long_sec * 1000;
                $blocked_cnt = 0;
                $long_cnt = 0;
                $max_db_long = 0;
                $blocked_parts = array();
                $long_parts = array();
                $q_sql = "SELECT
                    ISNULL(DB_NAME(r.database_id), '') AS db_nm,
                    ISNULL(SUM(CASE WHEN r.blocking_session_id > 0 THEN 1 ELSE 0 END), 0) AS blocked_cnt,
                    ISNULL(SUM(CASE WHEN r.total_elapsed_time > " . $long_ms_thresh . " THEN 1 ELSE 0 END), 0) AS long_cnt
                    FROM sys.dm_exec_requests r
                    INNER JOIN sys.dm_exec_sessions s ON r.session_id = s.session_id
                    WHERE r.session_id > 50
                      AND r.session_id <> @@SPID
                      AND s.is_user_process = 1
                      AND r.command NOT IN ('WAITFOR', 'AWAITING COMMAND', 'BACKUP DATABASE', 'BACKUP LOG', 'RESTORE DATABASE')
                      AND ISNULL(r.wait_type, '') NOT LIKE 'BROKER%'
                      AND ISNULL(r.wait_type, '') NOT IN ('WAITFOR', 'SP_SERVER_DIAGNOSTICS_SLEEP', 'XE_TIMER_EVENT', 'TRACEWRITE', 'FT_IFTS_SCHEDULER_IDLE_WAIT', 'QDS_ASYNC_QUEUE', 'CLR_AUTO_EVENT', 'HADR_WORK_QUEUE', 'DIRTY_PAGE_POLL', 'REQUEST_FOR_DEADLOCK_SEARCH')
                    GROUP BY DB_NAME(r.database_id)";
                $q_res = @sqlsrv_query($d_conn, $q_sql, array(), array('QueryTimeout' => 3));
                if ($q_res !== false) {
                    while ($q_row = sqlsrv_fetch_array($q_res, SQLSRV_FETCH_ASSOC)) {
                        if (!is_array($q_row)) {
                            continue;
                        }
                        $r_db = isset($q_row['db_nm']) ? trim((string)$q_row['db_nm']) : '';
                        $r_blk = (int)$q_row['blocked_cnt'];
                        $r_lng = (int)$q_row['long_cnt'];
                        if ($r_blk > 0) {
                            $blocked_cnt += $r_blk;
                            if ($r_db !== '') {
                                $blocked_parts[] = $r_db . ': ' . $r_blk;
                            }
                        }
                        if ($r_lng > 0) {
                            $long_cnt += $r_lng;
                            if ($r_lng > $max_db_long) {
                                $max_db_long = $r_lng;
                            }
                            if ($r_db !== '') {
                                $long_parts[] = $r_db . ': ' . $r_lng;
                            }
                        }
                    }
                    sqlsrv_free_stmt($q_res);
                } else {
                    @sqlsrv_query($d_conn, 'SELECT 1', array(), array('QueryTimeout' => 3));
                }
                $blocked_db = implode(', ', $blocked_parts);
                $long_db = implode(', ', $long_parts);

                $db_info = array(
                    'db_ok' => true,
                    'db_name' => $db_host,
                    'blocked' => $blocked_cnt,
                    'long_queries' => $long_cnt,
                    'max_db_long' => $max_db_long,
                    'long_sec' => $long_sec,
                    'long_min' => $long_min,
                    'blocked_db' => $blocked_db,
                    'long_db' => $long_db
                );
                if (!$web_down) {
                    if ($blocked_cnt > 0) {
                        $status = 'hung';
                        $reason = 'DB Blocked: ' . ($blocked_db !== '' ? $blocked_db : $blocked_cnt);
                    } else if ($max_db_long >= $long_min) {
                        if ($status === 'online') {
                            $status = 'slow';
                        }
                        $reason = 'DB Long (>' . $long_sec . 's): ' . ($long_db !== '' ? $long_db : $long_cnt);
                    }
                }
                @sqlsrv_close($d_conn);
            }
        }
    }

    $results[] = array(
        'name' => $srv['name'],
        'url' => $srv['url'],
        'status' => $status,
        'reason' => $reason,
        'http_code' => $http_code,
        'connect_ms' => $connect_ms,
        'ttfb_ms' => $ttfb_ms,
        'total_ms' => $total_ms,
        'slow_ms' => $slow_ms,
        'hung_ms' => $hung_ms,
        'check_interval' => $interval,
        'db_info' => $db_info
    );

    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
}

curl_multi_close($mh);

$down_required_count = 6;
$query_required_count = 6;
$checked_at = date('Y-m-d H:i:s', $now_ts);
$sms_mobiles = loadSmsNumbers($sms_numbers_file, $sms_mobiles);
$down_sms_targets = filterSmsNumbers($sms_mobiles, 'down');
$query_sms_targets = filterSmsNumbers($sms_mobiles, 'query');

foreach ($results as $idx => $r) {
    if (!$due_flags[$idx]) {
        continue;
    }
    if ($test_down && $idx === 0) {
        $td_cnt = (isset($sms_state['__test_down']['count']) ? (int)$sms_state['__test_down']['count'] : 0) + 1;
        $sms_state['__test_down'] = array('count' => $td_cnt, 'ts' => $now_ts);
        if ($td_cnt < $down_required_count) {
            $results[$idx]['status'] = 'slow';
            $results[$idx]['reason'] = 'Verifying down (' . $td_cnt . '/' . $down_required_count . '): ' . $r['reason'];
        }
        $results[$idx]['last_checked'] = $checked_at;
        $results[$idx]['just_checked'] = true;
        continue;
    }
    $srv_key = $r['name'];
    $prev = isset($sms_state[$srv_key]) ? $sms_state[$srv_key] : array();
    if (!is_array($prev)) {
        $prev = array(
            'status' => (string)$prev,
            'down_since' => $prev === 'down' ? $now_ts : 0,
            'down_count' => $prev === 'down' ? $down_required_count : 0,
            'alerted' => $prev === 'down'
        );
    }

    $prev_st = isset($prev['status']) ? $prev['status'] : '';
    $down_since = isset($prev['down_since']) ? (int)$prev['down_since'] : 0;
    $down_count = isset($prev['down_count']) ? (int)$prev['down_count'] : 0;
    $alerted = !empty($prev['alerted']);
    $prev_is_db = !empty($prev['is_db']);
    $query_count = isset($prev['query_count']) ? (int)$prev['query_count'] : 0;
    $query_alerted = !empty($prev['query_alerted']);
    $query_type = isset($prev['query_type']) ? (string)$prev['query_type'] : '';
    $query_since = isset($prev['query_since']) ? (int)$prev['query_since'] : 0;
    $query_db = isset($prev['query_db']) ? (string)$prev['query_db'] : '';
    $results[$idx]['last_checked'] = $checked_at;
    $results[$idx]['just_checked'] = false;

    $db_blocked = (isset($r['db_info']['blocked']) ? (int)$r['db_info']['blocked'] : 0);
    $db_long = (isset($r['db_info']['long_queries']) ? (int)$r['db_info']['long_queries'] : 0);
    $max_db_long_q = isset($r['db_info']['max_db_long']) ? (int)$r['db_info']['max_db_long'] : $db_long;
    $long_min_q = (isset($r['db_info']['long_min']) && (int)$r['db_info']['long_min'] >= 1) ? (int)$r['db_info']['long_min'] : 3;
    $has_long_issue = ($max_db_long_q >= $long_min_q);
    $cur_blocked_db = isset($r['db_info']['blocked_db']) ? trim((string)$r['db_info']['blocked_db']) : '';
    $cur_long_db = isset($r['db_info']['long_db']) ? trim((string)$r['db_info']['long_db']) : '';
    $has_query_issue = (!empty($r['db_info']['db_ok']) && ($db_blocked > 0 || $has_long_issue));
    $srv_name_q = strtoupper(trim($r['name']));
    $db_ip_q = !empty($r['db_info']['db_name']) ? trim($r['db_info']['db_name']) : (string)parse_url($r['url'], PHP_URL_HOST);
    if ($has_query_issue) {
        $query_count++;
        if ($query_since === 0) {
            $query_since = $now_ts;
        }
        $cur_db_name = ($db_blocked > 0 && $cur_blocked_db !== '') ? $cur_blocked_db : $cur_long_db;
        if ($cur_db_name !== '') {
            $query_db = $cur_db_name;
        }
        $db_tag_q = ($db_ip_q !== '') ? (' (' . $db_ip_q . ($query_db !== '' ? ' - ' . $query_db : '') . ')') : ($query_db !== '' ? (' (' . $query_db . ')') : '');
        $cur_q_type = ($db_blocked > 0 && $has_long_issue) ? 'both' : ($db_blocked > 0 ? 'blocked' : 'long');
        if ($query_type === '') {
            $query_type = $cur_q_type;
        } else if ($query_type !== $cur_q_type) {
            $query_type = 'both';
        }
        $send_blocked = $db_blocked > 0 && !empty($app_settings['sms_db_blocked']);
        $send_long = $has_long_issue && !empty($app_settings['sms_db_long']);
        if (!$query_alerted && $query_count >= $query_required_count && !empty($query_sms_targets) && ($send_blocked || $send_long)) {
            $since_hm = date('H:i', $query_since);
            if ($send_blocked && $send_long) {
                $q_msg = $srv_name_q . ' DB Issue' . $db_tag_q . ' - '
                    . $db_blocked . ' blocked & '
                    . $db_long . ' long ' . ($db_long === 1 ? 'query' : 'queries')
                    . ' running since ' . $since_hm;
            } else if ($send_blocked) {
                $q_msg = $srv_name_q . ' DB Blocked' . $db_tag_q . ' - '
                    . $db_blocked . ' blocked ' . ($db_blocked === 1 ? 'query' : 'queries')
                    . ' running since ' . $since_hm;
            } else {
                $q_msg = $srv_name_q . ' DB Slow' . $db_tag_q . ' - '
                    . $db_long . ' long ' . ($db_long === 1 ? 'query' : 'queries')
                    . ' running since ' . $since_hm;
            }
            if (sendDownSms($query_sms_targets, $q_msg)) {
                $query_alerted = true;
            }
        }
        if ($r['status'] !== 'down') {
            if ($query_count < $query_required_count) {
                $results[$idx]['reason'] = $r['reason'] . ' (' . $query_count . '/' . $query_required_count . ')';
            } else {
                $results[$idx]['reason'] = $r['reason'] . ' (' . $query_required_count . '/' . $query_required_count . ($query_alerted ? ' - SMS Sent' : '') . ')';
            }
        }
    } else {
        if ($query_alerted && !empty($query_sms_targets)) {
            $now_hm = date('H:i', $now_ts);
            $db_tag_q = ($db_ip_q !== '') ? (' (' . $db_ip_q . ($query_db !== '' ? ' - ' . $query_db : '') . ')') : ($query_db !== '' ? (' (' . $query_db . ')') : '');
            $recovered_desc = ($query_type === 'blocked')
                ? 'No blocked queries now'
                : (($query_type === 'long') ? 'No long queries now' : 'No blocked/long queries now');
            $q_ok_msg = $srv_name_q . ' DB OK' . $db_tag_q . ' - ' . $recovered_desc . ' (' . $now_hm . ')';
            sendDownSms($query_sms_targets, $q_ok_msg);
        }
        $query_count = 0;
        $query_alerted = false;
        $query_type = '';
        $query_since = 0;
        $query_db = '';
    }

    if ($r['status'] === 'down' && strpos($r['reason'], 'DB Check Error:') !== 0) {
        $is_db_down = (strpos($r['reason'], 'DB Down') === 0 || strpos($r['reason'], 'Database') !== false);
        if ($prev_st !== 'down' || $down_since === 0) {
            $down_since = $now_ts;
            $down_count = 1;
            $alerted = false;
        } else {
            $down_count++;
        }
        $srv_label = (strtolower($r['name']) === 'serp') ? '' : (' ' . $r['name']);
        $down_sms_allowed = $is_db_down ? !empty($app_settings['sms_db_down']) : !empty($app_settings['sms_web_down']);
        if (!$alerted && $down_count >= $down_required_count && !empty($down_sms_targets) && $down_sms_allowed) {
            $clean_reason = str_replace(array('https://', 'http://', '|'), '', $r['reason']);
            $prefix = $is_db_down ? 'SERP SERVER DATABASE DOWN' : 'SERP SERVER DOWN';
            $msg_text = $prefix . $srv_label . ' at ' . $checked_at . ' - ' . $clean_reason;
            if (sendDownSms($down_sms_targets, $msg_text)) {
                $alerted = true;
            }
        }
        if ($down_count < $down_required_count) {
            $results[$idx]['status'] = 'slow';
            $results[$idx]['reason'] = 'Verifying down (' . $down_count . '/' . $down_required_count . '): ' . $r['reason'];
        }
        $sms_state[$srv_key] = array(
            'status' => 'down',
            'down_since' => $down_since,
            'down_count' => $down_count,
            'alerted' => $alerted,
            'is_db' => $is_db_down,
            'query_count' => $query_count,
            'query_alerted' => $query_alerted,
            'query_type' => $query_type,
            'query_since' => $query_since,
            'query_db' => $query_db,
            'last_check_ts' => $now_ts,
            'last_result' => $results[$idx]
        );
    } else {
        $up_sent = true;
        if ($prev_st === 'down' && $alerted && !empty($down_sms_targets)) {
            $srv_label = (strtolower($r['name']) === 'serp') ? '' : (' ' . $r['name']);
            $prefix = $prev_is_db ? 'SERP SERVER DATABASE UP' : 'SERP SERVER UP';
            $msg_text = $prefix . $srv_label . ' working at ' . $checked_at;
            $up_sent = sendDownSms($down_sms_targets, $msg_text);
        }
        if ($up_sent) {
            $sms_state[$srv_key] = array(
                'status' => $r['status'],
                'down_since' => 0,
                'down_count' => 0,
                'alerted' => false,
                'is_db' => false,
                'query_count' => $query_count,
                'query_alerted' => $query_alerted,
                'query_type' => $query_type,
                'query_since' => $query_since,
                'query_db' => $query_db,
                'last_check_ts' => $now_ts,
                'last_result' => $results[$idx]
            );
        } else {
            $sms_state[$srv_key]['query_count'] = $query_count;
            $sms_state[$srv_key]['query_alerted'] = $query_alerted;
            $sms_state[$srv_key]['query_type'] = $query_type;
            $sms_state[$srv_key]['query_since'] = $query_since;
            $sms_state[$srv_key]['query_db'] = $query_db;
            $sms_state[$srv_key]['last_check_ts'] = $now_ts;
            $sms_state[$srv_key]['last_result'] = $results[$idx];
        }
    }
    $results[$idx]['just_checked'] = true;
}
function safeJsonEncode($data, $flags = 0) {
    $useFlags = $flags;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $useFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $json = json_encode($data, $useFlags);
    if ($json === false) {
        array_walk_recursive($data, function (&$val) {
            if (is_string($val)) {
                $val = @mb_convert_encoding($val, 'UTF-8', 'UTF-8');
            }
        });
        $json = json_encode($data, $flags);
    }
    return $json !== false ? $json : '{}';
}

if (!$test_down && !isset($_GET['from_worker'])) {
    unset($sms_state['__test_down']);
}

if (!$test_down) {
    $today_str = date('Y-m-d', $now_ts);
    $daily_hist = loadDailyHistory($daily_history_file, $today_str, $checked_at);
    recordDailyHistory($daily_hist, $results, $now_ts, $checked_at);
    @file_put_contents($daily_history_file, safeJsonEncode($daily_hist, JSON_PRETTY_PRINT));
}

file_put_contents($sms_state_file, safeJsonEncode($sms_state, JSON_PRETTY_PRINT));
if ($lock_fp) {
    @flock($lock_fp, LOCK_UN);
    @fclose($lock_fp);
}

$app_settings = loadMonitorSettings($settings_file);
echo safeJsonEncode(array(
    'checked_at' => $checked_at,
    'skipped_servers' => false,
    'worker_running' => isWorkerRunning(),
    'sms_ip' => $sms_ip,
    'alarm_tone' => $app_settings['alarm_tone'],
    'sms_alerts' => array(
        'web_down' => $app_settings['sms_web_down'],
        'db_down' => $app_settings['sms_db_down'],
        'db_blocked' => $app_settings['sms_db_blocked'],
        'db_long' => $app_settings['sms_db_long']
    ),
    'alert_tones' => array(
        'web_down' => $app_settings['tone_web_down'],
        'db_down' => $app_settings['tone_db_down'],
        'db_blocked' => $app_settings['tone_db_blocked'],
        'db_long' => $app_settings['tone_db_long']
    ),
    'my_network' => array(
        'status' => $net_status,
        'ms' => $net_ms,
        'message' => $net_msg
    ),
    'results' => $results
));
