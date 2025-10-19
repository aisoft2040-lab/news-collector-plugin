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
        'images' => $base . '/images',
    ];
    return $paths;
}

function nc_ensure_dirs() {
    $p = nc_get_paths();
    foreach (['data','logs','images'] as $k) {
        if (!file_exists($p[$k])) {
            wp_mkdir_p($p[$k]);
        }
    }
    if (!defined('DATA_DIR')) define('DATA_DIR', $p['data']);
    if (!defined('LOG_DIR')) define('LOG_DIR', $p['logs']);
    if (!defined('IMAGES_DIR')) define('IMAGES_DIR', $p['images']);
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

/**
 * 이미지 다운로드 및 로컬 저장 (개선된 버전)
 */
function nc_download_image($image_url, $post_id = '', $source = '') {
    // 이미지 다운로드 비활성화 확인
    if (!get_option('nc_download_images', 1)) {
        nc_log("이미지 다운로드 비활성화됨: {$image_url}");
        return false; // 원본 URL 사용하도록 false 반환
    }
    
    if (empty($image_url) || !filter_var($image_url, FILTER_VALIDATE_URL)) {
        nc_log("잘못된 이미지 URL: {$image_url}");
        return false;
    }
    
    // 이미지 확장자 검증
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $parsed_url = parse_url($image_url);
    $path_info = pathinfo($parsed_url['path']);
    $extension = strtolower($path_info['extension'] ?? '');
    
    // User-Agent 및 헤더 설정 (더 강화된 버전)
    $headers = [
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36',
        'Accept' => 'image/webp,image/apng,image/*,*/*;q=0.8',
        'Accept-Language' => 'en-US,en;q=0.9',
        'Accept-Encoding' => 'gzip, deflate, br',
        'Cache-Control' => 'no-cache',
        'Pragma' => 'no-cache'
    ];
    
    // Reddit 특별 처리
    if (str_contains($image_url, 'reddit.com') || str_contains($image_url, 'redd.it')) {
        $headers['Referer'] = 'https://www.reddit.com/';
    }
    
    if (!in_array($extension, $allowed_extensions)) {
        // URL에 확장자가 없거나 허용되지 않는 경우 헤더 확인
        $response = wp_remote_head($image_url, [
            'timeout' => 15,
            'headers' => $headers,
            'sslverify' => false,
            'redirection' => 5
        ]);
        
        if (is_wp_error($response)) {
            nc_log("이미지 헤더 확인 실패: {$image_url} - " . $response->get_error_message());
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            nc_log("이미지 헤더 확인 실패: {$image_url} - HTTP {$response_code}");
            return false;
        }
        
        $content_type = wp_remote_retrieve_header($response, 'content-type');
        if (!str_contains($content_type, 'image/')) {
            nc_log("유효하지 않은 이미지 타입: {$image_url} - {$content_type}");
            return false;
        }
        
        // Content-Type에서 확장자 추출
        $type_map = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg', 
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];
        $extension = $type_map[$content_type] ?? 'jpg';
    }
    
    // 디렉토리 확인
    nc_ensure_dirs();
    
    // 파일명 생성 (더 안전한 방식)
    $filename = sanitize_file_name($source . '_' . $post_id . '_' . time() . '.' . $extension);
    $file_path = IMAGES_DIR . '/' . $filename;
    
    // 이미지 다운로드 (재시도 로직 포함)
    $max_retries = 3;
    $retry_count = 0;
    $timeout = intval(get_option('nc_image_download_timeout', 30));
    
    while ($retry_count < $max_retries) {
        $response = wp_remote_get($image_url, [
            'timeout' => $timeout,
            'headers' => $headers,
            'sslverify' => false,
            'redirection' => 5,
            'user-agent' => $headers['User-Agent']
        ]);
        
        if (!is_wp_error($response)) {
            break;
        }
        
        $retry_count++;
        nc_log("이미지 다운로드 재시도 {$retry_count}/{$max_retries}: {$image_url} - " . $response->get_error_message());
        
        if ($retry_count < $max_retries) {
            sleep(1); // 1초 대기 후 재시도
        }
    }
    
    if (is_wp_error($response)) {
        nc_log("이미지 다운로드 최종 실패: {$image_url} - " . $response->get_error_message());
        return false;
    }
    
    $response_code = wp_remote_retrieve_response_code($response);
    if ($response_code !== 200) {
        nc_log("이미지 다운로드 실패: {$image_url} - HTTP {$response_code}");
        return false;
    }
    
    $image_data = wp_remote_retrieve_body($response);
    
    // 이미지 크기 검증 (최소 50x50, 최대 2MB)
    $image_size = strlen($image_data);
    if ($image_size < 1000 || $image_size > 2 * 1024 * 1024) {
        nc_log("이미지 크기 부적절: {$image_url} - {$image_size} bytes");
        return false;
    }
    
    // 파일 저장
    if (file_put_contents($file_path, $image_data)) {
        $upload_dir = wp_upload_dir();
        $relative_path = str_replace($upload_dir['basedir'], '', $file_path);
        $image_url_local = $upload_dir['baseurl'] . $relative_path;
        
        nc_log("이미지 저장 성공: {$filename}");
        return [
            'local_path' => $file_path,
            'local_url' => $image_url_local,
            'filename' => $filename,
            'original_url' => $image_url
        ];
    }
    
    return false;
}

/**
 * 이미지 URL 정리 및 검증
 */
function nc_clean_image_url($url) {
    if (empty($url)) return false;
    
    // Reddit 특별 처리
    if (str_contains($url, 'reddit')) {
        if (in_array($url, ['self', 'default', 'nsfw', 'spoiler'])) {
            return false;
        }
        // Reddit preview 이미지 URL 정리
        $url = str_replace('&amp;', '&', $url);
    }
    
    // 상대 URL을 절대 URL로 변환
    if (str_starts_with($url, '//')) {
        $url = 'https:' . $url;
    }
    
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : false;
}

/**
 * Fallback 이미지 URL 반환
 */
function nc_get_fallback_image($source = '', $category = '') {
    $upload_dir = wp_upload_dir();
    $plugin_url = NC_PLUGIN_URL;
    
    // 소스별 기본 이미지
    $fallback_images = [
        'reddit' => $plugin_url . 'assets/images/reddit-default.png',
        'google' => $plugin_url . 'assets/images/google-news-default.png',
        'default' => $plugin_url . 'assets/images/news-default.png'
    ];
    
    return $fallback_images[$source] ?? $fallback_images['default'];
}