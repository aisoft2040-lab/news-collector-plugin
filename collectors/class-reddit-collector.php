<?php
if (!defined('ABSPATH')) exit;

class NC_Reddit_Collector {
    private $accessToken;

    private function getCredentials() {
        return [
            'client_id'  => get_option('nc_reddit_client_id', ''),
            'client_secret' => get_option('nc_reddit_client_secret', ''),
            'username'   => get_option('nc_reddit_username', ''),
            'password'   => get_option('nc_reddit_password', ''),
            'user_agent' => get_option('nc_reddit_user_agent', 'NewsCollector/1.0'),
        ];
    }

    public function authenticate() {
        $c = $this->getCredentials();
        if (empty($c['client_id']) || empty($c['client_secret']) || empty($c['username']) || empty($c['password'])) {
            throw new Exception('Reddit 자격정보 누락');
        }

        $args = [
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode($c['client_id'] . ':' . $c['client_secret']),
                'User-Agent'    => $c['user_agent'],
            ],
            'body' => [
                'grant_type' => 'password',
                'username'   => $c['username'],
                'password'   => $c['password'],
            ],
            'timeout'     => 10,
            'redirection' => 5,
        ];

        $response = wp_remote_post('https://www.reddit.com/api/v1/access_token', $args);

        if (is_wp_error($response)) {
            throw new Exception('Reddit 인증 실패: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code === 200) {
            $data = json_decode($body, true);
            $this->accessToken = $data['access_token'] ?? null;
            if (!$this->accessToken) {
                throw new Exception('Reddit 인증 실패: access_token 누락');
            }
            return true;
        }

        throw new Exception("Reddit 인증 실패: HTTP $code");
    }

