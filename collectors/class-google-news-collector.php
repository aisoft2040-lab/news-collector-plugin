<?php
if (!defined('ABSPATH')) exit;

class NC_Google_News_Collector {

    public function fetchHotNews($limit = 20) {
        $lang    = get_option('nc_google_news_language', 'en');
        $country = strtoupper(get_option('nc_google_news_country', 'US'));
        $rssUrl  = "https://news.google.com/rss?hl={$lang}&gl={$country}";

        $items = $this->fetchAndParse($rssUrl, $limit);
        nc_save_json('googlenews.json', $items);
        return $items;
    }

    public function fetchHotNewsByCountry($countryCode = 'au', $limit = 20, $language = 'en') {
        $rssUrl = "https://news.google.com/rss?hl={$language}&gl=" . strtoupper($countryCode);
        $items = $this->fetchAndParse($rssUrl, $limit);
        $filename = 'googlenews_' . strtolower($countryCode) . '.json';
        nc_save_json($filename, $items);
        return $items;
    }

    private function fetchAndParse($rssUrl, $limit) {
        $args = [
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (NewsCollector)',
            ],
            'timeout'     => 30,
            'redirection' => 5,
        ];

        $response = wp_remote_get($rssUrl, $args);

        if (is_wp_error($response)) {
            throw new Exception('Google News 요청 실패: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code < 200 || $code >= 300) {
            throw new Exception("Google News 수집 실패: HTTP $code");
        }

        $xml = @simplexml_load_string($body);
        if ($xml === false) {
            throw new Exception('Google News XML 파싱 실패');
        }

        $formatted = [];
        $items = $xml->channel->item ?? [];
        $count = 0;

        foreach ($items as $item) {
            if ($count >= $limit) break;

            $title = (string) $item->title;
            $description = (string) $item->description;

            $source = 'Unknown';
            if (preg_match('/<font color="#6f6f6f">(.*?)<\/font>/', $description, $matches)) {
                $source = $matches[1];
            }

            $cleanDescription = strip_tags($description);

            $formatted[] = [
                'rank'           => $count + 1,
                'title'          => $title,
                'description'    => $cleanDescription,
                'url'            => (string) $item->link,
                'source'         => $source,
                'published_date' => date('Y-m-d H:i:s', strtotime((string) $item->pubDate)),
            ];

            $count++;
        }

        return $formatted;
    }
}