<?php
// Test AI News Collection
error_reporting(E_ALL);
ini_set('display_errors', 1);

// WordPress environment simulation
define('WP_DEBUG', true);
define('ABSPATH', __DIR__ . '/');

// Mock WordPress functions
if (!function_exists('wp_upload_dir')) {
    function wp_upload_dir() {
        return [
            'basedir' => __DIR__,
            'baseurl' => 'http://localhost',
            'path' => __DIR__,
            'url' => 'http://localhost',
            'subdir' => '',
            'error' => false
        ];
    }
}

if (!function_exists('wp_remote_get')) {
    function wp_remote_get($url, $args = []) {
        $context = stream_context_create([
            'http' => [
                'timeout' => 30,
                'user_agent' => 'WordPress/6.0; News Collector Plugin'
            ]
        ]);
        $data = file_get_contents($url, false, $context);
        return ['body' => $data];
    }
}

if (!function_exists('wp_remote_retrieve_body')) {
    function wp_remote_retrieve_body($response) {
        return $response['body'];
    }
}

if (!function_exists('is_wp_error')) {
    function is_wp_error($thing) {
        return false;
    }
}

// Include the collector class
require_once 'collectors/class-category-news-collector.php';

echo "=== AI News Collection Test ===" . PHP_EOL;
echo "VentureBeat AI Feed URL: https://venturebeat.com/category/ai/feed" . PHP_EOL;
echo PHP_EOL;

// Create collector instance
$collector = new NC_Category_News_Collector();

echo "Starting AI news collection..." . PHP_EOL;
$result = $collector->collect_ai_news();

echo "Collection result: " . ($result ? 'SUCCESS' : 'FAILED') . PHP_EOL;
echo PHP_EOL;

// Check if data file was created
if (file_exists('category_ai.json')) {
    $data = json_decode(file_get_contents('category_ai.json'), true);
    echo "✅ Data file created successfully!" . PHP_EOL;
    echo "📊 Collected " . count($data) . " AI news articles" . PHP_EOL;
    echo PHP_EOL;
    
    if (!empty($data)) {
        echo "📰 Sample articles:" . PHP_EOL;
        foreach (array_slice($data, 0, 5) as $i => $item) {
            echo ($i+1) . ". " . $item['title'] . PHP_EOL;
            echo "   Source: " . ($item['source_name'] ?? 'Unknown') . PHP_EOL;
            echo "   Image: " . (!empty($item['image_url']) ? 'YES' : 'NO') . PHP_EOL;
            echo "   URL: " . ($item['url'] ?? 'No URL') . PHP_EOL;
            echo PHP_EOL;
        }
    } else {
        echo "⚠️ Data file is empty" . PHP_EOL;
    }
} else {
    echo "❌ No data file found (category_ai.json)" . PHP_EOL;
}

echo "=== Test Complete ===" . PHP_EOL;
?>