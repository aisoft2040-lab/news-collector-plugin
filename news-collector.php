<?php
/**
 * Plugin Name: News Collector
 * Description: Reddit & Google News 수집 대시보드 (Standalone 프로젝트 WP 플러그인화)
 * Version: 1.0.0
 * Author: aisoft2040-lab
 * Text Domain: news-collector
 */

if (!defined('ABSPATH')) exit;

define('NC_PLUGIN_FILE', __FILE__);
define('NC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('NC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('NC_VERSION', '1.0.0');

require_once NC_PLUGIN_DIR . 'includes/helpers.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-loader.php';

register_activation_hook(__FILE__, ['NC_Loader', 'activate']);
register_deactivation_hook(__FILE__, ['NC_Loader', 'deactivate']);

NC_Loader::init();