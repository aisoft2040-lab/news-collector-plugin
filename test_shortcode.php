<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Collector - Category News Test</title>
    <style>
        body {
            background: #1a1a1b;
            color: #d7dadc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            text-align: center;
            color: #fff;
            margin-bottom: 40px;
        }
        .demo-shortcode {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            font-family: monospace;
            color: #ffd635;
            text-align: center;
        }
    </style>
    <!-- Include the CSS from our plugin -->
    <link rel="stylesheet" href="assets/css/shortcode.css">
</head>
<body>
    <div class="container">
        <h1>🤖 AI News Collection Test</h1>
        
        <div class="demo-shortcode">
            Shortcode: [category_news category="ai" limit="10" layout="grid" theme="dark"]
        </div>

        <?php
        // Simulate WordPress environment for testing
        define('ABSPATH', __DIR__ . '/');
        
        // Mock time function
        if (!function_exists('nc_time_ago')) {
            function nc_time_ago($timestamp) {
                $time_ago = time() - intval($timestamp);
                if ($time_ago < 60) return 'just now';
                if ($time_ago < 3600) return floor($time_ago / 60) . 'm ago';
                if ($time_ago < 86400) return floor($time_ago / 3600) . 'h ago';
                if ($time_ago < 2592000) return floor($time_ago / 86400) . 'd ago';
                return date('M j, Y', $timestamp);
            }
        }
        
        // Mock WordPress functions
        if (!function_exists('esc_attr')) {
            function esc_attr($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
        }
        if (!function_exists('esc_html')) {
            function esc_html($text) { return htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8'); }
        }
        if (!function_exists('esc_url')) {
            function esc_url($url) { return filter_var($url, FILTER_SANITIZE_URL); }
        }
        if (!function_exists('wp_trim_words')) {
            function wp_trim_words($text, $num_words = 55, $more = null) {
                if (null === $more) $more = __('&hellip;');
                $original_text = $text;
                $text = wp_strip_all_tags($text);
                $words_array = preg_split('/[\s]+/', $text, $num_words + 1, PREG_SPLIT_NO_EMPTY);
                if (count($words_array) > $num_words) {
                    array_pop($words_array);
                    $text = implode(' ', $words_array);
                    $text = $text . $more;
                } else {
                    $text = implode(' ', $words_array);
                }
                return apply_filters('wp_trim_words', $text, $num_words, $more, $original_text);
            }
        }
        if (!function_exists('wp_strip_all_tags')) {
            function wp_strip_all_tags($string) { return strip_tags($string); }
        }
        if (!function_exists('apply_filters')) {
            function apply_filters($tag, $value) { return $value; }
        }
        if (!function_exists('__')) {
            function __($text) { return $text; }
        }
        
        // Include shortcode function
        require_once 'includes/class-nc-shortcodes.php';
        
        // Test the shortcode function
        $shortcode_output = nc_render_category_news([
            'category' => 'ai',
            'limit' => 10,
            'layout' => 'grid',
            'show_images' => 'true',
            'theme' => 'dark'
        ]);
        
        echo $shortcode_output;
        ?>
    </div>
</body>
</html>