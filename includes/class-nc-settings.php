<?php
if (!defined('ABSPATH')) exit;

class NC_Settings {
    public static $option_keys = [
        'nc_reddit_client_id',
        'nc_reddit_client_secret',
        'nc_reddit_username',
        'nc_reddit_password',
        'nc_reddit_user_agent',
        'nc_google_news_country',
        'nc_google_news_language',
        'nc_max_items',
        'nc_download_images',
        'nc_image_download_timeout',
    ];

    public static function render_page() {
        if (isset($_POST['nc_settings_nonce']) &&
            wp_verify_nonce($_POST['nc_settings_nonce'], 'nc_save_settings') &&
            current_user_can('manage_options')) {

            foreach (self::$option_keys as $key) {
                $val = isset($_POST[$key]) ? sanitize_text_field($_POST[$key]) : '';
                update_option($key, $val);
            }
            echo '<div class="updated"><p>저장되었습니다.</p></div>';
        }

        ?>
        <div class="wrap">
            <h1>News Collector 설정</h1>
            <form method="post">
                <?php wp_nonce_field('nc_save_settings', 'nc_settings_nonce'); ?>
                <table class="form-table">
                    <tr><th>Reddit Client ID</th>
                        <td><input type="text" name="nc_reddit_client_id" value="<?php echo esc_attr(get_option('nc_reddit_client_id')); ?>" class="regular-text"></td></tr>
                    <tr><th>Reddit Client Secret</th>
                        <td><input type="text" name="nc_reddit_client_secret" value="<?php echo esc_attr(get_option('nc_reddit_client_secret')); ?>" class="regular-text"></td></tr>
                    <tr><th>Reddit Username</th>
                        <td><input type="text" name="nc_reddit_username" value="<?php echo esc_attr(get_option('nc_reddit_username')); ?>" class="regular-text"></td></tr>
                    <tr><th>Reddit Password</th>
                        <td><input type="password" name="nc_reddit_password" value="<?php echo esc_attr(get_option('nc_reddit_password')); ?>" class="regular-text"></td></tr>
                    <tr><th>Reddit User Agent</th>
                        <td><input type="text" name="nc_reddit_user_agent" value="<?php echo esc_attr(get_option('nc_reddit_user_agent','NewsCollector/1.0')); ?>" class="regular-text"></td></tr>
                    <tr><th>Google News Country</th>
                        <td><input type="text" name="nc_google_news_country" value="<?php echo esc_attr(get_option('nc_google_news_country','US')); ?>" class="small-text"> (예: US, KR, AU)</td></tr>
                    <tr><th>Google News Language</th>
                        <td><input type="text" name="nc_google_news_language" value="<?php echo esc_attr(get_option('nc_google_news_language','en')); ?>" class="small-text"> (예: en, ko)</td></tr>
                    <tr><th>Max Items</th>
                        <td><input type="number" name="nc_max_items" value="<?php echo esc_attr(get_option('nc_max_items',20)); ?>" class="small-text" min="1" max="50"></td></tr>
                    <tr><th>이미지 다운로드</th>
                        <td>
                            <label>
                                <input type="checkbox" name="nc_download_images" value="1" <?php checked(get_option('nc_download_images', 1)); ?>>
                                이미지를 로컬에 다운로드 (체크 해제 시 원본 URL만 사용)
                            </label>
                        </td>
                    </tr>
                    <tr><th>이미지 다운로드 타임아웃</th>
                        <td><input type="number" name="nc_image_download_timeout" value="<?php echo esc_attr(get_option('nc_image_download_timeout',30)); ?>" class="small-text" min="10" max="120"> 초</td></tr>
                </table>
                <p><button class="button button-primary">저장</button></p>
            </form>
        </div>
        <?php
    }
}