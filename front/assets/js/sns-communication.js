/**
 * 📱 SNS 통합 커뮤니케이션 시스템
 * SNS Communication Integration for Public Institution
 * Features: Social sharing, feed integration, real-time updates
 */

class SNSCommunicationSystem {
    constructor(config = {}) {
        this.config = {
            platforms: {
                facebook: {
                    enabled: true,
                    pageId: 'newyunsl',
                    appId: 'your-facebook-app-id'
                },
                instagram: {
                    enabled: true,
                    username: 'newyunsl_official',
                    accessToken: 'your-instagram-token'
                },
                youtube: {
                    enabled: true,
                    channelId: 'UCxxxxxxxxxxxxxxxxx',
                    apiKey: 'your-youtube-api-key'
                },
                naver: {
                    enabled: true,
                    blogId: 'newyunsl',
                    caferId: 'newyunsl_cafe'
                },
                kakao: {
                    enabled: true,
                    appKey: 'your-kakao-app-key',
                    channelId: '_xxxxxxx'
                }
            },
            feedRefreshInterval: 300000, // 5분
            maxFeedItems: 6,
            shareButtonSelector: '.share-btn',
            feedContainerSelector: '.sns-feed-container',
            ...config
        };
        
        this.feedCache = new Map();
        this.lastFeedUpdate = new Map();
        this.shareMetadata = null;
        
        this.init();
    }
    
    init() {
        this.loadSDKs();
        this.initializeShareButtons();
        this.initializeSNSFeeds();
        this.initializeRealTimeUpdates();
        this.setupMetaTags();
        
        console.log('📱 SNS 통합 커뮤니케이션 시스템이 초기화되었습니다.');
    }
    
    loadSDKs() {
        // Facebook SDK
        if (this.config.platforms.facebook.enabled) {
            this.loadFacebookSDK();
        }
        
        // Kakao SDK
        if (this.config.platforms.kakao.enabled) {
            this.loadKakaoSDK();
        }
        
        // YouTube API
        if (this.config.platforms.youtube.enabled) {
            this.loadYouTubeAPI();
        }
    }
    
    loadFacebookSDK() {
        if (window.FB) return;
        
        const script = document.createElement('script');
        script.async = true;
        script.defer = true;
        script.crossOrigin = 'anonymous';
        script.src = 'https://connect.facebook.net/ko_KR/sdk.js';
        script.onload = () => {
            window.FB.init({
                appId: this.config.platforms.facebook.appId,
                cookie: true,
                xfbml: true,
                version: 'v18.0'
            });
            this.initializeFacebookFeatures();
        };
        document.head.appendChild(script);
    }
    
    loadKakaoSDK() {
        if (window.Kakao) return;
        
        const script = document.createElement('script');
        script.async = true;
        script.src = 'https://t1.kakaocdn.net/kakao_js_sdk/2.4.0/kakao.min.js';
        script.onload = () => {
            window.Kakao.init(this.config.platforms.kakao.appKey);
            this.initializeKakaoFeatures();
        };
        document.head.appendChild(script);
    }
    
    loadYouTubeAPI() {
        if (window.gapi) return;
        
        const script = document.createElement('script');
        script.async = true;
        script.defer = true;
        script.src = 'https://apis.google.com/js/api.js';
        script.onload = () => {
            window.gapi.load('client', () => {
                window.gapi.client.init({
                    apiKey: this.config.platforms.youtube.apiKey,
                    discoveryDocs: ['https://www.googleapis.com/discovery/v1/apis/youtube/v3/rest']
                }).then(() => {
                    this.initializeYouTubeFeatures();
                });
            });
        };
        document.head.appendChild(script);
    }
    
    initializeShareButtons() {
        const shareButtons = document.querySelectorAll(this.config.shareButtonSelector);
        
        shareButtons.forEach(button => {
            const platform = button.dataset.platform;
            const url = button.dataset.url || window.location.href;
            const title = button.dataset.title || document.title;
            const description = button.dataset.description || this.getMetaDescription();
            const image = button.dataset.image || this.getMetaImage();
            
            button.addEventListener('click', (e) => {
                e.preventDefault();
                this.shareContent(platform, { url, title, description, image });
            });
        });
        
        // 플로팅 공유 버튼 생성
        this.createFloatingShareButtons();
    }
    
