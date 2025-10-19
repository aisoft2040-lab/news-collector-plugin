<?php
if (!defined('ABSPATH')) exit;

require_once NC_PLUGIN_DIR . 'collectors/class-reddit-collector.php';
require_once NC_PLUGIN_DIR . 'collectors/class-google-news-collector.php';
require_once NC_PLUGIN_DIR . 'collectors/class-category-news-collector.php';

class NC_Collector_Manager {

    public static function collect($sources = [], $limit = null) {
        $limit = $limit ? intval($limit) : intval(get_option('nc_max_items', 20));
        $limit = min(max(1,$limit), 50);

        if (empty($sources)) {
            $sources = ['reddit_topic','reddit_news','google_news','google_news_au'];
        }

        $results = [];
        $errors = [];

        foreach ($sources as $s) {
            try {
                switch ($s) {
                    case 'reddit_topic':
                        $r = new NC_Reddit_Collector();
                        $results['reddit_topic'] = $r->fetchHotTopics($limit);
                        break;
                    case 'reddit_news':
                        $r = new NC_Reddit_Collector();
                        $results['reddit_news'] = $r->fetchHotNews($limit);
                        break;
                    case 'google_news':
                        $g = new NC_Google_News_Collector();
                        $results['google_news'] = $g->fetchHotNews($limit);
                        break;
                    case 'google_news_au':
                        $g = new NC_Google_News_Collector();
                        $results['google_news_au'] = $g->fetchHotNewsByCountry('au', min($limit,20), get_option('nc_google_news_language','en'));
                        break;
                    case 'category_ai':
                        $c = new NC_Category_News_Collector();
                        $results['category_ai'] = $c->collect_ai_news($limit);
                        break;
                    case 'category_economy':
                        $c = new NC_Category_News_Collector();
                        $results['category_economy'] = $c->collect_economy_news($limit);
                        break;
                }
            } catch (Exception $e) {
                nc_log("Collection error $s: ".$e->getMessage());
                $errors[] = $s;
            }
        }

        return [
            'success' => empty($errors),
            'results' => $results,
            'errors' => $errors,
            'timestamp' => current_time('mysql'),
        ];
    }

    public static function ajax_collect() {
        if (!current_user_can('manage_options')) wp_send_json_error(['msg'=>'권한 없음']);
        check_ajax_referer('nc_collect','nonce');

        $sources = isset($_POST['sources']) ? json_decode(stripslashes($_POST['sources']), true) : [];
        if (!is_array($sources)) $sources = [];
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : null;
        $resp = self::collect($sources, $limit);
        if ($resp['success']) wp_send_json_success($resp);
        wp_send_json_error($resp);
    }

    public static function run_default() {
        self::collect();
    }
}