    public function fetchHotTopics($limit = 20) {
        if (!$this->authenticate()) {
            throw new Exception('Reddit 인증 실패');
        }
        $c = $this->getCredentials();
        $url = "https://oauth.reddit.com/r/all/hot?limit=" . intval($limit);

        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
                'User-Agent'    => $c['user_agent'],
            ],
            'timeout'     => 15,
            'redirection' => 5,
        ];

        $response = wp_remote_get($url, $args);

        if (is_wp_error($response)) {
            throw new Exception('Reddit API 요청 실패: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code === 200) {
            $data  = json_decode($body, true);
            $posts = $data['data']['children'] ?? [];
            $formatted = [];

            foreach ($posts as $index => $post) {
                $p = $post['data'] ?? [];
                if (!$p) continue;
                
                // 이미지 처리
                $image_data = $this->processPostImages($p, 'reddit_topic_' . ($index + 1));
                
                $formatted[] = [
                    'rank'        => $index + 1,
                    'title'       => $p['title'] ?? '',
                    'subreddit'   => $p['subreddit'] ?? '',
                    'score'       => $p['score'] ?? 0,
                    'comments'    => $p['num_comments'] ?? 0,
                    'url'         => isset($p['permalink']) ? ('https://reddit.com' . $p['permalink']) : '',
                    'author'      => $p['author'] ?? '',
                    'created_utc' => $p['created_utc'] ?? time(),
                    'thumbnail'   => $image_data['thumbnail'] ?? '',
                    'image'       => $image_data['image'] ?? '',
                    'has_image'   => !empty($image_data['image']) || !empty($image_data['thumbnail']),
                ];
            }

            nc_save_json('reddittopic.json', $formatted);
            return $formatted;
        }

        throw new Exception("Reddit API 요청 실패: HTTP $code");
    }

    public function fetchHotNews($limit = 20) {
        if (!$this->authenticate()) {
            throw new Exception('Reddit 인증 실패');
        }
        $c = $this->getCredentials();
        $url = "https://oauth.reddit.com/r/news/hot?limit=" . intval($limit);

        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
                'User-Agent'    => $c['user_agent'],
            ],
            'timeout'     => 15,
            'redirection' => 5,
        ];

        $response = wp_remote_get($url, $args);

        if (is_wp_error($response)) {
            throw new Exception('Reddit API 요청 실패: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code === 200) {
            $data  = json_decode($body, true);
            $posts = $data['data']['children'] ?? [];
            $formatted = [];

            foreach ($posts as $index => $post) {
                $p = $post['data'] ?? [];
                if (!$p) continue;
                
                // 이미지 처리 - 뉴스에서는 비활성화
                // $image_data = $this->processPostImages($p, 'reddit_news_' . ($index + 1));
                
                $formatted[] = [
                    'rank'        => $index + 1,
                    'title'       => $p['title'] ?? '',
                    'url'         => $p['url'] ?? '',
                    'author'      => $p['author'] ?? '',
                    'score'       => $p['score'] ?? 0,
                    'num_comments'=> $p['num_comments'] ?? 0,
                    'created_utc' => $p['created_utc'] ?? time(),
                    'domain'      => $p['domain'] ?? '',
                    'subreddit'   => $p['subreddit'] ?? 'news',
                    // 'thumbnail'   => $image_data['thumbnail'] ?? '',
                    // 'image'       => $image_data['image'] ?? '',
                    // 'has_image'   => !empty($image_data['image']) || !empty($image_data['thumbnail']),
                    'selftext'    => $p['selftext'] ?? '',
                ];
            }

            nc_save_json('redditnews.json', $formatted);
            return $formatted;
        }

        throw new Exception("Reddit API 요청 실패: HTTP $code");
    }
    
    /**
     * Reddit 포스트 이미지 처리 (개선된 버전)
     */
    private function processPostImages($post_data, $post_id) {
        $image_data = [
            'thumbnail' => '',
            'image' => ''
        ];
        
        try {
            // 썸네일 처리
            if (!empty($post_data['thumbnail'])) {
                $thumbnail_url = nc_clean_image_url($post_data['thumbnail']);
                if ($thumbnail_url) {
                    // 로컬 다운로드 시도, 실패 시 원본 URL 유지
                    $downloaded = nc_download_image($thumbnail_url, $post_id . '_thumb', 'reddit');
                    $image_data['thumbnail'] = $downloaded ? $downloaded['local_url'] : $thumbnail_url;
                }
            }
            
            // 대표 이미지 처리 (preview 또는 url_overridden_by_dest)
            $main_image_url = '';
            
            // Reddit preview 이미지 확인 (가장 높은 품질)
            if (!empty($post_data['preview']['images'][0]['source']['url'])) {
                $main_image_url = html_entity_decode($post_data['preview']['images'][0]['source']['url']);
            }
            // url_overridden_by_dest 확인 (이미지 직링크)
            elseif (!empty($post_data['url_overridden_by_dest'])) {
                $main_image_url = $post_data['url_overridden_by_dest'];
            }
            // 일반 URL이 이미지인지 확인
            elseif (!empty($post_data['url']) && $this->isImageUrl($post_data['url'])) {
                $main_image_url = $post_data['url'];
            }
            
            if ($main_image_url) {
                $clean_url = nc_clean_image_url($main_image_url);
                if ($clean_url) {
                    // 로컬 다운로드 시도, 실패 시 원본 URL 유지
                    $downloaded = nc_download_image($clean_url, $post_id . '_main', 'reddit');
                    $image_data['image'] = $downloaded ? $downloaded['local_url'] : $clean_url;
                }
            }
        } catch (Exception $e) {
            nc_log("이미지 처리 중 오류 발생: {$post_id} - " . $e->getMessage());
        }
        
        return $image_data;
    }
    
    /**
     * URL이 이미지인지 확인
     */
    private function isImageUrl($url) {
        $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $parsed = parse_url($url);
        $path = $parsed['path'] ?? '';
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        
        return in_array($extension, $image_extensions) || 
               str_contains($url, 'i.redd.it') || 
               str_contains($url, 'i.imgur.com');
    }
}