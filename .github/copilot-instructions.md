# News Collector Plugin - AI Development Guide

## Architecture: Data Pipeline

```
External APIs → Collectors → JSON Files → Shortcodes → WordPress Frontend
                     ↓
              NC_Collector_Manager (orchestrator)
                     ↓
              4-hour WP-Cron + Manual AJAX triggers
```

**Critical constraint**: JSON files are the source of truth - collectors write, shortcodes read. No database.

## Core Component Responsibilities

| Component | File | Purpose |
|-----------|------|---------|
| `NC_Loader` | `includes/class-nc-loader.php` | WordPress hooks, cron (4-hour interval), AJAX endpoints registration |
| `NC_Collector_Manager` | `includes/class-nc-collector-manager.php` | Routes collection requests to specific collectors via switch statement |
| Collectors | `collectors/class-*-collector.php` | Fetch external data, standardize format, save JSON |
| `NC_Shortcodes` | `includes/class-nc-shortcodes.php` | Read JSON files, render HTML with grid/list layouts |
| `NC_Admin` | `includes/class-nc-admin.php` | Dashboard UI, manual collection triggers, statistics display |

## Adding New News Sources (4-Step Pattern)

### 1. Create Collector Class
```php
// collectors/class-{source}-collector.php
class NC_{Source}_Collector {
    public function fetch{Type}($limit = 20) {
        // HTTP request
        $response = wp_remote_get($url, ['timeout' => 30, 'headers' => [...]]);
        if (is_wp_error($response)) throw new Exception('Request failed');
        
        // Parse (JSON/XML)
        $xml = @simplexml_load_string(wp_remote_retrieve_body($response));
        
        // Standardize to required format
        $formatted = [/* see Data Structure below */];
        
        // Save and return
        nc_save_json('{source}.json', $formatted);
        return $formatted;
    }
}
```

### 2. Register in Manager
Add case in `NC_Collector_Manager::collect()` switch:
```php
case 'source_name':
    $collector = new NC_{Source}_Collector();
    $results['source_name'] = $collector->fetch{Type}($limit);
    break;
```

### 3. Add Admin Button
In `NC_Admin::render_dashboard()`:
```php
<button class="button" onclick="NC_collect(['source_name'])">Source Name</button>
```

Update `NC_Admin::get_stats()` file mapping:
```php
'Source Title' => 'source_name.json'
```

### 4. Create Shortcode
In `NC_Shortcodes` or standalone function:
```php
public function render_source_name($atts) {
    $atts = shortcode_atts(['limit' => 20, 'layout' => 'grid', ...], $atts);
    $data = nc_load_json('source_name.json');
    return $this->generate_html($data, $atts);
}
```

## Required Data Structure (All Collectors)

```php
[
    'rank' => $index + 1,           // Sequential number
    'title' => $title,              // Required
    'url' => $url,                  // Required
    'published_date' => 'Y-m-d H:i:s', // Required
    'source' => 'identifier',       // e.g., 'venturebeat'
    'description' => $text,         // Optional, for list layout
    'image_url' => $url,            // Optional, for grid layout
    'has_image' => (bool),          // true if image_url exists
    // Source-specific fields (score, author, etc.)
]
```

## RSS/XML Parsing Pattern

Based on `NC_Google_News_Collector` and `NC_Category_News_Collector`:

```php
$xml = @simplexml_load_string($body);
$items = $xml->channel->item ?? [];

foreach ($items as $item) {
    $title = (string) $item->title;
    $description = strip_tags((string) $item->description);
    
    // Image extraction hierarchy:
    // 1. <enclosure type="image/*" url="...">
    if (isset($item->enclosure) && strpos((string)$item->enclosure['type'], 'image/') === 0) {
        $image_url = (string)$item->enclosure['url'];
    }
    
    // 2. <media:content> or <media:thumbnail> namespace
    $namespaces = $item->getNamespaces(true);
    if (isset($namespaces['media'])) {
        $media = $item->children($namespaces['media']);
        if (isset($media->content)) $image_url = (string)$media->content['url'];
    }
    
    // 3. Parse <img src="..."> from description
    preg_match('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $description, $matches);
    if (!empty($matches[1])) $image_url = $matches[1];
}
```

## Reddit OAuth2 Authentication

See `NC_Reddit_Collector::authenticate()`:

```php
// Basic Auth header: client_id:client_secret
$args['headers']['Authorization'] = 'Basic ' . base64_encode($client_id . ':' . $client_secret);
$args['body'] = ['grant_type' => 'password', 'username' => ..., 'password' => ...];

$response = wp_remote_post('https://www.reddit.com/api/v1/access_token', $args);
$this->accessToken = json_decode($body)['access_token'];

// Use Bearer token for API requests
$args['headers']['Authorization'] = 'Bearer ' . $this->accessToken;
wp_remote_get('https://oauth.reddit.com/r/all/hot', $args);
```

**Critical**: Store credentials in WordPress options with `nc_` prefix (e.g., `nc_reddit_client_id`).

## Shortcode Rendering Pattern

Standard attributes and CSS classes:

