<?php
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

set_time_limit(0);
date_default_timezone_set('Asia/Colombo');

$worker_lock = @fopen(__DIR__ . '/worker.lock', 'c');
if (!$worker_lock || !@flock($worker_lock, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . "] Worker already running.\n";
    exit(0);
}

$url_file = __DIR__ . '/worker_url.txt';
$default_url = 'http://127.0.0.1/serp/server_monitor/monitor_api.php?action=check&from_worker=1';
$start_mtime = @filemtime(__FILE__);

echo '[' . date('Y-m-d H:i:s') . "] SERP Monitor Worker started.\n";

while (true) {
    clearstatcache(true, __FILE__);
    if ($start_mtime && @filemtime(__FILE__) !== $start_mtime) {
        break;
    }

    $url = $default_url;
    if (file_exists($url_file)) {
        $saved = trim((string)@file_get_contents($url_file));
        if ($saved !== '') {
            $url = $saved;
        }
    }

    $ctx = stream_context_create(array(
        'http' => array(
            'method' => 'GET',
            'timeout' => 20,
            'ignore_errors' => true
        ),
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false
        )
    ));
    @file_get_contents($url, false, $ctx);
    sleep(5);
}
