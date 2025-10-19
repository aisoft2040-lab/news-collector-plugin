# Economy 카테고리 추가 완료! 📈

## 추가된 기능

### 1. 데이터 소스
- **RSS Feed**: CNBC Markets (`https://www.cnbc.com/id/10001147/device/rss/rss.html`)
- **파일명**: `category_economy.json`
- **아이콘**: 📈

### 2. 사용 가능한 곳

#### WordPress Admin 대시보드
```
News Collector → Dashboard → "📈 Economy 뉴스" 버튼 클릭
```

#### Shortcode (프론트엔드)
```php
// 기본 사용
[category_news category="economy"]

// 그리드 레이아웃 (이미지 중심)
[category_news category="economy" limit="10" layout="grid"]

// 리스트 레이아웃 (설명 포함)
[category_news category="economy" limit="20" layout="list"]

// 라이트 테마
[category_news category="economy" theme="light"]

// 커스텀 more URL
[category_news category="economy" more_url="https://finance.yahoo.com/"]
```

### 3. 자동 기능

✅ **More 버튼 자동 생성**
- 기본 URL: `https://finance.yahoo.com/news/`
- 헤더 오른쪽에 자동으로 "more →" 버튼 표시

✅ **4시간마다 자동 수집** (WP-Cron)
- 전체 수집 시 Economy도 포함됨

✅ **통계 자동 표시**
- Admin 대시보드에 수집 개수 및 업데이트 시간 표시

## 테스트 방법

### 1. 수동 수집
1. WordPress Admin → News Collector
2. "📈 Economy 뉴스" 버튼 클릭
3. 성공 메시지 확인

### 2. JSON 파일 확인
```
wp-content/uploads/news-collector/data/category_economy.json
```

### 3. Shortcode 테스트
WordPress 페이지/포스트에 추가:
```
[category_news category="economy" limit="5"]
```

### 4. 로그 확인
```
wp-content/uploads/news-collector/logs/application.log
```

## 데이터 구조

```json
[
  {
    "rank": 1,
    "title": "S&P 500 Hits Record High...",
    "description": "Stock market analysis...",
    "url": "https://finance.yahoo.com/news/...",
    "source": "yahoo_finance",
    "source_name": "Yahoo Finance",
    "category": "economy",
    "published_date": "2025-10-19 14:30:00",
    "image_url": "https://...",
    "thumbnail_url": "https://...",
    "has_image": true,
    "author": "John Doe"
  }
]
```

## 추가된 파일

### 1. Collector 메서드
`collectors/class-category-news-collector.php`
```php
public function collect_economy_news($limit = 50) {
    // Yahoo Finance RSS 파싱 로직
    // media:content 네임스페이스 우선 사용
}
```

### 2. Manager 라우팅
`includes/class-nc-collector-manager.php`
```php
case 'category_economy':
    $c = new NC_Category_News_Collector();
    $results['category_economy'] = $c->collect_economy_news();
    break;
```

### 3. Admin UI
`includes/class-nc-admin.php`
- 📈 Economy 뉴스 버튼 추가
- 통계 섹션에 Economy 추가
- All News 페이지에 Economy 섹션 추가

### 4. Shortcode 기본 URL
`includes/class-nc-shortcodes.php`
```php
$default_urls = [
    'ai' => 'https://venturebeat.com/category/ai/',
    'economy' => 'https://finance.yahoo.com/news/',
    'security' => 'https://venturebeat.com/category/security/'
];
```

## 다음 카테고리 추가 시

동일한 패턴으로 쉽게 추가 가능:

### 예: Security 카테고리 추가

1. **Collector 메서드 추가**
```php
public function collect_security_news($limit = 50) {
    $url = 'https://example.com/security/feed';
    // ...동일한 로직
    nc_save_json('category_security.json', $formatted);
}
```

2. **Manager에 케이스 추가**
```php
case 'category_security':
    $c = new NC_Category_News_Collector();
    $results['category_security'] = $c->collect_security_news();
    break;
```

3. **Admin 버튼 추가**
```php
<button onclick="NC_collect(['category_security'])" style="background-color: #e74c3c;">
    🔒 Security 뉴스
</button>
```

4. **통계에 추가**
```php
'Security 뉴스' => 'category_security.json'
```

5. **Shortcode는 그대로 사용!**
```
[category_news category="security"]
```

## 추천 RSS 소스

### Economy 관련
- **Yahoo Finance**: `https://finance.yahoo.com/news/rssindex` ✅ (현재 사용 중 - 이미지 최고)
- CNBC: `https://www.cnbc.com/id/10001147/device/rss/rss.html` (이미지 불안정)
- Bloomberg: `https://feeds.bloomberg.com/markets/news.rss` (이미지 없음)
- Reuters Business: `https://www.reutersagency.com/feed/?taxonomy=best-sectors&post_type=best`
- Financial Times: `https://www.ft.com/?format=rss`

### Tech 관련
- TechCrunch: `https://techcrunch.com/feed/`
- The Verge: `https://www.theverge.com/rss/index.xml`
- Ars Technica: `https://feeds.arstechnica.com/arstechnica/index`

### Security 관련
- Krebs on Security: `https://krebsonsecurity.com/feed/`
- The Hacker News: `https://feeds.feedburner.com/TheHackersNews`
- Dark Reading: `https://www.darkreading.com/rss.xml`

## 트러블슈팅

### RSS 피드가 수집되지 않을 때
1. RSS URL이 유효한지 확인
2. 타임아웃 시간 늘리기 (현재 30초)
3. User-Agent 변경
4. 로그 확인: `logs/application.log`

### 이미지가 표시되지 않을 때
1. RSS에 이미지 태그가 있는지 확인
2. 3가지 메서드 모두 시도됨 (enclosure, media, img)
3. `has_image` 필드 확인

### More 버튼이 안 보일 때
1. `more_url`이 설정되었는지 확인
2. CSS 캐시 삭제
3. 브라우저 콘솔에서 에러 확인

---

**작성일**: 2025년 10월 19일  
**버전**: 1.2.0  
**카테고리**: AI ✅, Economy ✅  
**다음**: Security, Tech 추가 예정
