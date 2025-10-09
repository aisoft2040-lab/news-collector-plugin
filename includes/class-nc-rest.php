<?php
if (!defined('ABSPATH')) exit;

class NC_REST {
    public static function register_routes() {
        register_rest_route(
            'news-collector/v1',
            '/collect',
            [
                'methods'  => 'POST',
                'callback' => [__CLASS__, 'collect'],
                'permission_callback' => function() {
                    return current_user_can('manage_options');
                }
            ]
        );
    }

    public static function collect($request) {
        $sources = $request->get_param('sources');
        $limit   = $request->get_param('limit');
        $resp = NC_Collector_Manager::collect((array)$sources, $limit);
        if ($resp['success']) {
            return rest_ensure_response($resp);
        }
        return new WP_Error('nc_error', '수집 실패', $resp);
    }
}