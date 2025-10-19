# News Collector Plugin - 기능 정의서

- 버전: 1.0.0
- 최종 업데이트: 2025-10-12
- 작성자: aisoft2040-lab
- 프로젝트: WordPress Plugin - News Collector

---

## 목차
1. 개요
2. 핵심 기능
3. Shortcode 사용법
4. 아키텍처 다이어그램 (Mermaid)
5. 데이터 구조 및 저장소
6. 자동 수집 스케줄(4시간)
7. REST/AJAX API 명세
8. 설정 옵션
9. 확장 가이드(카테고리 추가)
10. 문제 해결 FAQ
11. 보안 체크리스트
12. 성능 권장 설정
13. 변경 이력(Changelog)

---

## 1) 개요
- 목적: 다양한 소스(Reddit, SBS RSS, VentureBeat AI)에서 뉴스를 수집해 JSON으로 저장하고, WordPress에서 Shortcode로 표시
- 특징:
  - 다중 소스 수집, 이미지 자동 추출, 카테고리 확장 용이
  - 반응형 UI(그리드/리스트), 다크/라이트 테마
  - WP Cron 기반 자동 수집 (4시간마다)

요구사항
- WordPress 5.8+, PHP 7.4+, 디스크 100MB+

---

## 2) 핵심 기능
- Reddit 수집: r/all 핫 토픽(reddittopic.json), r/news 핫 뉴스(redditnews.json)
- Google News(SBS) 수집: 세계/호주(googlenews.json, googlenews_au.json)
- 카테고리 수집(예: AI): VentureBeat AI(category_ai.json)
- 이미지 추출: enclosure, media:content/thumbnail, description img 태그, Reddit preview 등
- 관리자 UI: 수집 버튼, 통계, 미리보기
- 자동 수집: 4시간 간격

---

## 3) Shortcode 사용법

### 3.1 Reddit Topics
- 기본: `[reddit_topics]`
- 옵션:
```
[reddit_topics limit="20" layout="grid" show_images="true" auto_refresh="false" subreddit="" min_score="0" theme="dark"]
```
- 예시:
```
[reddit_topics subreddit="technology" limit="10"]
[reddit_topics layout="list" theme="light"]
[reddit_topics min_score="1000" limit="15"]
```

### 3.2 Reddit News
- 기본: `[reddit_news]`
- 옵션/예시는 Topics와 동일 속성 지원

### 3.3 Google News (SBS World)
- 기본: `[google_news]`
- 옵션:
```
[google_news limit="20" layout="grid" show_images="true" auto_refresh="false" theme="dark"]
```

### 3.4 Google News AU (SBS Australia)
- 기본: `[google_news_au]`
- 옵션 구조 동일

### 3.5 Category News (AI)
- 기본: `[category_news category="ai"]`
- 옵션:
```
[category_news category="ai" limit="20" layout="grid" show_images="true" theme="dark"]
```
- 예시:
```
[category_news category="ai" limit="10"]
[category_news category="ai" layout="list"]
```

---

## 4) 아키텍처 다이어그램 (Mermaid)

### 4.1 클래스 다이어그램
```mermaid
classDiagram
    class NC_Loader {
        +init()
        +activate()
        +deactivate()
        +add_cron_intervals()
        +ajax_get_reddit_data()
        +ajax_get_reddit_news()
    }
    class NC_Collector_Manager {
        +collect(sources, limit)
        +ajax_collect()
        +run_default()
    }
    class NC_Reddit_Collector {
        +authenticate()
        +fetchHotTopics(limit)
        +fetchHotNews(limit)
    }
    class NC_Google_News_Collector {
        +fetchHotNews(limit)
        +fetchHotNewsByCountry(country, limit, lang)
    }
    class NC_Category_News_Collector {
        +collect_ai_news(limit)
    }
    class NC_Admin {
        +register_menu()
        +enqueue(hook)
        +render_dashboard()
        +render_all_news()
    }
    class NC_Shortcodes {
        +__construct()
        +render_reddit_topics(atts)
        +render_reddit_news(atts)
        +render_google_news(atts)
        +render_google_news_au(atts)
        +enqueue_frontend_assets()
    }
    class NC_Settings { +render_page() }
    class NC_REST { +register_routes() +collect(request) }

    NC_Loader --> NC_Collector_Manager
    NC_Loader --> NC_Admin
    NC_Loader --> NC_REST
    NC_Loader --> NC_Shortcodes
    NC_Collector_Manager --> NC_Reddit_Collector
    NC_Collector_Manager --> NC_Google_News_Collector
    NC_Collector_Manager --> NC_Category_News_Collector
```

