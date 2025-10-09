<?php
if (!defined('ABSPATH')) exit;

require_once NC_PLUGIN_DIR . 'includes/class-nc-settings.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-collector-manager.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-admin.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-rest.php';

class NC_Loader {

    public static function init() {
        add_action('admin_menu', ['NC_Admin', 'register_menu']);
        add_action('admin_enqueue_scripts', ['NC_Admin', 'enqueue']);
        add_action('rest_api_init', ['NC_REST', 'register_routes']);
        add_action('nc_collect_event', ['NC_Collector_Manager', 'run_default']);
        add_action('wp_ajax_nc_collect', ['NC_Collector_Manager', 'ajax_collect']);
    }

    public static function activate() {
        nc_ensure_dirs();
        if (!wp_next_scheduled('nc_collect_event')) {
            wp_schedule_event(time() + 60, 'hourly', 'nc_collect_event');
        }
    }

    public static function deactivate() {
        $timestamp = wp_next_scheduled('nc_collect_event');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'nc_collect_event');
        }
    }
}