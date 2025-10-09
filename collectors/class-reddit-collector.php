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
                $formatted[] = [
                    'rank'        => $index + 1,
                    'title'       => $p['title'] ?? '',
                    'subreddit'   => $p['subreddit'] ?? '',
                    'score'       => $p['score'] ?? 0,
                    'comments'    => $p['num_comments'] ?? 0,
                    'url'         => isset($p['permalink']) ? ('https://reddit.com' . $p['permalink']) : '',
                    'author'      => $p['author'] ?? '',
                    'created_utc' => $p['created_utc'] ?? time(),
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
                $formatted[] = [
                    'rank'        => $index + 1,
                    'title'       => $p['title'] ?? '',
                    'url'         => $p['url'] ?? '',
                    'author'      => $p['author'] ?? '',
                    'score'       => $p['score'] ?? 0,
                    'comments'    => $p['num_comments'] ?? 0,
                    'created_utc' => $p['created_utc'] ?? time(),
                    'domain'      => $p['domain'] ?? '',
                ];
            }

            nc_save_json('redditnews.json', $formatted);
            return $formatted;
        }

        throw new Exception("Reddit API 요청 실패: HTTP $code");
    }
}