    createFloatingShareButtons() {
        const floatingShare = document.createElement('div');
        floatingShare.className = 'floating-share-buttons';
        floatingShare.innerHTML = `
            <button class="floating-share-toggle" aria-label="공유하기" data-share-toggle>
                <i class="icon-share" aria-hidden="true"></i>
            </button>
            <div class="floating-share-menu" data-share-menu>
                <button class="floating-share-item" data-platform="facebook" aria-label="페이스북 공유">
                    <i class="icon-facebook" aria-hidden="true"></i>
                </button>
                <button class="floating-share-item" data-platform="kakao" aria-label="카카오톡 공유">
                    <i class="icon-kakao" aria-hidden="true"></i>
                </button>
                <button class="floating-share-item" data-platform="twitter" aria-label="트위터 공유">
                    <i class="icon-twitter" aria-hidden="true"></i>
                </button>
                <button class="floating-share-item" data-platform="copy" aria-label="링크 복사">
                    <i class="icon-link" aria-hidden="true"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(floatingShare);
        
        // 플로팅 버튼 이벤트
        const toggle = floatingShare.querySelector('[data-share-toggle]');
        const menu = floatingShare.querySelector('[data-share-menu]');
        
        toggle.addEventListener('click', () => {
            menu.classList.toggle('active');
        });
        
        // 플로팅 공유 버튼 클릭 처리
        floatingShare.querySelectorAll('.floating-share-item').forEach(item => {
            item.addEventListener('click', (e) => {
                const platform = item.dataset.platform;
                this.shareContent(platform, this.getPageMetadata());
                menu.classList.remove('active');
            });
        });
        
        // 스크롤에 따른 플로팅 버튼 표시/숨김
        let lastScrollY = window.scrollY;
        window.addEventListener('scroll', () => {
            const currentScrollY = window.scrollY;
            const isScrollingDown = currentScrollY > lastScrollY;
            
            if (currentScrollY > 300 && !isScrollingDown) {
                floatingShare.classList.add('visible');
            } else {
                floatingShare.classList.remove('visible');
            }
            
            lastScrollY = currentScrollY;
        });
    }
    
    shareContent(platform, metadata) {
        const { url, title, description, image } = metadata;
        
        switch (platform) {
            case 'facebook':
                this.shareToFacebook(url, title, description);
                break;
                
            case 'kakao':
                this.shareToKakao(url, title, description, image);
                break;
                
            case 'twitter':
                this.shareToTwitter(url, title);
                break;
                
            case 'instagram':
                this.openInstagram();
                break;
                
            case 'naver':
                this.shareToNaverBlog(url, title, description);
                break;
                
            case 'copy':
                this.copyToClipboard(url);
                break;
                
            default:
                console.warn(`Unsupported platform: ${platform}`);
        }
        
        // 공유 통계 추적
        this.trackShareEvent(platform, url);
    }
    
    shareToFacebook(url, title, description) {
        if (window.FB) {
            window.FB.ui({
                method: 'share',
                href: url,
                quote: `${title}\n\n${description}`
            });
        } else {
            const shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
            this.openPopup(shareUrl, 'facebook-share', 600, 400);
        }
    }
    
    shareToKakao(url, title, description, image) {
        if (window.Kakao && window.Kakao.Share) {
            window.Kakao.Share.sendDefault({
                objectType: 'feed',
                content: {
                    title: title,
                    description: description,
                    imageUrl: image,
                    link: {
                        mobileWebUrl: url,
                        webUrl: url
                    }
                },
                buttons: [
                    {
                        title: '자세히 보기',
                        link: {
                            mobileWebUrl: url,
                            webUrl: url
                        }
                    }
                ]
            });
        } else {
            alert('카카오톡 공유 기능을 사용할 수 없습니다.');
        }
    }
    
    shareToTwitter(url, title) {
        const text = `${title} #뉴연수원 #공공기관`;
        const shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(text)}&url=${encodeURIComponent(url)}`;
        this.openPopup(shareUrl, 'twitter-share', 600, 400);
    }
    
    shareToNaverBlog(url, title, description) {
        const shareUrl = `https://share.naver.com/web/shareView.nhn?url=${encodeURIComponent(url)}&title=${encodeURIComponent(title)}`;
        this.openPopup(shareUrl, 'naver-share', 600, 400);
    }
    
    openInstagram() {
        const instagramUrl = `https://www.instagram.com/${this.config.platforms.instagram.username}/`;
        window.open(instagramUrl, '_blank');
    }
    
    copyToClipboard(url) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(() => {
                this.showToast('링크가 복사되었습니다.');
            }).catch(() => {
                this.fallbackCopyToClipboard(url);
            });
        } else {
            this.fallbackCopyToClipboard(url);
        }
    }
    
    fallbackCopyToClipboard(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.cssText = 'position: fixed; top: -1000px; left: -1000px;';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            document.execCommand('copy');
            this.showToast('링크가 복사되었습니다.');
        } catch (err) {
            this.showToast('링크 복사에 실패했습니다.');
        }
        
        document.body.removeChild(textArea);
    }
    
    openPopup(url, name, width, height) {
        const left = (screen.width - width) / 2;
        const top = (screen.height - height) / 2;
        const features = `width=${width},height=${height},left=${left},top=${top},scrollbars=yes,resizable=yes`;
        
        window.open(url, name, features);
    }
    
    initializeSNSFeeds() {
        const feedContainer = document.querySelector(this.config.feedContainerSelector);
        if (!feedContainer) return;
        
        this.createFeedInterface(feedContainer);
        this.loadAllFeeds();
        
        // 정기적 피드 업데이트
        setInterval(() => {
            this.refreshFeeds();
        }, this.config.feedRefreshInterval);
    }
    
    createFeedInterface(container) {
        container.innerHTML = `
            <div class="sns-feed-header">
                <h3>소셜 미디어</h3>
                <div class="feed-tabs">
                    <button class="feed-tab active" data-platform="all">전체</button>
                    <button class="feed-tab" data-platform="facebook">페이스북</button>
                    <button class="feed-tab" data-platform="instagram">인스타그램</button>
                    <button class="feed-tab" data-platform="youtube">유튜브</button>
                </div>
            </div>
            <div class="sns-feed-content">
                <div class="feed-loading">
                    <div class="spinner"></div>
                    <p>SNS 피드를 불러오는 중...</p>
                </div>
                <div class="feed-items" style="display: none;"></div>
                <div class="feed-error" style="display: none;">
                    <p>SNS 피드를 불러올 수 없습니다.</p>
                    <button class="feed-retry">다시 시도</button>
                </div>
            </div>
            <div class="sns-follow-section">
                <p>더 많은 소식을 받아보세요!</p>
                <div class="follow-buttons">
                    <a href="https://www.facebook.com/${this.config.platforms.facebook.pageId}" target="_blank" class="follow-btn facebook">
                        <i class="icon-facebook"></i> 팔로우
                    </a>
                    <a href="https://www.instagram.com/${this.config.platforms.instagram.username}" target="_blank" class="follow-btn instagram">
                        <i class="icon-instagram"></i> 팔로우
                    </a>
                    <a href="https://www.youtube.com/channel/${this.config.platforms.youtube.channelId}" target="_blank" class="follow-btn youtube">
                        <i class="icon-youtube"></i> 구독
                    </a>
                </div>
            </div>
        `;
        
        // 탭 이벤트 바인딩
        container.querySelectorAll('.feed-tab').forEach(tab => {
            tab.addEventListener('click', (e) => {
                const platform = e.target.dataset.platform;
                this.switchFeedTab(platform);
            });
        });
        
        // 재시도 버튼
        const retryBtn = container.querySelector('.feed-retry');
        if (retryBtn) {
            retryBtn.addEventListener('click', () => {
                this.loadAllFeeds();
            });
        }
    }
    
    async loadAllFeeds() {
        this.showFeedLoading();
        
        try {
            const feedPromises = [];
            
            if (this.config.platforms.facebook.enabled) {
                feedPromises.push(this.loadFacebookFeed());
            }
            
            if (this.config.platforms.instagram.enabled) {
                feedPromises.push(this.loadInstagramFeed());
            }
            
            if (this.config.platforms.youtube.enabled) {
                feedPromises.push(this.loadYouTubeFeed());
            }
            
            const results = await Promise.allSettled(feedPromises);
            
            // 성공한 피드들을 합치고 정렬
            const allFeeds = [];
            results.forEach((result, index) => {
                if (result.status === 'fulfilled' && result.value) {
                    allFeeds.push(...result.value);
                }
            });
            
            // 날짜순 정렬
            allFeeds.sort((a, b) => new Date(b.date) - new Date(a.date));
            
            // 최대 개수 제한
            const limitedFeeds = allFeeds.slice(0, this.config.maxFeedItems);
            
            this.displayFeeds(limitedFeeds);
            this.hideFeedLoading();
            
        } catch (error) {
            console.error('SNS 피드 로딩 오류:', error);
            this.showFeedError();
        }
    }
    
    async loadFacebookFeed() {
        // Facebook Graph API를 통한 피드 로딩
        // 실제 구현에서는 서버사이드 API 호출이 필요
        return this.mockFacebookFeed();
    }
    
    async loadInstagramFeed() {
        // Instagram Basic Display API 호출
        // 실제 구현에서는 서버사이드 API 호출이 필요
        return this.mockInstagramFeed();
    }
    
    async loadYouTubeFeed() {
        if (!window.gapi || !window.gapi.client) {
            return this.mockYouTubeFeed();
        }
        
        try {
            const response = await window.gapi.client.youtube.search.list({
                part: 'snippet',
                channelId: this.config.platforms.youtube.channelId,
                maxResults: 3,
                order: 'date',
                type: 'video'
            });
            
            return response.result.items.map(item => ({
                platform: 'youtube',
                id: item.id.videoId,
                title: item.snippet.title,
                description: item.snippet.description,
                image: item.snippet.thumbnails.medium.url,
                date: item.snippet.publishedAt,
                url: `https://www.youtube.com/watch?v=${item.id.videoId}`,
                type: 'video'
            }));
            
        } catch (error) {
            console.error('YouTube 피드 로딩 오류:', error);
            return this.mockYouTubeFeed();
        }
    }
    
    displayFeeds(feeds) {
        const feedContainer = document.querySelector('.feed-items');
        if (!feedContainer) return;
        
        feedContainer.innerHTML = feeds.map(feed => this.createFeedItemHTML(feed)).join('');
        feedContainer.style.display = 'block';
        
        // 이미지 지연 로딩
        this.initializeLazyLoading(feedContainer);
    }
    
    createFeedItemHTML(feed) {
        const platformIcon = this.getPlatformIcon(feed.platform);
        const formattedDate = this.formatDate(feed.date);
        
        return `
            <article class="feed-item" data-platform="${feed.platform}">
                <div class="feed-header">
                    <div class="feed-platform">
                        <i class="${platformIcon}" aria-hidden="true"></i>
                        <span>${this.getPlatformName(feed.platform)}</span>
                    </div>
                    <time class="feed-date" datetime="${feed.date}">${formattedDate}</time>
                </div>
                
                ${feed.image ? `
                    <div class="feed-image">
                        <img src="${feed.image}" alt="${feed.title}" loading="lazy">
                        ${feed.type === 'video' ? '<div class="video-overlay"><i class="icon-play"></i></div>' : ''}
                    </div>
                ` : ''}
                
                <div class="feed-content">
                    <h4 class="feed-title">
                        <a href="${feed.url}" target="_blank" rel="noopener">${feed.title}</a>
                    </h4>
                    ${feed.description ? `<p class="feed-description">${this.truncateText(feed.description, 100)}</p>` : ''}
                </div>
                
                <div class="feed-actions">
                    <a href="${feed.url}" target="_blank" rel="noopener" class="feed-link">
                        자세히 보기 <i class="icon-external-link" aria-hidden="true"></i>
                    </a>
                </div>
            </article>
        `;
    }
    
    getPlatformIcon(platform) {
        const iconMap = {
            facebook: 'icon-facebook',
            instagram: 'icon-instagram',
            youtube: 'icon-youtube',
            naver: 'icon-naver'
        };
        return iconMap[platform] || 'icon-social';
    }
    
    getPlatformName(platform) {
        const nameMap = {
            facebook: '페이스북',
            instagram: '인스타그램',
            youtube: '유튜브',
            naver: '네이버'
        };
        return nameMap[platform] || platform;
    }
    
    switchFeedTab(platform) {
        // 탭 활성화 상태 변경
        document.querySelectorAll('.feed-tab').forEach(tab => {
            tab.classList.toggle('active', tab.dataset.platform === platform);
        });
        
        // 피드 아이템 필터링
        const feedItems = document.querySelectorAll('.feed-item');
        feedItems.forEach(item => {
            const shouldShow = platform === 'all' || item.dataset.platform === platform;
            item.style.display = shouldShow ? 'block' : 'none';
        });
    }
    
    refreshFeeds() {
        const now = Date.now();
        let shouldRefresh = false;
        
        // 각 플랫폼별로 마지막 업데이트 시간 확인
        Object.keys(this.config.platforms).forEach(platform => {
            const lastUpdate = this.lastFeedUpdate.get(platform) || 0;
            if (now - lastUpdate > this.config.feedRefreshInterval) {
                shouldRefresh = true;
            }
        });
        
        if (shouldRefresh) {
            this.loadAllFeeds();
        }
    }
    
    showFeedLoading() {
        const loading = document.querySelector('.feed-loading');
        const items = document.querySelector('.feed-items');
        const error = document.querySelector('.feed-error');
        
        if (loading) loading.style.display = 'block';
        if (items) items.style.display = 'none';
        if (error) error.style.display = 'none';
    }
    
    hideFeedLoading() {
        const loading = document.querySelector('.feed-loading');
        if (loading) loading.style.display = 'none';
    }
    
    showFeedError() {
        const loading = document.querySelector('.feed-loading');
        const items = document.querySelector('.feed-items');
        const error = document.querySelector('.feed-error');
        
        if (loading) loading.style.display = 'none';
        if (items) items.style.display = 'none';
        if (error) error.style.display = 'block';
    }
    
    getPageMetadata() {
        return {
            url: window.location.href,
            title: document.title,
            description: this.getMetaDescription(),
            image: this.getMetaImage()
        };
    }
    
    getMetaDescription() {
        const metaDesc = document.querySelector('meta[name="description"]');
        return metaDesc ? metaDesc.getAttribute('content') : '';
    }
    
    getMetaImage() {
        const metaImage = document.querySelector('meta[property="og:image"]') || 
                         document.querySelector('meta[name="twitter:image"]');
        return metaImage ? metaImage.getAttribute('content') : '';
    }
    
    setupMetaTags() {
        // Open Graph 태그 설정
        this.ensureMetaTag('property', 'og:title', document.title);
        this.ensureMetaTag('property', 'og:description', this.getMetaDescription());
        this.ensureMetaTag('property', 'og:image', this.getMetaImage());
        this.ensureMetaTag('property', 'og:url', window.location.href);
        this.ensureMetaTag('property', 'og:type', 'website');
        this.ensureMetaTag('property', 'og:site_name', '뉴연수원');
        
        // Twitter Card 태그 설정
        this.ensureMetaTag('name', 'twitter:card', 'summary_large_image');
        this.ensureMetaTag('name', 'twitter:title', document.title);
        this.ensureMetaTag('name', 'twitter:description', this.getMetaDescription());
        this.ensureMetaTag('name', 'twitter:image', this.getMetaImage());
    }
    
    ensureMetaTag(attributeName, attributeValue, content) {
        let meta = document.querySelector(`meta[${attributeName}="${attributeValue}"]`);
        if (!meta) {
            meta = document.createElement('meta');
            meta.setAttribute(attributeName, attributeValue);
            document.head.appendChild(meta);
        }
        if (content) {
            meta.setAttribute('content', content);
        }
    }
    
    trackShareEvent(platform, url) {
        // 공유 이벤트 추적 (Google Analytics 등)
        if (typeof gtag !== 'undefined') {
            gtag('event', 'share', {
                method: platform,
                content_type: 'url',
                item_id: url
            });
        }
        
        console.log(`공유됨: ${platform} - ${url}`);
    }
    
    showToast(message, duration = 3000) {
        const toast = document.createElement('div');
        toast.className = 'toast-message';
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #333;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            z-index: 10000;
            opacity: 0;
            transition: opacity 0.3s;
        `;
        
        document.body.appendChild(toast);
        
        // 애니메이션
        setTimeout(() => toast.style.opacity = '1', 100);
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => document.body.removeChild(toast), 300);
        }, duration);
    }
    
    formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffTime = Math.abs(now - date);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffDays === 1) {
            return '어제';
        } else if (diffDays < 7) {
            return `${diffDays}일 전`;
        } else {
            return date.toLocaleDateString('ko-KR', {
                month: 'long',
                day: 'numeric'
            });
        }
    }
    
    truncateText(text, maxLength) {
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength) + '...';
    }
    
    initializeLazyLoading(container) {
        const images = container.querySelectorAll('img[loading="lazy"]');
        
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.src; // 트리거
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            images.forEach(img => imageObserver.observe(img));
        }
    }
    
    // Mock 데이터 (개발용)
    mockFacebookFeed() {
        return [
            {
                platform: 'facebook',
                id: 'fb1',
                title: '뉴연수원 봄꽃 축제 개최 안내',
                description: '올해도 어김없이 찾아온 봄꽃 축제가 3월 25일부터 시작됩니다. 벚꽃, 진달래, 개나리가 만들어내는 아름다운 풍경을 만나보세요.',
                image: '/images/spring-festival.jpg',
                date: new Date(Date.now() - 86400000).toISOString(), // 1일 전
                url: 'https://www.facebook.com/newyunsl/posts/123456789',
                type: 'post'
            }
        ];
    }
    
    mockInstagramFeed() {
        return [
            {
                platform: 'instagram',
                id: 'ig1',
                title: '오늘의 식물원 풍경',
                description: '따뜻한 봄햇살 아래 피어난 벚꽃들이 연수원을 더욱 아름답게 만들어주고 있습니다. 🌸',
                image: '/images/instagram-cherry-blossom.jpg',
                date: new Date(Date.now() - 172800000).toISOString(), // 2일 전
                url: 'https://www.instagram.com/p/ABC123/',
                type: 'photo'
            }
        ];
    }
    
    mockYouTubeFeed() {
        return [
            {
                platform: 'youtube',
                id: 'yt1',
                title: '뉴연수원 가상 투어 - 봄편',
                description: '코로나19로 직접 방문이 어려운 분들을 위한 가상 투어 영상입니다. 집에서도 연수원의 아름다운 봄 풍경을 감상하세요.',
                image: '/images/youtube-virtual-tour.jpg',
                date: new Date(Date.now() - 259200000).toISOString(), // 3일 전
                url: 'https://www.youtube.com/watch?v=ABC123',
                type: 'video'
            }
        ];
    }
    
    initializeRealTimeUpdates() {
        // 실시간 알림 기능 (웹소켓 등을 통한 구현)
        this.setupNotificationPermission();
    }
    
    setupNotificationPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            // 사용자에게 알림 권한 요청 (필요시)
        }
    }
    
    initializeFacebookFeatures() {
        console.log('Facebook SDK 초기화 완료');
    }
    
    initializeKakaoFeatures() {
        console.log('Kakao SDK 초기화 완료');
    }
    
    initializeYouTubeFeatures() {
        console.log('YouTube API 초기화 완료');
    }
}

// 전역 SNS 시스템 초기화
document.addEventListener('DOMContentLoaded', function() {
    window.snsSystem = new SNSCommunicationSystem();
    
    console.log('📱 SNS 통합 커뮤니케이션 시스템이 준비되었습니다.');
});