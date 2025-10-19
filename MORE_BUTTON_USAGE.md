# More Button 사용 가이드

## 개요
모든 뉴스 섹션 헤더에 "more" 버튼이 추가되었습니다. 이 버튼을 클릭하면 원하는 페이지로 이동할 수 있습니다.

## 기본 설정된 URL

각 shortcode에는 기본 URL이 설정되어 있습니다:

### Reddit Topics
- **기본 URL**: `https://www.reddit.com/r/all/hot/`
- **Shortcode**: `[reddit_topics]`

### Reddit News
- **기본 URL**: `https://www.reddit.com/r/news/`
- **Shortcode**: `[reddit_news]`

### Google News (World)
- **기본 URL**: `https://www.sbs.com.au/news/topic/world`
- **Shortcode**: `[google_news]`

### Google News (Australia)
- **기본 URL**: `https://www.sbs.com.au/news/topic/australia`
- **Shortcode**: `[google_news_au]`

### Category News (AI)
- **기본 URL**: `https://venturebeat.com/category/ai/`
- **Shortcode**: `[category_news category="ai"]`

## 커스텀 URL 설정 방법

### 1. Reddit Topics
```php
[reddit_topics more_url="https://www.reddit.com/r/technology/"]
```

### 2. Reddit News
```php
[reddit_news more_url="https://www.reddit.com/r/worldnews/"]
```

### 3. Google News
```php
[google_news more_url="https://news.google.com"]
```

### 4. Google News AU
```php
[google_news_au more_url="https://www.abc.net.au/news"]
```

### 5. Category News
```php
[category_news category="ai" more_url="https://techcrunch.com/category/artificial-intelligence/"]
```

## 완전한 예제

### Reddit Topics - 특정 서브레딧으로 연결
```php
[reddit_topics 
    limit="20" 
    layout="grid" 
    theme="dark" 
    subreddit="technology"
    more_url="https://www.reddit.com/r/technology/hot/"]
```

### AI News - 커스텀 URL
```php
[category_news 
    category="ai" 
    limit="30" 
    layout="list" 
    theme="light"
    more_url="https://www.theverge.com/ai-artificial-intelligence"]
```

### Google News - 한국 뉴스로 변경
```php
[google_news 
    limit="15" 
    layout="grid"
    more_url="https://news.google.com/topstories?hl=ko&gl=KR&ceid=KR:ko"]
```

## "More" 버튼 숨기기

URL을 빈 문자열로 설정하면 버튼이 표시되지 않습니다:

```php
[reddit_topics more_url=""]
```

## 새로운 카테고리 추가 시 기본 URL 설정

`includes/class-nc-shortcodes.php` 파일에서 `nc_render_category_news()` 함수의 `$default_urls` 배열에 추가:

```php
$default_urls = [
    'ai' => 'https://venturebeat.com/category/ai/',
    'economy' => 'https://venturebeat.com/category/economy/',
    'security' => 'https://venturebeat.com/category/security/',
    'crypto' => 'https://cointelegraph.com/', // 새로운 카테고리 추가
];
```

## CSS 커스터마이징

버튼 스타일을 변경하려면 `assets/css/shortcode.css`의 `.nc-more-button` 클래스를 수정:

```css
.nc-more-button {
    padding: 8px 20px;
    background: rgba(255, 255, 255, 0.2);
    color: white;
    border-radius: 6px;
    font-weight: 600;
    /* 여기에 추가 스타일 */
}

.nc-more-button:hover {
    background: rgba(255, 255, 255, 0.35);
    transform: translateX(3px);
    /* 호버 효과 커스터마이징 */
}
```

## 모바일 반응형

모바일 화면에서는 버튼이 자동으로 작아집니다:
- 패딩: `6px 14px`
- 폰트 크기: `13px`
- `white-space: nowrap`로 텍스트 줄바꿈 방지

## 브라우저 호환성

- ✅ Chrome, Edge, Safari, Firefox 최신 버전
- ✅ 모바일 브라우저 (iOS Safari, Chrome Mobile)
- ✅ `target="_blank"`로 새 탭에서 열림
- ✅ `rel="noopener noreferrer"`로 보안 강화

## 트러블슈팅

### 버튼이 보이지 않을 때
1. `more_url` 속성이 빈 문자열이 아닌지 확인
2. CSS 캐시 삭제 (Ctrl+F5)
3. WordPress 캐시 플러그인 비활성화 후 테스트

### 버튼이 깨져 보일 때
1. 브라우저 개발자 도구(F12)에서 `.nc-more-button` 클래스 확인
2. 테마 CSS와 충돌 여부 확인
3. `!important` 사용 가능: `background: white !important;`

### 링크가 작동하지 않을 때
1. URL이 올바른 형식인지 확인 (`https://`로 시작)
2. `esc_url()` 함수가 URL을 제대로 처리하는지 확인
3. 브라우저 콘솔에서 JavaScript 오류 확인

## 추가 개선 아이디어

1. **아이콘 추가**
   ```php
   <a href="..." class="nc-more-button">
       more <span style="font-size: 16px;">→</span>
   </a>
   ```

2. **다국어 지원**
   ```php
   __('more', 'news-collector') . ' →'
   ```

3. **애니메이션 강화**
   ```css
   .nc-more-button {
       transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
   }
   ```

---

**작성일**: 2025년 10월 19일  
**버전**: 1.1.0  
**관련 파일**:
- `includes/class-nc-shortcodes.php`
- `assets/css/shortcode.css`
