<?php
if (!defined('ABSPATH')) exit;

class NC_Google_News_Collector {

    public function fetchHotNews($limit = 20) {
        $rssUrl = "https://www.sbs.com.au/news/topic/world/feed";
        $items = $this->fetchAndParse($rssUrl, $limit, 'world');
        nc_save_json('googlenews.json', $items);
        return $items;
    }

    public function fetchHotNewsByCountry($countryCode = 'au', $limit = 20, $language = 'en') {
        $rssUrl = "https://www.sbs.com.au/news/topic/australia/feed";
        $items = $this->fetchAndParse($rssUrl, $limit, 'australia');
        $filename = 'googlenews_' . strtolower($countryCode) . '.json';
        nc_save_json($filename, $items);
        return $items;
    }

    private function fetchAndParse($rssUrl, $limit, $source_type = 'world') {
        $args = [
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (NewsCollector/1.0)',
            ],
            'timeout'     => 30,
            'redirection' => 5,
        ];

        $response = wp_remote_get($rssUrl, $args);

        if (is_wp_error($response)) {
            throw new Exception('SBS News 요청 실패: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code < 200 || $code >= 300) {
            throw new Exception("SBS News 수집 실패: HTTP $code");
        }

        $xml = @simplexml_load_string($body);
        if ($xml === false) {
            throw new Exception('SBS News XML 파싱 실패');
        }

        $formatted = [];
        $items = $xml->channel->item ?? [];
        $count = 0;

        foreach ($items as $item) {
            if ($count >= $limit) break;

            $title = (string) $item->title;
            $description = (string) $item->description;
            $cleanDescription = strip_tags($description);
            
            // SBS RSS에서 이미지 추출
            $image_url = '';
            $thumbnail_url = '';
            
            // Method 1: enclosure 태그에서 이미지 찾기
            if (isset($item->enclosure)) {
                $enclosure = $item->enclosure;
                $type = (string)$enclosure['type'];
                if (strpos($type, 'image/') === 0) {
                    $image_url = (string)$enclosure['url'];
                }
            }
            
            // Method 2: media namespace 확인
            $namespaces = $item->getNamespaces(true);
            if (isset($namespaces['media'])) {
                $media = $item->children($namespaces['media']);
                if (isset($media->content)) {
                    $media_url = (string)$media->content['url'];
                    $media_type = (string)$media->content['type'];
                    if (strpos($media_type, 'image/') === 0) {
                        $image_url = $media_url;
                    }
                }
                if (isset($media->thumbnail)) {
                    $thumbnail_url = (string)$media->thumbnail['url'];
                }
            }
            
            // Method 3: description에서 img 태그 파싱
            if (empty($image_url)) {
                preg_match('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $description, $matches);
                if (!empty($matches[1])) {
                    $image_url = $matches[1];
                }
            }
            
            // 썸네일이 없으면 메인 이미지 사용
            if (empty($thumbnail_url) && !empty($image_url)) {
                $thumbnail_url = $image_url;
            }

            $formatted[] = [
                'rank'           => $count + 1,
                'title'          => $title,
                'description'    => $cleanDescription,
                'url'            => (string) $item->link,
                'source'         => 'SBS News',
                'source_type'    => $source_type,
                'published_date' => date('Y-m-d H:i:s', strtotime((string) $item->pubDate)),
                'image_url'      => $image_url,
                'thumbnail_url'  => $thumbnail_url,
                'has_image'      => !empty($image_url),
            ];

            $count++;
        }

        return $formatted;
    }
}