```php
shortcode_atts([
    'limit' => 20,
    'layout' => 'grid',          // 'grid' (image-focused) or 'list' (with descriptions)
    'show_images' => 'true',
    'theme' => 'dark',           // 'dark' or 'light'
    'auto_refresh' => 'false'
], $atts);

// HTML structure
<div class="nc-{source}-news nc-layout-<?= $layout ?> nc-theme-<?= $theme ?>">
    <div class="nc-posts-container">
        <article class="nc-post-card nc-has-image">  <!-- or nc-no-image -->
            <div class="nc-post-image">...</div>
            <div class="nc-post-content">
                <h4 class="nc-post-title">...</h4>
                <div class="nc-post-meta">...</div>
            </div>
        </article>
    </div>
</div>
```

**No data state**: Always show helpful message:
```php
if (empty($posts)) {
    return '<div class="nc-no-data">
        <h4>No data available yet</h4>
        <small>Data will appear after first collection runs.</small>
    </div>';
}
```

## File System Operations

All data stored in `wp-content/uploads/news-collector/`:
- `data/*.json` - Collection results
- `logs/application.log` - Debug logs
- `images/` - Downloaded images (feature disabled by default)

**Always call first**:
```php
nc_ensure_dirs();  // Creates directories if missing, defines constants
```

**Helper functions** in `includes/helpers.php`:
```php
nc_save_json($filename, $data);     // Saves to data/ with pretty print
nc_load_json($filename);            // Reads from data/, returns array or []
nc_log($message);                   // Appends to logs/application.log with timestamp
nc_time_ago($timestamp);            // Korean time format: "5분 전", "2시간 전"
```

## WordPress Integration Patterns

### AJAX Collection Trigger
```php
// Frontend JavaScript (admin.js)
window.NC_collect = function(sources) {
    $.post(NCCollector.ajax, {
        action: 'nc_collect',
        nonce: NCCollector.nonce,
        sources: JSON.stringify(sources)  // ['reddit_topic', 'google_news']
    });
}

// Backend handler (NC_Collector_Manager::ajax_collect)
check_ajax_referer('nc_collect', 'nonce');
if (!current_user_can('manage_options')) wp_send_json_error();
$sources = json_decode(stripslashes($_POST['sources']), true);
```

### Cron Scheduling
```php
// Register custom interval (NC_Loader::add_cron_intervals)
$schedules['four_hours'] = ['interval' => 4 * 60 * 60, 'display' => 'Every 4 Hours'];

// Schedule on activation (NC_Loader::activate)
if (!wp_next_scheduled('nc_collect_event')) {
    wp_schedule_event(time() + 60, 'four_hours', 'nc_collect_event');
}

// Hook handler
add_action('nc_collect_event', ['NC_Collector_Manager', 'run_default']);
```

## Error Handling & Logging

Collectors throw exceptions with Korean messages:
```php
if (is_wp_error($response)) {
    throw new Exception('Reddit API 요청 실패: ' . $response->get_error_message());
}

$code = wp_remote_retrieve_response_code($response);
if ($code !== 200) {
    throw new Exception("Google News 수집 실패: HTTP $code");
}
```

Manager catches and logs:
```php
try {
    $results['source'] = $collector->fetchData($limit);
} catch (Exception $e) {
    nc_log("Collection error $source: " . $e->getMessage());
    $errors[] = $source;
}
```

## CSS Theme System

Two themes in `assets/css/shortcode.css`:

```css
.nc-theme-dark {
    background-color: #1a1a1b;
    color: #d7dadc;
}

.nc-theme-light {
    background-color: #ffffff;
    color: #1c1c1c;
}

/* Layout differences */
.nc-layout-grid .nc-post-image { height: 160px; }  /* Image-focused */
.nc-layout-list .nc-post-excerpt { display: block; } /* Shows description */
```

## Testing Workflow

1. **Manual trigger**: WordPress Admin → News Collector → Click source button
2. **Check logs**: View `wp-content/uploads/news-collector/logs/application.log`
3. **Verify JSON**: Check file exists in `data/` folder with correct structure
4. **Test shortcode**: Create WordPress post with `[shortcode_name limit="5"]`
5. **Validate HTML**: Inspect for `.nc-post-card` classes and proper nesting

**WP-CLI commands** (if available):
```bash
wp cron event list              # Verify nc_collect_event scheduled
wp cron test nc_collect_event   # Manually trigger cron
```

## Current Shortcodes

| Shortcode | Source | Data File | Attributes |
|-----------|--------|-----------|------------|
| `[reddit_topics]` | r/all hot | `reddittopic.json` | limit, layout, show_images, theme, subreddit, min_score |
| `[reddit_news]` | r/news | `redditnews.json` | Same as above |
| `[google_news]` | SBS World | `googlenews.json` | limit, layout, show_images, theme |
| `[google_news_au]` | SBS Australia | `googlenews_au.json` | Same as above |
| `[category_news category="ai"]` | VentureBeat AI | `category_ai.json` | category, limit, layout, show_images, theme |

## Extension Points

To add new category (e.g., economy):
1. Add method in `NC_Category_News_Collector::collect_economy_news()`
2. Register in manager: `case 'category_economy'`
3. Use existing shortcode: `[category_news category="economy"]`

To support new RSS source:
- Follow 4-step pattern above
- Ensure RSS feed has standard `<channel><item>` structure
- Reuse image extraction logic from existing collectors