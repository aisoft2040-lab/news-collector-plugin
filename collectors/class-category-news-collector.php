<?php
if (!defined('ABSPATH')) exit;

class NC_Category_News_Collector {
    
    public function collect_ai_news($limit = 50) {
        $url = 'https://venturebeat.com/category/ai/feed';
        
        $response = wp_remote_get($url, [
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (NewsCollector/1.0)',
            ],
            'timeout'     => 30,
            'redirection' => 5,
        ]);
        
        if (is_wp_error($response)) {
            throw new Exception('VentureBeat AI 요청 실패: ' . $response->get_error_message());
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($code < 200 || $code >= 300) {
            throw new Exception("VentureBeat AI 수집 실패: HTTP $code");
        }
        
        $xml = @simplexml_load_string($body);
        if ($xml === false) {
            throw new Exception('VentureBeat AI XML 파싱 실패');
        }
        
        $formatted = [];
        $items = $xml->channel->item ?? [];
        $count = 0;
        
        foreach ($items as $item) {
            if ($count >= $limit) break;
            
            $title = (string) $item->title;
            $description = (string) $item->description;
            $cleanDescription = strip_tags($description);
            
            // VentureBeat RSS에서 이미지 추출 (SBS와 동일한 로직)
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
                'source'         => 'venturebeat',
                'source_name'    => 'VentureBeat AI',
                'category'       => 'ai',
                'published_date' => date('Y-m-d H:i:s', strtotime((string) $item->pubDate)),
                'image_url'      => $image_url,
                'thumbnail_url'  => $thumbnail_url,
                'has_image'      => !empty($image_url),
                'author'         => (string)$item->children('http://purl.org/dc/elements/1.1/')->creator ?? '',
            ];
            
            $count++;
        }
        
        // 카테고리별 파일로 저장
        nc_save_json('category_ai.json', $formatted);
        return $formatted;
    }
    
    public function collect_economy_news($limit = 50) {
        $url = 'https://finance.yahoo.com/news/rssindex';
        
        $response = wp_remote_get($url, [
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (NewsCollector/1.0)',
            ],
            'timeout'     => 30,
            'redirection' => 5,
        ]);
        
        if (is_wp_error($response)) {
            throw new Exception('Yahoo Finance 요청 실패: ' . $response->get_error_message());
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($code < 200 || $code >= 300) {
            throw new Exception("Yahoo Finance 수집 실패: HTTP $code");
        }
        
        $xml = @simplexml_load_string($body);
        if ($xml === false) {
            throw new Exception('Yahoo Finance XML 파싱 실패');
        }
        
        $formatted = [];
        $items = $xml->channel->item ?? [];
        $count = 0;
        
        foreach ($items as $item) {
            if ($count >= $limit) break;
            
            $title = (string) $item->title;
            $description = (string) $item->description;
            $cleanDescription = strip_tags($description);
            
            // Yahoo Finance RSS에서 이미지 추출
            $image_url = '';
            $thumbnail_url = '';
            
            // Method 1: Yahoo RSS media namespace 직접 접근
            // Yahoo uses: <media:content url="..." />
            $namespaces = $item->getNamespaces(true);
            
            // Try Yahoo's media namespace
            if (isset($namespaces['media'])) {
                $media = $item->children($namespaces['media']);
                
                // Get media:content attributes
                if (isset($media->content)) {
                    $attrs = $media->content->attributes();
                    if (isset($attrs['url'])) {
                        $image_url = (string)$attrs['url'];
                    }
                }
                
                // Get media:thumbnail attributes
                if (isset($media->thumbnail)) {
                    $attrs = $media->thumbnail->attributes();
                    if (isset($attrs['url'])) {
                        $thumbnail_url = (string)$attrs['url'];
                    }
                }
            }
            
            // Method 2: enclosure 태그에서 이미지 찾기 (fallback)
            if (empty($image_url) && isset($item->enclosure)) {
                $enclosure = $item->enclosure;
                $type = (string)$enclosure['type'];
                if (strpos($type, 'image/') === 0) {
                    $image_url = (string)$enclosure['url'];
                }
            }
            
            // Method 3: description에서 img 태그 파싱 (최종 fallback)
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
                'source'         => 'yahoo_finance',
                'source_name'    => 'Yahoo Finance',
                'category'       => 'economy',
                'published_date' => date('Y-m-d H:i:s', strtotime((string) $item->pubDate)),
                'image_url'      => $image_url,
                'thumbnail_url'  => $thumbnail_url,
                'has_image'      => !empty($image_url),
                'author'         => (string)$item->children('http://purl.org/dc/elements/1.1/')->creator ?? '',
            ];
            
            $count++;
        }
        
        // 카테고리별 파일로 저장
        nc_save_json('category_economy.json', $formatted);
        return $formatted;
    }
    
    public function get_available_categories() {
        return [
            'ai' => [
                'name' => 'AI & Machine Learning',
                'description' => 'Latest AI news and developments',
                'sources' => ['venturebeat']
            ],
            'economy' => [
                'name' => 'Economy & Markets',
                'description' => 'Yahoo Finance market news and analysis',
                'sources' => ['yahoo_finance']
            ]
        ];
    }
}