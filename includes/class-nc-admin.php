<?php
if (!defined('ABSPATH')) exit;

class NC_Admin {

    public static function register_menu() {
        add_menu_page(
            'News Collector',
            'News Collector',
            'manage_options',
            'news-collector',
            [__CLASS__,'render_dashboard'],
            'dashicons-rss',
            58
        );
        add_submenu_page(
            'news-collector',
            'All News',
            'All News',
            'manage_options',
            'news-collector-all',
            [__CLASS__,'render_all_news']
        );
        add_submenu_page(
            'news-collector',
            'Settings',
            'Settings',
            'manage_options',
            'news-collector-settings',
            ['NC_Settings','render_page']
        );
    }

    public static function enqueue($hook) {
        if (strpos($hook,'news-collector') === false) return;
        wp_enqueue_style('nc-admin', NC_PLUGIN_URL.'assets/css/admin.css', [], NC_VERSION);
        wp_enqueue_script('nc-admin', NC_PLUGIN_URL.'assets/js/admin.js', ['jquery'], NC_VERSION, true);
        wp_localize_script('nc-admin','NCCollector',[
            'ajax' => admin_url('admin-ajax.php'),
            'nonce'=> wp_create_nonce('nc_collect')
        ]);
    }

    public static function render_dashboard() {
        if (!current_user_can('manage_options')) return;
        $stats = self::get_stats();
        $previews = self::get_previews();
        ?>
        <div class="wrap">
            <h1>News Collector Dashboard</h1>
            <p class="nc-actions">
                <button class="button button-primary" onclick="NC_collect(['reddit_topic','reddit_news','google_news','google_news_au','category_ai','category_economy'])">전체 수집</button>
                <button class="button" onclick="NC_collect(['reddit_topic'])">Reddit 토픽</button>
                <button class="button" onclick="NC_collect(['reddit_news'])">Reddit 뉴스</button>
                <button class="button" onclick="NC_collect(['google_news'])">Google 뉴스</button>
                <button class="button" onclick="NC_collect(['google_news_au'])">AU 뉴스</button>
                <button class="button button-secondary" onclick="NC_collect(['category_ai'])" style="background-color: #ff6b35; color: white; border-color: #ff6b35;">🤖 AI 뉴스</button>
                <button class="button button-secondary" onclick="NC_collect(['category_economy'])" style="background-color: #2ecc71; color: white; border-color: #2ecc71;">📈 Economy 뉴스</button>
            </p>
            <h2>통계</h2>
            <div class="nc-stats-grid">
                <?php foreach ($stats as $s): ?>
                    <div class="nc-stat-box">
                        <h3><?php echo esc_html($s['title']); ?></h3>
                        <p class="count"><?php echo intval($s['count']); ?></p>
                        <p class="updated">Updated: <?php echo esc_html($s['updated']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <h2>미리보기</h2>
            <ul>
                <?php foreach ($previews as $p): ?>
                    <li>
                        <strong><?php echo esc_html($p['source']); ?>:</strong>
                        <?php echo esc_html($p['title']); ?> (<?php echo esc_html($p['time']); ?>)
                        <a href="<?php echo admin_url('admin.php?page=news-collector-all'); ?>">자세히</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }

    public static function render_all_news() {
        if (!current_user_can('manage_options')) return;
        $redditTopics = nc_load_json('reddittopic.json');
        $redditNews   = nc_load_json('redditnews.json');
        $googleNews   = nc_load_json('googlenews.json');
        $googleNewsAU = nc_load_json('googlenews_au.json');
        $categoryAI   = nc_load_json('category_ai.json');
        $categoryEconomy = nc_load_json('category_economy.json');
        ?>
        <div class="wrap">
            <h1>All News</h1>

            <h2>Reddit Topics</h2>
            <ol>
                <?php foreach ($redditTopics as $item): ?>
                    <li><?php echo esc_html(mb_strimwidth($item['title'],0,120,'...')); ?>
                        (<?php echo esc_html(nc_time_ago($item['created_utc'] ?? time())); ?>)</li>
                <?php endforeach; ?>
            </ol>

            <h2>Reddit News</h2>
            <ol>
                <?php foreach ($redditNews as $item): ?>
                    <li><?php echo esc_html(mb_strimwidth($item['title'],0,120,'...')); ?></li>
                <?php endforeach; ?>
            </ol>

            <h2>Google News</h2>
            <ol>
                <?php foreach ($googleNews as $item): ?>
                    <li><?php echo esc_html(mb_strimwidth($item['title'],0,140,'...')); ?></li>
                <?php endforeach; ?>
            </ol>

            <h2>Google News (AU)</h2>
            <ol>
                <?php foreach ($googleNewsAU as $item): ?>
                    <li><?php echo esc_html(mb_strimwidth($item['title'],0,140,'...')); ?></li>
                <?php endforeach; ?>
            </ol>

            <h2>🤖 AI News</h2>
            <ol>
                <?php foreach ($categoryAI as $item): ?>
                    <li>
                        <a href="<?php echo esc_url($item['url'] ?? '#'); ?>" target="_blank" rel="noopener">
                            <?php echo esc_html(mb_strimwidth($item['title'],0,140,'...')); ?>
                        </a>
                        <small style="display: block; color: #666; margin-top: 4px;">
                            <?php echo esc_html($item['source_name'] ?? 'VentureBeat'); ?> • 
                            <?php echo esc_html(nc_time_ago(strtotime($item['published_date'] ?? time()))); ?>
                        </small>
                    </li>
                <?php endforeach; ?>
            </ol>

            <h2>📈 Economy News</h2>
            <ol>
                <?php foreach ($categoryEconomy as $item): ?>
                    <li>
                        <a href="<?php echo esc_url($item['url'] ?? '#'); ?>" target="_blank" rel="noopener">
                            <?php echo esc_html(mb_strimwidth($item['title'],0,140,'...')); ?>
                        </a>
                        <small style="display: block; color: #666; margin-top: 4px;">
                            <?php echo esc_html($item['source_name'] ?? 'Bloomberg'); ?> • 
                            <?php echo esc_html(nc_time_ago(strtotime($item['published_date'] ?? time()))); ?>
                        </small>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
        <?php
    }

    private static function get_stats() {
        $files = [
            'Reddit 토픽' => 'reddittopic.json',
            'Reddit 뉴스' => 'redditnews.json',
            'Google 뉴스' => 'googlenews.json',
            'Australia 뉴스' => 'googlenews_au.json',
            'AI 뉴스' => 'category_ai.json',
            'Economy 뉴스' => 'category_economy.json'
        ];
        $stats = [];
        foreach ($files as $title => $f) {
            $list = nc_load_json($f);
            $path = DATA_DIR . '/' . $f;
            $stats[] = [
                'title' => $title,
                'count' => is_array($list)? count($list):0,
                'updated' => file_exists($path)? date('H:i', filemtime($path)) : '없음'
            ];
        }
        return $stats;
    }

    private static function get_previews() {
        $previews = [];
        $rt = nc_load_json('reddittopic.json');
        if (!empty($rt)) {
            $item = $rt[0];
            $previews[] = [
                'source' => 'Reddit',
                'title'  => mb_strimwidth($item['title'],0,50,'...'),
                'time'   => nc_time_ago($item['created_utc'] ?? time()),
            ];
        }
        $rn = nc_load_json('redditnews.json');
        if (!empty($rn)) {
            $item = $rn[0];
            $previews[] = [
                'source'=>'Reddit 뉴스',
                'title'=> mb_strimwidth($item['title'],0,50,'...'),
                'time'=> nc_time_ago($item['created_utc'] ?? time()),
            ];
        }
        $gn = nc_load_json('googlenews.json');
        if (!empty($gn)) {
            $item = $gn[0];
            $previews[] = [
                'source'=>'Google News',
                'title'=> mb_strimwidth($item['title'],0,50,'...'),
                'time'=> nc_time_ago(strtotime($item['published_date'] ?? time())),
            ];
        }
        $gna = nc_load_json('googlenews_au.json');
        if (!empty($gna)) {
            $item = $gna[0];
            $previews[] = [
                'source'=>'AU News',
                'title'=> mb_strimwidth($item['title'],0,50,'...'),
                'time'=> nc_time_ago(strtotime($item['published_date'] ?? time())),
            ];
        }
        return $previews;
    }
}