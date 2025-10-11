/**
 * News Collector Shortcode JavaScript
 */
(function($) {
    'use strict';

    class NCShortcode {
        constructor() {
            this.containers = $('.nc-reddit-topics, .nc-reddit-news');
            this.init();
        }

        init() {
            if (this.containers.length === 0) return;

            this.containers.each((index, container) => {
                this.initContainer($(container));
            });
        }

        initContainer($container) {
            const autoRefresh = $container.data('auto-refresh') === true;
            
            if (autoRefresh) {
                this.setupAutoRefresh($container);
            }

            // 클릭 이벤트 설정
            this.setupClickEvents($container);
            
            // Lazy loading 설정
            this.setupLazyLoading($container);
            
            // 초기 데이터 로드 시도
            this.loadData($container);
        }

        setupAutoRefresh($container) {
            // 5분마다 자동 새로고침
            const interval = 300000; // 5분 = 300,000ms
            
            setInterval(() => {
                this.loadData($container, false);
            }, interval);

            // 자동 새로고침 표시 업데이트
            this.updateRefreshIndicator($container);
            
            setInterval(() => {
                this.updateRefreshIndicator($container);
            }, 60000); // 1분마다 업데이트
        }

        setupClickEvents($container) {
            // 포스트 카드 클릭 시 외부 링크 열기
            $container.on('click', '.nc-post-card', function(e) {
                if (e.target.tagName.toLowerCase() === 'a') return;
                
                const $card = $(this);
                const link = $card.find('.nc-post-title a').attr('href');
                
                if (link && link !== '#') {
                    window.open(link, '_blank', 'noopener,noreferrer');
                }
            });

            // 카드 호버 효과
            $container.on('mouseenter', '.nc-post-card', function() {
                $(this).addClass('nc-hovered');
            });

            $container.on('mouseleave', '.nc-post-card', function() {
                $(this).removeClass('nc-hovered');
            });
        }

        async loadData($container, showLoading = true) {
            try {
                if (showLoading) {
                    this.showLoading($container);
                }

                // 실제 JSON 파일에서 데이터 로드
                const response = await this.fetchRedditData();
                
                if (response && response.length > 0) {
                    this.updateContent($container, response);
                    this.updateTimestamp($container);
                } else {
                    this.showNoData($container);
                }

            } catch (error) {
                console.error('Error loading Reddit data:', error);
                this.showError($container, 'Failed to load data');
            }
        }

        async fetchRedditData() {
            try {
                // ncShortcode.dataPath는 wp_localize_script로 전달된 경로
                const response = await fetch(ncShortcode.dataPath + 'reddittopic.json');
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                return await response.json();
            } catch (error) {
                // Fallback: AJAX를 통해 데이터 요청
                return this.fetchViaAjax($container);
            }
        }

        async fetchViaAjax($container) {
            // 컨테이너 타입에 따라 다른 AJAX 액션 사용
            const isNewsContainer = $container.hasClass('nc-reddit-news');
            const action = isNewsContainer ? 'nc_get_reddit_news' : 'nc_get_reddit_data';
            
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: ncShortcode.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: action,
                        nonce: ncShortcode.nonce
                    },
                    success: function(response) {
                        if (response.success && response.data) {
                            resolve(response.data);
                        } else {
                            reject(new Error('Invalid response'));
                        }
                    },
                    error: function(xhr, status, error) {
                        reject(new Error(error));
                    }
                });
            });
        }

        updateContent($container, data) {
            const $postsContainer = $container.find('.nc-posts-container');
            const $countSpan = $container.find('.nc-count');
            const isNewsContainer = $container.hasClass('nc-reddit-news');
            
            // 포스트 수 업데이트
            if ($countSpan.length) {
                const countText = isNewsContainer ? `${data.length} articles` : `${data.length} posts`;
                $countSpan.text(countText);
            }

            // 새로운 데이터가 있을 때만 업데이트
            if (this.hasNewData($container, data)) {
                this.animateContentUpdate($postsContainer);
            }
        }

        hasNewData($container, newData) {
            const currentCount = $container.find('.nc-post-card').length;
            return newData.length !== currentCount;
        }

        animateContentUpdate($postsContainer) {
            // 부드러운 업데이트 애니메이션
            $postsContainer.fadeOut(300, function() {
                // 여기서 실제 컨텐츠 업데이트 로직이 필요하지만
                // 현재는 페이지 새로고침 없이는 shortcode 재실행이 어려움
                $postsContainer.fadeIn(300);
            });
        }

        showLoading($container) {
            const $postsContainer = $container.find('.nc-posts-container');
            const $loading = $('<div class="nc-loading">🔄 Loading fresh content...</div>');
            
            $postsContainer.prepend($loading);
            
            setTimeout(() => {
                $loading.remove();
            }, 2000);
        }

        showNoData($container) {
            const $postsContainer = $container.find('.nc-posts-container');
            $postsContainer.html(`
                <div class="nc-no-data-runtime">
                    <p>📭 No new data available</p>
                    <small>Please check back later or refresh the page</small>
                </div>
            `);
        }

        showError($container, message) {
            const $postsContainer = $container.find('.nc-posts-container');
            $postsContainer.prepend(`
                <div class="nc-error-message" style="
                    background: rgba(220, 53, 69, 0.1);
                    color: #dc3545;
                    padding: 12px 16px;
                    border-radius: 8px;
                    margin-bottom: 15px;
                    border: 1px solid rgba(220, 53, 69, 0.2);
                ">
                    ⚠️ ${message}
                </div>
            `);

            // 5초 후 에러 메시지 제거
            setTimeout(() => {
                $container.find('.nc-error-message').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        }

        updateTimestamp($container) {
            const $updateTime = $container.find('#nc-update-time');
            if ($updateTime.length) {
                const now = new Date();
                const timeString = now.toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric'
                }) + ' at ' + now.toLocaleTimeString('en-US', {
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                });
                
                $updateTime.text(`Last updated: ${timeString}`);
            }
        }

        updateRefreshIndicator($container) {
            const $autoRefresh = $container.find('.nc-auto-refresh');
            if ($autoRefresh.length) {
                // 새로고침 표시 애니메이션
                $autoRefresh.addClass('nc-refreshing');
                
                setTimeout(() => {
                    $autoRefresh.removeClass('nc-refreshing');
                }, 1000);
            }
        }

        setupLazyLoading($container) {
            // Intersection Observer를 지원하는 브라우저에서만 실행
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            const src = img.dataset.src;
                            
                            if (src) {
                                img.src = src;
                                img.removeAttribute('data-src');
                                img.classList.remove('nc-lazy');
                                img.classList.add('nc-loaded');
                            }
                            
                            observer.unobserve(img);
                        }
                    });
                }, {
                    root: null,
                    rootMargin: '50px',
                    threshold: 0.1
                });

                // 기존 이미지들에 lazy loading 적용
                $container.find('img[data-src]').each(function() {
                    imageObserver.observe(this);
                });

                // 새로운 이미지가 추가될 때를 위한 MutationObserver
                const mutationObserver = new MutationObserver(mutations => {
                    mutations.forEach(mutation => {
                        mutation.addedNodes.forEach(node => {
                            if (node.nodeType === 1) { // Element node
                                const lazyImages = node.querySelectorAll ? 
                                    node.querySelectorAll('img[data-src]') : 
                                    (node.matches && node.matches('img[data-src]') ? [node] : []);
                                
                                lazyImages.forEach(img => {
                                    imageObserver.observe(img);
                                });
                            }
                        });
                    });
                });

                mutationObserver.observe($container[0], {
                    childList: true,
                    subtree: true
                });
            } else {
                // Fallback for older browsers
                $container.find('img[data-src]').each(function() {
                    const $img = $(this);
                    $img.attr('src', $img.data('src'));
                    $img.removeAttr('data-src');
                });
            }
        }

        // 유틸리티 메서드들
        formatNumber(num) {
            if (num >= 1000000) {
                return (num / 1000000).toFixed(1) + 'M';
            } else if (num >= 1000) {
                return (num / 1000).toFixed(1) + 'K';
            }
            return num.toString();
        }

        timeAgo(timestamp) {
            const now = Date.now() / 1000;
            const diff = now - timestamp;

            if (diff < 60) return 'just now';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            if (diff < 2592000) return Math.floor(diff / 86400) + 'd ago';

            const date = new Date(timestamp * 1000);
            return date.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric'
            });
        }
    }

    // CSS 애니메이션 추가
    const style = $(`
        <style>
        .nc-refreshing {
            animation: nc-pulse 1s ease-in-out;
        }
        
        @keyframes nc-pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        
        .nc-loading {
            text-align: center;
            padding: 20px;
            color: #ff6b35;
            font-weight: 600;
            animation: nc-pulse 2s infinite;
        }
        
        .nc-post-card {
            cursor: pointer;
        }
        
        .nc-post-card.nc-hovered {
            transform: translateY(-4px) !important;
        }
        
        .nc-no-data-runtime {
            text-align: center;
            padding: 40px 20px;
            color: #818384;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            margin: 20px 0;
        }
        
        .nc-no-data-runtime p {
            font-size: 1.1rem;
            margin: 0 0 8px 0;
        }
        
        .nc-no-data-runtime small {
            opacity: 0.7;
        }
        </style>
    `);
    $('head').append(style);

    // DOM 준비 완료 시 초기화
    $(document).ready(function() {
        // ncShortcode 객체가 정의되어 있는지 확인
        if (typeof ncShortcode !== 'undefined') {
            new NCShortcode();
        } else {
            console.log('NC Shortcode: JavaScript variables not loaded');
        }
    });

})(jQuery);