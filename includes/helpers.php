<?php
if (!defined('ABSPATH')) exit;

function nc_get_paths() {
    static $paths = null;
    if ($paths !== null) return $paths;
    $upload = wp_upload_dir();
    $base = trailingslashit($upload['basedir']) . 'news-collector';
    $paths = [
        'base' => $base,
        'data' => $base . '/data',
        'logs' => $base . '/logs',
    ];
    return $paths;
}

function nc_ensure_dirs() {
    $p = nc_get_paths();
    foreach (['data','logs'] as $k) {
        if (!file_exists($p[$k])) {
            wp_mkdir_p($p[$k]);
        }
    }
    if (!defined('DATA_DIR')) define('DATA_DIR', $p['data']);
    if (!defined('LOG_DIR')) define('LOG_DIR', $p['logs']);
}

function nc_log($message) {
    nc_ensure_dirs();
    $file = LOG_DIR . '/application.log';
    $timestamp = current_time('mysql');
    file_put_contents($file, "[$timestamp] $message\n", FILE_APPEND | LOCK_EX);
}

function nc_load_json($filename) {
    nc_ensure_dirs();
    $file = DATA_DIR . '/' . $filename;
    if (file_exists($file)) {
        $json = json_decode(file_get_contents($file), true);
        return is_array($json) ? $json : [];
    }
    return [];
}

function nc_save_json($filename, $data) {
    nc_ensure_dirs();
    $file = DATA_DIR . '/' . $filename;
    file_put_contents(
        $file,
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    );
    nc_log($filename . ' 저장 (' . count($data) . '개)');
}

function nc_time_ago($timestamp) {
    $diff = time() - intval($timestamp);
    if ($diff < 60) return '방금 전';
    if ($diff < 3600) return floor($diff/60) . '분 전';
    if ($diff < 86400) return floor($diff/3600) . '시간 전';
    return floor($diff/86400) . '일 전';
}