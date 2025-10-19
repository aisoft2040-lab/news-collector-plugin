<?php
if (!defined('ABSPATH')) exit;

require_once NC_PLUGIN_DIR . 'includes/class-nc-settings.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-collector-manager.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-admin.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-rest.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-shortcodes.php';

class NC_Loader {

    public static function init() {
        add_action('admin_menu', ['NC_Admin', 'register_menu']);
        add_action('admin_enqueue_scripts', ['NC_Admin', 'enqueue']);
        add_action('rest_api_init', ['NC_REST', 'register_routes']);
        add_action('nc_collect_event', ['NC_Collector_Manager', 'run_default']);
        add_action('wp_ajax_nc_collect', ['NC_Collector_Manager', 'ajax_collect']);
        
        // 커스텀 스케줄 간격 등록
        add_filter('cron_schedules', [__CLASS__, 'add_cron_intervals']);
        
        // Shortcode AJAX 핸들러
        add_action('wp_ajax_nc_get_reddit_data', [__CLASS__, 'ajax_get_reddit_data']);
        add_action('wp_ajax_nopriv_nc_get_reddit_data', [__CLASS__, 'ajax_get_reddit_data']);
        add_action('wp_ajax_nc_get_reddit_news', [__CLASS__, 'ajax_get_reddit_news']);
        add_action('wp_ajax_nopriv_nc_get_reddit_news', [__CLASS__, 'ajax_get_reddit_news']);
    }

    public static function add_cron_intervals($schedules) {
        $schedules['four_hours'] = array(
            'interval' => 4 * 60 * 60, // 4시간 = 4 * 60 * 60초
            'display'  => __('Every 4 Hours')
        );
        return $schedules;
    }

    public static function activate() {
        nc_ensure_dirs();
        if (!wp_next_scheduled('nc_collect_event')) {
            wp_schedule_event(time() + 60, 'four_hours', 'nc_collect_event');
        }
    }

    public static function deactivate() {
        $timestamp = wp_next_scheduled('nc_collect_event');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'nc_collect_event');
        }
    }

    public static function ajax_get_reddit_data() {
        // Nonce 확인
        if (!check_ajax_referer('nc_shortcode_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid nonce']);
            return;
        }

        try {
            // JSON 데이터 로드
            $data = nc_load_json('reddittopic.json');
            
            wp_send_json_success([
                'data' => $data,
                'count' => count($data),
                'timestamp' => current_time('mysql')
            ]);
            
        } catch (Exception $e) {
            wp_send_json_error(['message' => 'Failed to load data: ' . $e->getMessage()]);
        }
    }
    
    public static function ajax_get_reddit_news() {
        // Nonce 확인
        if (!check_ajax_referer('nc_shortcode_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid nonce']);
            return;
        }

        try {
            // JSON 데이터 로드
            $data = nc_load_json('redditnews.json');
            
            wp_send_json_success([
                'data' => $data,
                'count' => count($data),
                'timestamp' => current_time('mysql')
            ]);
            
        } catch (Exception $e) {
            wp_send_json_error(['message' => 'Failed to load data: ' . $e->getMessage()]);
        }
    }
}