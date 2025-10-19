<?php
if (!defined('ABSPATH')) {
    exit;
}

class NC_Shortcodes {
    
    public function __construct() {
        add_shortcode('reddit_topics', [$this, 'render_reddit_topics']);
        add_shortcode('reddit_news', [$this, 'render_reddit_news']);
        add_shortcode('google_news', [$this, 'render_google_news']);
        add_shortcode('google_news_au', [$this, 'render_google_news_au']);
        add_shortcode('category_news', 'nc_render_category_news');
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
    }
    
    public function enqueue_frontend_assets() {
        // 현재 페이지에서 shortcode가 사용되는지 확인
        global $post;
        if (is_a($post, 'WP_Post') && (has_shortcode($post->post_content, 'reddit_topics') || 
                                       has_shortcode($post->post_content, 'reddit_news') ||
                                       has_shortcode($post->post_content, 'google_news') ||
                                       has_shortcode($post->post_content, 'google_news_au') ||
                                       has_shortcode($post->post_content, 'category_news'))) {
            wp_enqueue_style(
                'nc-shortcode-style',
                NC_PLUGIN_URL . 'assets/css/shortcode.css',
                [],
                NC_VERSION
            );
            
            wp_enqueue_script(
                'nc-shortcode-script',
                NC_PLUGIN_URL . 'assets/js/shortcode.js',
                ['jquery'],
                NC_VERSION,
                true
            );
            
            // AJAX 설정을 JavaScript에 전달
            wp_localize_script('nc-shortcode-script', 'ncShortcode', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('nc_shortcode_nonce'),
                'dataPath' => wp_upload_dir()['baseurl'] . '/news-collector/data/'
            ]);
        }
    }
    
    public function render_reddit_topics($atts) {
        $atts = shortcode_atts([
            'limit' => 20,
            'layout' => 'grid', // grid, list
            'show_images' => 'true',
            'auto_refresh' => 'false',
            'subreddit' => '', // 특정 서브레딧만 표시
            'min_score' => 0, // 최소 점수
            'theme' => 'dark', // dark, light
            'more_url' => 'https://aisoft.au/reddit-hot-topic/' // more 버튼 링크
        ], $atts);
        
        // 데이터 로드
        $reddit_data = $this->get_reddit_data($atts);
        
        // HTML 생성
        return $this->generate_html($reddit_data, $atts);
    }
    
    public function render_reddit_news($atts) {
        $atts = shortcode_atts([
            'limit' => 20,
            'layout' => 'grid', // grid, list
            'show_images' => 'true',
            'auto_refresh' => 'false',
            'subreddit' => '', // 특정 서브레딧만 표시
            'min_score' => 0, // 최소 점수
            'theme' => 'dark', // dark, light
            'more_url' => 'https://aisoft.au/reddit-hot-news/' // more 버튼 링크
        ], $atts);
        
        // 데이터 로드
        $reddit_news_data = $this->get_reddit_news_data($atts);
        
        // HTML 생성
        return $this->generate_news_html($reddit_news_data, $atts);
    }
    
    private function get_reddit_data($atts) {
        // 업로드 디렉토리의 JSON 파일 읽기
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['basedir'] . '/news-collector/data/reddittopic.json';
        
        if (!file_exists($file_path)) {
            return [];
        }
        
        $data = json_decode(file_get_contents($file_path), true);
        if (!$data || !is_array($data)) {
            return [];
        }
        
        $posts = $data;
        
        // 최소 점수 필터링
        $min_score = intval($atts['min_score']);
        if ($min_score > 0) {
            $posts = array_filter($posts, function($post) use ($min_score) {
                return (intval($post['score'] ?? 0)) >= $min_score;
            });
        }
        
        // 특정 서브레딧 필터링
        if (!empty($atts['subreddit'])) {
            $posts = array_filter($posts, function($post) use ($atts) {
                return isset($post['subreddit']) && 
                       strtolower($post['subreddit']) === strtolower($atts['subreddit']);
            });
        }
        
        // 제한 적용
        $limit = intval($atts['limit']);
        if ($limit > 0) {
            $posts = array_slice($posts, 0, $limit);
        }
        
        return array_values($posts); // 인덱스 재정렬
    }
    
    private function get_reddit_news_data($atts) {
        $upload_dir = wp_upload_dir();
        $data_dir = $upload_dir['basedir'] . '/news-collector/data/';
        $file_path = $data_dir . 'redditnews.json';
        
        if (!file_exists($file_path)) {
            return [];
        }
        
        $json_data = file_get_contents($file_path);
        if (!$json_data) {
            return [];
        }
        
        $data = json_decode($json_data, true);
        if (!is_array($data)) {
            return [];
        }
        
        $posts = $data;
        
        // 최소 점수 필터링
        $min_score = intval($atts['min_score']);
        if ($min_score > 0) {
            $posts = array_filter($posts, function($post) use ($min_score) {
                return (intval($post['score'] ?? 0)) >= $min_score;
            });
        }
        
        // 특정 서브레딧 필터링
        if (!empty($atts['subreddit'])) {
            $posts = array_filter($posts, function($post) use ($atts) {
                return isset($post['subreddit']) && 
                       strtolower($post['subreddit']) === strtolower($atts['subreddit']);
            });
        }
        
        // 제한 적용
        $limit = intval($atts['limit']);
        if ($limit > 0) {
            $posts = array_slice($posts, 0, $limit);
        }
        
        return array_values($posts); // 인덱스 재정렬
    }
    
    private function generate_html($posts, $atts) {
        if (empty($posts)) {
            return '<div class="nc-reddit-topics nc-no-data">
                        <p>📭 No Reddit topics available at the moment.</p>
                        <small>Data will be available after the first collection runs.</small>
                    </div>';
        }
        
        $layout_class = $atts['layout'] === 'list' ? 'nc-layout-list' : 'nc-layout-grid';
        $theme_class = $atts['theme'] === 'light' ? 'nc-theme-light' : 'nc-theme-dark';
        $show_images = $atts['show_images'] === 'true';
        $auto_refresh = $atts['auto_refresh'] === 'true';
        
        ob_start();
        ?>
        <div class="nc-reddit-topics <?php echo esc_attr($layout_class . ' ' . $theme_class); ?>" 
             data-auto-refresh="<?php echo $auto_refresh ? 'true' : 'false'; ?>">
            
            <div class="nc-header">
                <div class="nc-header-left">
                    <h3 class="nc-title">
                        🔥 Reddit Hot Topics
                        <?php if (!empty($atts['subreddit'])): ?>
                            <span class="nc-subtitle">from r/<?php echo esc_html($atts['subreddit']); ?></span>
                        <?php endif; ?>
                    </h3>
                    <div class="nc-meta">
                        <span class="nc-count"><?php echo count($posts); ?> posts</span>
                        <?php if ($auto_refresh): ?>
                            <span class="nc-auto-refresh">🔄 Auto-refresh enabled</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($atts['more_url'])): ?>
                    <div class="nc-header-right">
                        <a href="<?php echo esc_url($atts['more_url']); ?>" class="nc-more-button" target="_blank" rel="noopener noreferrer">more →</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="nc-posts-container" id="nc-posts-container">
                <?php foreach ($posts as $post): ?>
                    <article class="nc-post-card <?php echo (!empty($post['has_image']) && $post['has_image']) ? 'nc-has-image' : 'nc-no-image'; ?>">
                        <div class="nc-post-header">
                            <span class="nc-rank"><?php echo intval($post['rank'] ?? 0); ?></span>
                            <span class="nc-subreddit">r/<?php echo esc_html($post['subreddit'] ?? ''); ?></span>
                        </div>
                        
                        <?php if ($show_images): ?>
                            <?php 
                            $image_url = '';
                            $has_real_image = false;
                            
                            if (!empty($post['image'])) {
                                $image_url = $post['image'];
                                $has_real_image = true;
                            } elseif (!empty($post['thumbnail']) && !in_array($post['thumbnail'], ['self', 'default', 'nsfw', 'spoiler'])) {
                                $image_url = $post['thumbnail'];
                                $has_real_image = true;
                            }
                            ?>
                            
                            <?php if ($image_url): ?>
                                <div class="nc-post-image">
                                    <img src="<?php echo esc_url($image_url); ?>" 
                                         alt="<?php echo esc_attr($post['title'] ?? ''); ?>"
                                         loading="lazy"
                                         onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'nc-post-placeholder\'><div class=\'nc-placeholder-icon\'>🔥</div><span class=\'nc-placeholder-text\'>Topic</span></div>';">
                                </div>
                            <?php else: ?>
                                <div class="nc-post-placeholder">
                                    <div class="nc-placeholder-icon">�</div>
                                    <span class="nc-placeholder-text">Reddit Topic</span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <div class="nc-post-content">
                            <h4 class="nc-post-title">
                                <a href="<?php echo esc_url($post['url'] ?? '#'); ?>" 
                                   target="_blank" rel="noopener noreferrer">
                                    <?php echo esc_html($post['title'] ?? ''); ?>
                                </a>
                            </h4>
                            
                            <div class="nc-post-meta">
                                <span class="nc-score" title="Upvotes">
                                    👍 <?php echo $this->format_number(intval($post['score'] ?? 0)); ?>
                                </span>
                                <span class="nc-comments" title="Comments">
                                    💬 <?php echo $this->format_number(intval($post['comments'] ?? 0)); ?>
                                </span>
                                <span class="nc-author" title="Author">
                                    👤 u/<?php echo esc_html($post['author'] ?? ''); ?>
                                </span>
                                <span class="nc-time" title="Posted">
                                    🕒 <?php echo $this->time_ago($post['created_utc'] ?? time()); ?>
                                </span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            
            <div class="nc-footer">
                <p class="nc-update-time" id="nc-update-time">
                    Last updated: <?php echo current_time('M j, Y \a\t g:i A'); ?>
                </p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    private function generate_news_html($posts, $atts) {
        if (empty($posts)) {
            return '<div class="nc-no-data">
                        <h4>No Reddit news data available yet</h4>
                        <small>Data will be available after the first collection runs.</small>
                    </div>';
        }
        
        $layout_class = $atts['layout'] === 'list' ? 'nc-layout-list' : 'nc-layout-grid';
        $theme_class = $atts['theme'] === 'light' ? 'nc-theme-light' : 'nc-theme-dark';
        $auto_refresh = $atts['auto_refresh'] === 'true';
        $show_images = $atts['show_images'] === 'true';
        
        ob_start();
        ?>
        <div class="nc-reddit-news <?php echo esc_attr($layout_class . ' ' . $theme_class); ?>" 
             data-auto-refresh="<?php echo $auto_refresh ? 'true' : 'false'; ?>">
            
            <div class="nc-header">
                <div class="nc-header-left">
                    <h3 class="nc-title">
                        📰 Reddit News
                        <?php if (!empty($atts['subreddit'])): ?>
                            <span class="nc-subtitle">from r/<?php echo esc_html($atts['subreddit']); ?></span>
                        <?php endif; ?>
                    </h3>
                    <div class="nc-meta">
                        <span class="nc-count"><?php echo count($posts); ?> articles</span>
                        <?php if ($auto_refresh): ?>
                            <span class="nc-auto-refresh">🔄 Auto-refresh enabled</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($atts['more_url'])): ?>
                    <div class="nc-header-right">
                        <a href="<?php echo esc_url($atts['more_url']); ?>" class="nc-more-button" target="_blank" rel="noopener noreferrer">more →</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="nc-posts-container" id="nc-news-container">
                <?php foreach ($posts as $post): ?>
                    <?php 
                    // 이미지 URL 확인
                    $image_url = '';
                    $has_image = false;
                    
                    if ($show_images) {
                        if (!empty($post['image'])) {
                            $image_url = $post['image'];
                            $has_image = true;
                        } elseif (!empty($post['thumbnail']) && !in_array($post['thumbnail'], ['self', 'default', 'nsfw', 'spoiler', ''])) {
                            $image_url = $post['thumbnail'];
                            $has_image = true;
                        }
                    }
                    
                    $card_class = $has_image ? 'nc-has-image' : 'nc-no-image nc-text-only';
                    ?>
                    <article class="nc-post-card <?php echo esc_attr($card_class); ?>">
                        <div class="nc-post-header">
                            <span class="nc-rank"><?php echo intval($post['rank'] ?? 0); ?></span>
                        </div>
                        
                        <?php if ($has_image && $image_url): ?>
                            <div class="nc-post-image">
                                <img src="<?php echo esc_url($image_url); ?>" 
                                     alt="<?php echo esc_attr($post['title'] ?? ''); ?>"
                                     loading="lazy"
                                     onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'nc-post-placeholder\'><div class=\'nc-placeholder-icon\'>📰</div><span class=\'nc-placeholder-text\'>News</span></div>';">
                            </div>
                        <?php elseif ($show_images): ?>
                            <div class="nc-post-placeholder">
                                <div class="nc-placeholder-icon">📰</div>
                                <span class="nc-placeholder-text">Reddit News</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="nc-post-content">
                            <h4 class="nc-post-title">
                                <a href="<?php echo esc_url($post['url'] ?? '#'); ?>" 
                                   target="_blank" 
                                   rel="noopener noreferrer">
                                    <?php echo esc_html($post['title'] ?? 'No title'); ?>
                                </a>
                            </h4>
                            
                            <?php if (!empty($post['selftext'])): ?>
                                <div class="nc-post-excerpt">
                                    <?php echo esc_html(wp_trim_words($post['selftext'], 30)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="nc-post-meta">
                                <span class="nc-subreddit">
                                    r/<?php echo esc_html($post['subreddit'] ?? 'unknown'); ?>
                                </span>
                                <span class="nc-author">
                                    by u/<?php echo esc_html($post['author'] ?? 'unknown'); ?>
                                </span>
                                <span class="nc-stats">
                                    <span class="nc-score">
                                        🔺 <?php echo $this->format_number($post['score'] ?? 0); ?>
                                    </span>
                                    <span class="nc-comments">
                                        💬 <?php echo $this->format_number($post['num_comments'] ?? 0); ?>
                                    </span>
                                </span>
                                <span class="nc-time">
                                    <?php echo $this->time_ago($post['created_utc'] ?? time()); ?>
                                </span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    private function time_ago($timestamp) {
        $time_ago = time() - intval($timestamp);
        
        if ($time_ago < 60) return 'just now';
        if ($time_ago < 3600) return floor($time_ago / 60) . 'm ago';
        if ($time_ago < 86400) return floor($time_ago / 3600) . 'h ago';
        if ($time_ago < 2592000) return floor($time_ago / 86400) . 'd ago';
        
        return date('M j, Y', $timestamp);
    }
    
    private function format_number($num) {
        if ($num >= 1000000) {
            return number_format($num / 1000000, 1) . 'M';
        } elseif ($num >= 1000) {
            return number_format($num / 1000, 1) . 'K';
        }
        return number_format($num);
    }
    
    public function render_google_news($atts) {
        $atts = shortcode_atts([
            'limit' => 20,
            'layout' => 'grid', // grid, list
            'show_images' => 'true',
            'auto_refresh' => 'false',
            'theme' => 'dark', // dark, light
            'more_url' => 'https://aisoft.au/hot-news-world/' // more 버튼 링크
        ], $atts);
        
        // 데이터 로드
        $google_news_data = $this->get_google_news_data($atts);
        
        // HTML 생성
        return $this->generate_google_news_html($google_news_data, $atts);
    }
    
    public function render_google_news_au($atts) {
        $atts = shortcode_atts([
            'limit' => 20,
            'layout' => 'grid', // grid, list
            'show_images' => 'true',
            'auto_refresh' => 'false',
            'theme' => 'dark', // dark, light
            'more_url' => 'https://aisoft.au/hot-news-australia/' // more 버튼 링크
        ], $atts);
        
        // 데이터 로드
        $google_news_au_data = $this->get_google_news_au_data($atts);
        
        // HTML 생성
        return $this->generate_google_news_html($google_news_au_data, $atts, 'au');
    }
    
    private function get_google_news_data($atts) {
        // 업로드 디렉토리의 JSON 파일 읽기
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['basedir'] . '/news-collector/data/googlenews.json';
        
        if (!file_exists($file_path)) {
            return [];
        }
        
        $data = json_decode(file_get_contents($file_path), true);
        if (!$data || !is_array($data)) {
            return [];
        }
        
        $posts = $data;
        
        // 제한 적용
        $limit = intval($atts['limit']);
        if ($limit > 0) {
            $posts = array_slice($posts, 0, $limit);
        }
        
        return array_values($posts); // 인덱스 재정렬
    }
    
    private function get_google_news_au_data($atts) {
        // 업로드 디렉토리의 JSON 파일 읽기
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['basedir'] . '/news-collector/data/googlenews_au.json';
        
        if (!file_exists($file_path)) {
            return [];
        }
        
        $data = json_decode(file_get_contents($file_path), true);
        if (!$data || !is_array($data)) {
            return [];
        }
        
        $posts = $data;
        
        // 제한 적용
        $limit = intval($atts['limit']);
        if ($limit > 0) {
            $posts = array_slice($posts, 0, $limit);
        }
        
        return array_values($posts); // 인덱스 재정렬
    }
    
    private function generate_google_news_html($posts, $atts, $type = 'world') {
        if (empty($posts)) {
            return '<div class="nc-no-data">
                        <h4>No Google News data available yet</h4>
                        <small>Data will be available after the first collection runs.</small>
                    </div>';
        }
        
        $layout_class = $atts['layout'] === 'list' ? 'nc-layout-list' : 'nc-layout-grid';
        $theme_class = $atts['theme'] === 'light' ? 'nc-theme-light' : 'nc-theme-dark';
        $show_images = $atts['show_images'] === 'true';
        $auto_refresh = $atts['auto_refresh'] === 'true';
        
        $title_text = $type === 'au' ? '📰 SBS Australia News' : '🌍 SBS World News';
        
        ob_start();
        ?>
        <div class="nc-google-news <?php echo esc_attr($layout_class . ' ' . $theme_class); ?>" 
             data-auto-refresh="<?php echo $auto_refresh ? 'true' : 'false'; ?>">
            
            <div class="nc-header">
                <div class="nc-header-left">
                    <h3 class="nc-title">
                        <?php echo $title_text; ?>
                    </h3>
                    <div class="nc-meta">
                        <span class="nc-count"><?php echo count($posts); ?> articles</span>
                        <?php if ($auto_refresh): ?>
                            <span class="nc-auto-refresh">🔄 Auto-refresh enabled</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($atts['more_url'])): ?>
                    <div class="nc-header-right">
                        <a href="<?php echo esc_url($atts['more_url']); ?>" class="nc-more-button" target="_blank" rel="noopener noreferrer">more →</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="nc-posts-container" id="nc-google-news-container">
                <?php foreach ($posts as $post): ?>
                    <article class="nc-post-card <?php echo (!empty($post['has_image']) && $post['has_image']) ? 'nc-has-image' : 'nc-no-image'; ?>">
                        <div class="nc-post-header">
                            <span class="nc-rank"><?php echo intval($post['rank'] ?? 0); ?></span>
                        </div>
                        
                        <?php if ($show_images && !empty($post['image_url'])): ?>
                            <div class="nc-post-image">
                                <img src="<?php echo esc_url($post['image_url']); ?>" 
                                     alt="<?php echo esc_attr($post['title'] ?? 'News image'); ?>"
                                     loading="lazy"
                                     onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'nc-post-placeholder\'><div class=\'nc-placeholder-icon\'>📰</div><span class=\'nc-placeholder-text\'>News</span></div>';">
                            </div>
                        <?php endif; ?>
                        
                        <div class="nc-post-content">
                            <h4 class="nc-post-title">
                                <a href="<?php echo esc_url($post['url'] ?? '#'); ?>" 
                                   target="_blank" 
                                   rel="noopener noreferrer">
                                    <?php echo esc_html($post['title'] ?? 'No title'); ?>
                                </a>
                            </h4>
                            
                            <?php if (!empty($post['description'])): ?>
                                <div class="nc-post-excerpt">
                                    <?php echo esc_html(wp_trim_words($post['description'], 30)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="nc-post-meta">
                                <span class="nc-source">
                                    <?php echo esc_html($post['source'] ?? 'SBS News'); ?>
                                </span>
                                <span class="nc-time">
                                    <?php echo $this->time_ago(strtotime($post['published_date'] ?? time())); ?>
                                </span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// 초기화
new NC_Shortcodes();

// Category News Shortcode Function
function nc_render_category_news($atts) {
    $atts = shortcode_atts([
        'category' => 'ai',
        'limit' => 20,
        'layout' => 'grid',
        'show_images' => 'true',
        'theme' => 'dark',
        'more_url' => '' // more 버튼 링크 (비어있으면 카테고리별 기본 URL 사용)
    ], $atts);
    
    // 카테고리별 기본 URL 설정
    if (empty($atts['more_url'])) {
        $default_urls = [
            'ai' => 'https://aisoft.au/ai-hot-topic/',
            'economy' => 'https://aisoft.au/economy/',
            'security' => 'https://aisoft.au/security/'
        ];
        $atts['more_url'] = isset($default_urls[$atts['category']]) ? $default_urls[$atts['category']] : '';
    }
    
    // 데이터 로드
    $upload_dir = wp_upload_dir();
    $category = $atts['category'];
    $file_path = $upload_dir['basedir'] . "/news-collector/data/category_{$category}.json";
    
    if (!file_exists($file_path)) {
        $category_name = ucfirst($atts['category']);
        return '<div class="nc-no-data">
                    <h4>No ' . esc_html($category_name) . ' news data available yet</h4>
                    <small>Data will be available after the first collection runs.</small>
                </div>';
    }
    
    $data = json_decode(file_get_contents($file_path), true);
    if (!$data || !is_array($data)) {
        return '<div class="nc-no-data"><h4>Error loading category news data</h4></div>';
    }
    
    $posts = $data;
    
    // 제한 적용
    $limit = intval($atts['limit']);
    if ($limit > 0) {
        $posts = array_slice($posts, 0, $limit);
    }
    
    if (empty($posts)) {
        return '<div class="nc-no-data"><h4>No news articles found</h4></div>';
    }
    
    $layout_class = $atts['layout'] === 'list' ? 'nc-layout-list' : 'nc-layout-grid';
    $theme_class = $atts['theme'] === 'light' ? 'nc-theme-light' : 'nc-theme-dark';
    $show_images = $atts['show_images'] === 'true';
    
    $category_name = ucfirst($atts['category']);
    
    // 카테고리별 아이콘 설정
    $category_icons = [
        'ai' => '🤖',
        'economy' => '📈',
        'security' => '🔒',
        'tech' => '💻'
    ];
    $title_icon = isset($category_icons[$atts['category']]) ? $category_icons[$atts['category']] : '📰';
    
    ob_start();
    ?>
    <div class="nc-category-news <?php echo esc_attr($layout_class . ' ' . $theme_class); ?>">
        <div class="nc-header">
            <div class="nc-header-left">
                <h3 class="nc-title">
                    <?php echo $title_icon; ?> <?php echo esc_html($category_name); ?> News
                </h3>
                <div class="nc-meta">
                    <span class="nc-count"><?php echo count($posts); ?> articles</span>
                </div>
            </div>
            <?php if (!empty($atts['more_url'])): ?>
                <div class="nc-header-right">
                    <a href="<?php echo esc_url($atts['more_url']); ?>" class="nc-more-button" target="_blank" rel="noopener noreferrer">more →</a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="nc-posts-container">
            <?php foreach ($posts as $post): ?>
                <article class="nc-post-card <?php echo (!empty($post['has_image']) && $post['has_image']) ? 'nc-has-image' : 'nc-no-image'; ?>">
                    <div class="nc-post-header">
                        <span class="nc-rank"><?php echo intval($post['rank'] ?? 0); ?></span>
                    </div>
                    
                    <?php if ($show_images && !empty($post['image_url'])): ?>
                        <div class="nc-post-image">
                            <img src="<?php echo esc_url($post['image_url']); ?>" 
                                 alt="<?php echo esc_attr($post['title'] ?? 'News image'); ?>"
                                 loading="lazy"
                                 onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'nc-post-placeholder\'><div class=\'nc-placeholder-icon\'><?php echo $title_icon; ?></div><span class=\'nc-placeholder-text\'><?php echo esc_js($category_name); ?></span></div>';">
                        </div>
                    <?php endif; ?>
                    
                    <div class="nc-post-content">
                        <h4 class="nc-post-title">
                            <a href="<?php echo esc_url($post['url'] ?? '#'); ?>" 
                               target="_blank" 
                               rel="noopener noreferrer">
                                <?php echo esc_html($post['title'] ?? 'No title'); ?>
                            </a>
                        </h4>
                        
                        <?php if (!empty($post['description']) && $atts['layout'] === 'list'): ?>
                            <div class="nc-post-excerpt">
                                <?php echo esc_html(wp_trim_words($post['description'], 30)); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="nc-post-meta">
                            <span class="nc-source">
                                <?php echo esc_html($post['source_name'] ?? 'Unknown'); ?>
                            </span>
                            <?php if (!empty($post['author'])): ?>
                                <span class="nc-author">
                                    by <?php echo esc_html($post['author']); ?>
                                </span>
                            <?php endif; ?>
                            <span class="nc-time">
                                <?php echo nc_time_ago(strtotime($post['published_date'] ?? time())); ?>
                            </span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}