### 4.2 컴포넌트 다이어그램
```mermaid
graph TB
    subgraph "WordPress Core"
        WP[WordPress]
        CRON[WP Cron]
        REST[REST API]
    end
    subgraph "Plugin Core"
        LOADER[NC_Loader]
        MANAGER[NC_Collector_Manager]
    end
    subgraph "Collectors"
        REDDIT[Reddit Collector]
        GOOGLE[Google News Collector]
        CATEGORY[Category News Collector]
    end
    subgraph "Frontend"
        SHORTCODE[Shortcodes]
        CSS[Frontend CSS]
        JS[Frontend JS]
    end
    subgraph "Backend"
        ADMIN[Admin Interface]
        SETTINGS[Settings]
    end
    subgraph "External Services"
        REDDIT_API[Reddit API]
        SBS_RSS[SBS RSS]
        VB_RSS[VentureBeat RSS]
    end
    subgraph "Storage"
        JSON[JSON Files]
        IMAGES[Image Files]
        LOGS[Log Files]
    end

    WP --> LOADER
    CRON --> MANAGER
    REST --> MANAGER
    LOADER --> MANAGER
    LOADER --> ADMIN
    LOADER --> SHORTCODE
    MANAGER --> REDDIT
    MANAGER --> GOOGLE
    MANAGER --> CATEGORY
    REDDIT --> REDDIT_API
    GOOGLE --> SBS_RSS
    CATEGORY --> VB_RSS
    REDDIT --> JSON
    GOOGLE --> JSON
    CATEGORY --> JSON
    REDDIT --> IMAGES
    GOOGLE --> IMAGES
    CATEGORY --> IMAGES
    SHORTCODE --> JSON
    SHORTCODE --> CSS
    SHORTCODE --> JS
    ADMIN --> SETTINGS
    MANAGER --> LOGS
```

---

## 5) 데이터 구조 및 저장소

### 디렉토리
```
wp-content/uploads/news-collector/
├─ data/
│  ├─ reddittopic.json
│  ├─ redditnews.json
│  ├─ googlenews.json
│  ├─ googlenews_au.json
│  └─ category_ai.json
├─ images/
└─ logs/
```

### JSON 예시 (일부)
- Reddit Topics
```json
[{"rank":1,"title":"...","subreddit":"technology","score":15234,"comments":542,"url":"...","author":"username","created_utc":1705287600,"has_image":true}]
```
- SBS/AI 공통
```json
[{"rank":1,"title":"...","description":"...","url":"...","source":"venturebeat","source_name":"VentureBeat AI","category":"ai","published_date":"2025-01-15 10:30:00","image_url":"...","has_image":true}]
```

---

## 6) 자동 수집 스케줄(4시간)
- Hook: `nc_collect_event`
- 간격: `four_hours` (4*60*60)
- 최초 실행: 활성화 후 60초 뒤
- 처리 순서: Reddit Topics → Reddit News → Google News → Google News AU → Category AI

---

## 7) REST/AJAX API 명세

### 7.1 REST: 수집 트리거
```
POST /wp-json/news-collector/v1/collect
Body: {"sources":["reddit_topic","reddit_news","google_news","google_news_au","category_ai"],"limit":20}
Response: {"success":true,"results":{...},"timestamp":"YYYY-MM-DD HH:mm:ss"}
```

### 7.2 AJAX: 데이터 로딩 (예: Reddit)
```
action: nc_get_reddit_data / nc_get_reddit_news
nonce: nc_shortcode_nonce (필수)
```

---

## 8) 설정 옵션
- `nc_max_items` (기본 20, 최대 50)
- `nc_download_images` (기본 1)
- `nc_image_download_timeout` (기본 30)
- `nc_google_news_language` (기본 en)
- Reddit 자격증명(클라이언트ID/시크릿/계정정보/User-Agent)

---

## 9) 확장 가이드(카테고리 추가)
1) Collector 추가: `collectors/class-{category}-collector.php`
2) Manager 등록: `case 'category_{name}': ...`
3) Admin 버튼: `NC_collect(['category_{name}'])`
4) Shortcode 사용: `[category_news category="{name}"]`

---

## 10) 문제 해결 FAQ
- 이미지 미표시 → 옵션 확인, 폴더 권한(755), 원본 URL 접근 확인
- 수집 안 됨 → WP-Cron 동작, 수동 실행, `logs/application.log` 확인
- Reddit 인증 실패 → 자격증명, User-Agent, https://www.redditstatus.com/ 확인

---

## 11) 보안 체크리스트
- Nonce 검증: `check_ajax_referer('nc_shortcode_nonce','nonce')`
- 권한 확인: `current_user_can('manage_options')`
- 출력 정제: `esc_html`, `esc_url`, `sanitize_*`
- API 키는 DB 옵션/환경변수 사용, 하드코딩 금지

---

## 12) 성능 권장 설정
- 항목 수: 20~30
- 이미지 다운로드 타임아웃: 30초
- 캐시(선택): `set_transient(..., 4*HOUR_IN_SECONDS)`
- JSON 기반 저장으로 DB 부하 최소화

---

## 13) 변경 이력 (Changelog)
- 2025-10-12
  - 카테고리 기반 수집(🤖 AI) 완성, `[category_news]` 추가
  - 그리드에서 description 제거, 이미지 강조(160px)
  - 자동 수집 주기: daily → 4시간
  - 중복 함수/인클루드 제거로 안정화
  - 관리자 UI 버튼/통계/All News 섹션 확장

---

본 문서는 플러그인 업데이트 시 함께 갱신됩니다. 📄✨