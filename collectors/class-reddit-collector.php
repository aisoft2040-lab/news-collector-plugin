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
                
                // 이미지 처리 (실패해도 토픽은 계속 수집)
                $image_data = ['thumbnail' => '', 'image' => ''];
                try {
                    $image_data = $this->processPostImages($p, 'reddit_topic_' . ($index + 1));
                } catch (Exception $e) {
                    nc_log("Reddit Topic 이미지 처리 실패 (계속 진행): " . $e->getMessage());
                    // 이미지 없이 계속 진행
                }
                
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
                
                // 이미지 처리 (실패해도 뉴스는 계속 수집)
                $image_data = ['thumbnail' => '', 'image' => ''];
                try {
                    $image_data = $this->processPostImages($p, 'reddit_news_' . ($index + 1));
                } catch (Exception $e) {
                    nc_log("Reddit News 이미지 처리 실패 (계속 진행): " . $e->getMessage());
                    // 이미지 없이 계속 진행
                }
                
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
                    'thumbnail'   => $image_data['thumbnail'] ?? '',
                    'image'       => $image_data['image'] ?? '',
                    'has_image'   => !empty($image_data['image']) || !empty($image_data['thumbnail']),
                    'selftext'    => $p['selftext'] ?? '',
                ];
            }

            nc_save_json('redditnews.json', $formatted);
            return $formatted;
        }

        throw new Exception("Reddit API 요청 실패: HTTP $code");
    }
    
    /**
     * Reddit 포스트 이미지 처리 (강력한 추출 버전)
     */
    private function processPostImages($post_data, $post_id) {
        $image_data = [
            'thumbnail' => '',
            'image' => ''
        ];
        
        try {
            // 1. 메인 이미지 추출 (다양한 소스)
            $main_image_url = $this->extractBestImage($post_data);
            
            // 2. 썸네일 추출
            $thumbnail_url = $this->extractThumbnail($post_data);
            
            // 3. Open Graph 메타데이터 추출 시도 (외부 링크만)
            if (empty($main_image_url) && !empty($post_data['url']) && !$this->isRedditUrl($post_data['url'])) {
                $og_image = $this->extractOpenGraphImage($post_data['url']);
                if ($og_image) {
                    $main_image_url = $og_image;
                }
            }
            
            // 메인 이미지 설정
            if ($main_image_url) {
                $image_data['image'] = $main_image_url;
            }
            
            // 썸네일 설정
            if ($thumbnail_url) {
                $image_data['thumbnail'] = $thumbnail_url;
                // 메인 이미지가 없으면 썸네일을 메인으로도 사용
                if (empty($image_data['image'])) {
                    $image_data['image'] = $thumbnail_url;
                }
            }
            
        } catch (Exception $e) {
            nc_log("이미지 처리 중 오류 발생: {$post_id} - " . $e->getMessage());
        }
        
        return $image_data;
    }
    
    /**
     * 최고 품질 이미지 추출
     */
    private function extractBestImage($post_data) {
        try {
            // 1. Reddit preview (최고 품질)
            if (!empty($post_data['preview']['images'][0]['source']['url'])) {
                return html_entity_decode($post_data['preview']['images'][0]['source']['url']);
            }
            
            // 2. Reddit preview GIF variant
            if (!empty($post_data['preview']['images'][0]['variants']['gif']['source']['url'])) {
                return html_entity_decode($post_data['preview']['images'][0]['variants']['gif']['source']['url']);
            }
            
            // 3. Reddit gallery 첫 번째 이미지
            if (!empty($post_data['gallery_data']['items'][0]['media_id'])) {
                $media_id = $post_data['gallery_data']['items'][0]['media_id'];
                if (!empty($post_data['media_metadata'][$media_id]['s']['u'])) {
                    return html_entity_decode($post_data['media_metadata'][$media_id]['s']['u']);
                }
            }
            
            // 4. url_overridden_by_dest (이미지 직링크)
            if (!empty($post_data['url_overridden_by_dest']) && $this->isImageUrl($post_data['url_overridden_by_dest'])) {
                return $post_data['url_overridden_by_dest'];
            }
            
            // 5. 일반 URL이 이미지인 경우
            if (!empty($post_data['url']) && $this->isImageUrl($post_data['url'])) {
                return $post_data['url'];
            }
            
            // 6. Crosspost 원본 이미지
            if (!empty($post_data['crosspost_parent_list'][0])) {
                return $this->extractBestImage($post_data['crosspost_parent_list'][0]);
            }
        } catch (Exception $e) {
            nc_log("extractBestImage 실패: " . $e->getMessage());
        }
        
        return '';
    }
    
    /**
     * 썸네일 추출
     */
    private function extractThumbnail($post_data) {
        try {
            // 1. Reddit 썸네일 (유효한 URL만)
            if (!empty($post_data['thumbnail']) && 
                !in_array($post_data['thumbnail'], ['self', 'default', 'nsfw', 'spoiler', 'image', '']) &&
                filter_var($post_data['thumbnail'], FILTER_VALIDATE_URL)) {
                return $post_data['thumbnail'];
            }
            
            // 2. Preview 썸네일 (중간 크기)
            if (!empty($post_data['preview']['images'][0]['resolutions'][2]['url'])) {
                return html_entity_decode($post_data['preview']['images'][0]['resolutions'][2]['url']);
            }
            
            // 3. Preview 썸네일 (작은 크기)
            if (!empty($post_data['preview']['images'][0]['resolutions'][0]['url'])) {
                return html_entity_decode($post_data['preview']['images'][0]['resolutions'][0]['url']);
            }
        } catch (Exception $e) {
            nc_log("extractThumbnail 실패: " . $e->getMessage());
        }
        
        return '';
    }
    
    /**
     * Open Graph 메타데이터에서 이미지 추출
     */
    private function extractOpenGraphImage($url) {
        // 신뢰할 수 있는 뉴스 도메인만 처리
        $trusted_domains = [
            'bbc.com', 'cnn.com', 'nytimes.com', 'reuters.com', 
            'theguardian.com', 'washingtonpost.com', 'apnews.com',
            'bloomberg.com', 'cnbc.com', 'forbes.com', 'wsj.com',
            'techcrunch.com', 'theverge.com', 'arstechnica.com'
        ];
        
        $host = parse_url($url, PHP_URL_HOST);
        $is_trusted = false;
        
        foreach ($trusted_domains as $domain) {
            if (str_contains($host, $domain)) {
                $is_trusted = true;
                break;
            }
        }
        
        if (!$is_trusted) {
            return '';
        }
        
        try {
            $response = wp_remote_get($url, [
                'timeout' => 5,
                'redirection' => 2,
                'headers' => ['User-Agent' => 'Mozilla/5.0 (compatible; NewsCollector/1.0)']
            ]);
            
            if (is_wp_error($response)) {
                return '';
            }
            
            $html = wp_remote_retrieve_body($response);
            
            // Open Graph 이미지
            if (preg_match('/<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $matches)) {
                return $matches[1];
            }
            
            // Twitter 카드 이미지
            if (preg_match('/<meta\s+name=["\']twitter:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $matches)) {
                return $matches[1];
            }
            
        } catch (Exception $e) {
            nc_log("Open Graph 추출 실패: {$url}");
        }
        
        return '';
    }
    
    /**
     * Reddit URL인지 확인
     */
    private function isRedditUrl($url) {
        return str_contains($url, 'reddit.com') || str_contains($url, 'redd.it');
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