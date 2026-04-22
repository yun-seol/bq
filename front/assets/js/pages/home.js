// Home page specific JavaScript

class HeroCarousel {
    constructor(container) {
        this.container = container;
        this.slides = container.querySelectorAll('.hero-slide');
        this.indicators = [];
        this.currentSlide = 0;
        this.autoPlayInterval = null;
        this.autoPlayDelay = 5000;
        
        this.init();
    }
    
    init() {
        if (this.slides.length <= 1) return;
        
        this.createIndicators();
        this.createNavButtons();
        this.setupTouchEvents();
        this.startAutoPlay();
        this.showSlide(0);
        
        // Pause on hover
        this.container.addEventListener('mouseenter', () => this.pauseAutoPlay());
        this.container.addEventListener('mouseleave', () => this.startAutoPlay());
    }
    
    createIndicators() {
        const indicatorsContainer = document.createElement('div');
        indicatorsContainer.className = 'hero-indicators';
        
        this.slides.forEach((_, index) => {
            const indicator = document.createElement('button');
            indicator.className = 'hero-indicator';
            indicator.setAttribute('aria-label', `Slide ${index + 1}`);
            indicator.addEventListener('click', () => this.goToSlide(index));
            indicatorsContainer.appendChild(indicator);
            this.indicators.push(indicator);
        });
        
        this.container.appendChild(indicatorsContainer);
    }
    
    createNavButtons() {
        const prevBtn = document.createElement('button');
        prevBtn.className = 'hero-nav-btn hero-prev';
        prevBtn.innerHTML = '‹';
        prevBtn.setAttribute('aria-label', 'Previous slide');
        prevBtn.addEventListener('click', () => this.prevSlide());
        
        const nextBtn = document.createElement('button');
        nextBtn.className = 'hero-nav-btn hero-next';
        nextBtn.innerHTML = '›';
        nextBtn.setAttribute('aria-label', 'Next slide');
        nextBtn.addEventListener('click', () => this.nextSlide());
        
        this.container.appendChild(prevBtn);
        this.container.appendChild(nextBtn);
    }
    
    setupTouchEvents() {
        let startX = 0;
        let endX = 0;
        
        this.container.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
        });
        
        this.container.addEventListener('touchend', (e) => {
            endX = e.changedTouches[0].clientX;
            this.handleSwipe(startX, endX);
        });
    }
    
    handleSwipe(startX, endX) {
        const diff = startX - endX;
        const threshold = 50;
        
        if (Math.abs(diff) > threshold) {
            if (diff > 0) {
                this.nextSlide();
            } else {
                this.prevSlide();
            }
        }
    }
    
    showSlide(index) {
        this.slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
            slide.style.transform = `translateX(${(i - index) * 100}%)`;
        });
        
        this.indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === index);
        });
        
        this.currentSlide = index;
    }
    
    nextSlide() {
        const nextIndex = (this.currentSlide + 1) % this.slides.length;
        this.goToSlide(nextIndex);
    }
    
    prevSlide() {
        const prevIndex = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
        this.goToSlide(prevIndex);
    }
    
    goToSlide(index) {
        if (index >= 0 && index < this.slides.length) {
            this.showSlide(index);
        }
    }
    
    startAutoPlay() {
        this.pauseAutoPlay();
        this.autoPlayInterval = setInterval(() => {
            this.nextSlide();
        }, this.autoPlayDelay);
    }
    
    pauseAutoPlay() {
        if (this.autoPlayInterval) {
            clearInterval(this.autoPlayInterval);
            this.autoPlayInterval = null;
        }
    }
    
    destroy() {
        this.pauseAutoPlay();
        this.container.removeEventListener('mouseenter', () => this.pauseAutoPlay());
        this.container.removeEventListener('mouseleave', () => this.startAutoPlay());
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize hero carousel
    const heroContainer = document.querySelector('.hero-carousel');
    if (heroContainer) {
        new HeroCarousel(heroContainer);
    }
    
    // Hero section animations for non-carousel heroes
    const heroContent = document.querySelector('.hero-content:not(.hero-carousel .hero-content)');
    if (heroContent) {
        heroContent.style.opacity = '0';
        heroContent.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            heroContent.style.transition = 'all 1s ease';
            heroContent.style.opacity = '1';
            heroContent.style.transform = 'translateY(0)';
        }, 500);
    }

    // Feature cards hover effects
    const featureCards = document.querySelectorAll('.feature-card');
    featureCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // News cards click tracking
    const newsCards = document.querySelectorAll('.news-card');
    newsCards.forEach(card => {
        card.addEventListener('click', function() {
            const title = this.querySelector('.news-title').textContent;
            console.log('News clicked:', title);
            // Here you could send analytics data
        });
    });

    // Advanced scroll animations with different effects
    const scrollAnimations = {
        init() {
            this.setupObserver();
            this.setupParallax();
            this.setupCounters();
            this.setupProgressBars();
            this.addAnimationStyles();
        },
        
        setupObserver() {
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const animationType = entry.target.dataset.animation || 'fadeInUp';
                        entry.target.classList.add('animate', animationType);
                        
                        // Trigger counters
                        const counters = entry.target.querySelectorAll('[data-counter]');
                        counters.forEach(counter => this.animateCounter(counter));
                        
                        // Trigger progress bars
                        const progressBars = entry.target.querySelectorAll('[data-progress]');
                        progressBars.forEach(bar => this.animateProgressBar(bar));
                        
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            // Observe different elements with different animations
            document.querySelectorAll('[data-animation]').forEach(element => {
                observer.observe(element);
            });
            
            // Default sections
            document.querySelectorAll('.section:not([data-animation])').forEach(section => {
                section.dataset.animation = 'fadeInUp';
                observer.observe(section);
            });
        },
        
        setupParallax() {
            const parallaxElements = document.querySelectorAll('[data-parallax]');
            
            if (parallaxElements.length > 0) {
                const updateParallax = utils.throttle(() => {
                    const scrollTop = window.pageYOffset;
                    
                    parallaxElements.forEach(element => {
                        const speed = parseFloat(element.dataset.parallax) || 0.5;
                        const yPos = -(scrollTop * speed);
                        element.style.transform = `translateY(${yPos}px)`;
                    });
                }, 16);
                
                window.addEventListener('scroll', updateParallax);
            }
        },
        
        setupCounters() {
            // Counters will be triggered by intersection observer
        },
        
        animateCounter(element) {
            const target = parseInt(element.dataset.counter);
            const duration = parseInt(element.dataset.duration) || 2000;
            const start = 0;
            const increment = target / (duration / 16);
            let current = start;
            
            const timer = setInterval(() => {
                current += increment;
                element.textContent = Math.floor(current).toLocaleString();
                
                if (current >= target) {
                    element.textContent = target.toLocaleString();
                    clearInterval(timer);
                }
            }, 16);
        },
        
        setupProgressBars() {
            // Progress bars will be triggered by intersection observer
        },
        
        animateProgressBar(element) {
            const progress = parseInt(element.dataset.progress);
            const progressBar = element.querySelector('.progress-fill') || element;
            
            setTimeout(() => {
                progressBar.style.width = progress + '%';
            }, 100);
        },
        
        addAnimationStyles() {
            const style = document.createElement('style');
            style.textContent = `
                /* Base animation setup */
                [data-animation] {
                    opacity: 0;
                    transition: all 0.8s ease;
                }
                
                [data-animation].animate {
                    opacity: 1;
                }
                
                /* Fade animations */
                [data-animation="fadeIn"] {
                    opacity: 0;
                }
                
                [data-animation="fadeIn"].animate {
                    opacity: 1;
                }
                
                [data-animation="fadeInUp"] {
                    opacity: 0;
                    transform: translateY(50px);
                }
                
                [data-animation="fadeInUp"].animate {
                    opacity: 1;
                    transform: translateY(0);
                }
                
                [data-animation="fadeInDown"] {
                    opacity: 0;
                    transform: translateY(-50px);
                }
                
                [data-animation="fadeInDown"].animate {
                    opacity: 1;
                    transform: translateY(0);
                }
                
                [data-animation="fadeInLeft"] {
                    opacity: 0;
                    transform: translateX(-50px);
                }
                
                [data-animation="fadeInLeft"].animate {
                    opacity: 1;
                    transform: translateX(0);
                }
                
                [data-animation="fadeInRight"] {
                    opacity: 0;
                    transform: translateX(50px);
                }
                
                [data-animation="fadeInRight"].animate {
                    opacity: 1;
                    transform: translateX(0);
                }
                
                /* Scale animations */
                [data-animation="scaleIn"] {
                    opacity: 0;
                    transform: scale(0.8);
                }
                
                [data-animation="scaleIn"].animate {
                    opacity: 1;
                    transform: scale(1);
                }
                
                /* Rotate animations */
                [data-animation="rotateIn"] {
                    opacity: 0;
                    transform: rotate(-180deg);
                }
                
                [data-animation="rotateIn"].animate {
                    opacity: 1;
                    transform: rotate(0);
                }
                
                /* Staggered animations for children */
                [data-animation="staggerChildren"] > * {
                    opacity: 0;
                    transform: translateY(30px);
                    transition: all 0.6s ease;
                }
                
                [data-animation="staggerChildren"].animate > * {
                    opacity: 1;
                    transform: translateY(0);
                }
                
                [data-animation="staggerChildren"].animate > *:nth-child(1) { transition-delay: 0.1s; }
                [data-animation="staggerChildren"].animate > *:nth-child(2) { transition-delay: 0.2s; }
                [data-animation="staggerChildren"].animate > *:nth-child(3) { transition-delay: 0.3s; }
                [data-animation="staggerChildren"].animate > *:nth-child(4) { transition-delay: 0.4s; }
                [data-animation="staggerChildren"].animate > *:nth-child(5) { transition-delay: 0.5s; }
                [data-animation="staggerChildren"].animate > *:nth-child(6) { transition-delay: 0.6s; }
                
                /* Progress bars */
                .progress-bar {
                    width: 100%;
                    height: 8px;
                    background: var(--border-color);
                    border-radius: 4px;
                    overflow: hidden;
                    position: relative;
                }
                
                .progress-fill {
                    width: 0%;
                    height: 100%;
                    background: var(--primary-color);
                    border-radius: 4px;
                    transition: width 1.5s ease;
                    position: relative;
                }
                
                .progress-fill::after {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: linear-gradient(45deg, 
                        rgba(255,255,255,0.2) 25%, 
                        transparent 25%, 
                        transparent 50%, 
                        rgba(255,255,255,0.2) 50%, 
                        rgba(255,255,255,0.2) 75%, 
                        transparent 75%);
                    background-size: 20px 20px;
                    animation: progress-stripes 1s linear infinite;
                }
                
                @keyframes progress-stripes {
                    from { background-position: 0 0; }
                    to { background-position: 20px 0; }
                }
                
                /* Hero carousel styles */
                .hero-carousel {
                    position: relative;
                    overflow: hidden;
                }
                
                .hero-slide {
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    transition: transform 0.5s ease;
                    opacity: 0;
                }
                
                .hero-slide.active {
                    opacity: 1;
                }
                
                .hero-indicators {
                    position: absolute;
                    bottom: 30px;
                    left: 50%;
                    transform: translateX(-50%);
                    display: flex;
                    gap: 8px;
                    z-index: 10;
                }
                
                .hero-indicator {
                    width: 12px;
                    height: 12px;
                    border-radius: 50%;
                    background: rgba(255, 255, 255, 0.5);
                    border: none;
                    cursor: pointer;
                    transition: all 0.3s ease;
                }
                
                .hero-indicator.active {
                    background: white;
                    transform: scale(1.2);
                }
                
                .hero-nav-btn {
                    position: absolute;
                    top: 50%;
                    transform: translateY(-50%);
                    width: 50px;
                    height: 50px;
                    background: rgba(0, 0, 0, 0.5);
                    color: white;
                    border: none;
                    border-radius: 50%;
                    font-size: 24px;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    z-index: 10;
                }
                
                .hero-nav-btn:hover {
                    background: rgba(0, 0, 0, 0.7);
                    transform: translateY(-50%) scale(1.1);
                }
                
                .hero-prev {
                    left: 30px;
                }
                
                .hero-next {
                    right: 30px;
                }
                
                /* Responsive adjustments */
                @media (max-width: 768px) {
                    .hero-nav-btn {
                        width: 40px;
                        height: 40px;
                        font-size: 18px;
                    }
                    
                    .hero-prev {
                        left: 15px;
                    }
                    
                    .hero-next {
                        right: 15px;
                    }
                    
                    .hero-indicators {
                        bottom: 20px;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    };
    
    // Initialize scroll animations
    scrollAnimations.init();
    
    // Initialize home page specific utilities
    homePageUtils.initAll();
});

// Enhanced home page utilities
window.homePageUtils = {
    // Quick actions panel
    initQuickActions() {
        const quickActionsData = [
            { icon: '🌱', text: '식물 찾기', action: () => window.location.href = '/plants' },
            { icon: '📅', text: '방문 예약', action: () => window.location.href = '/reservation' },
            { icon: '📝', text: '공지사항', action: () => window.location.href = '/notice' },
            { icon: '📞', text: '문의하기', action: () => this.showContactModal() }
        ];
        
        const container = document.querySelector('.quick-actions');
        if (container) {
            quickActionsData.forEach(item => {
                const button = document.createElement('button');
                button.className = 'quick-action-btn';
                button.innerHTML = `
                    <span class="quick-action-icon">${item.icon}</span>
                    <span class="quick-action-text">${item.text}</span>
                `;
                button.addEventListener('click', item.action);
                container.appendChild(button);
            });
        }
    },
    
    // Weather widget
    initWeatherWidget() {
        const widget = document.querySelector('.weather-widget');
        if (widget) {
            // Simulated weather data (in real app, this would come from an API)
            const weatherData = {
                temperature: Math.round(Math.random() * 15) + 15, // 15-30°C
                condition: ['맑음', '구름조금', '흐림'][Math.floor(Math.random() * 3)],
                humidity: Math.round(Math.random() * 30) + 50, // 50-80%
                icon: '☀️'
            };
            
            widget.innerHTML = `
                <div class="weather-info">
                    <div class="weather-icon">${weatherData.icon}</div>
                    <div class="weather-details">
                        <div class="temperature">${weatherData.temperature}°C</div>
                        <div class="condition">${weatherData.condition}</div>
                        <div class="humidity">습도 ${weatherData.humidity}%</div>
                    </div>
                </div>
                <div class="garden-tip">
                    <small>오늘은 식물 관람하기 좋은 날씨입니다!</small>
                </div>
            `;
        }
    },
    
    // Visitor counter with realistic animation
    initVisitorCounter() {
        const counter = document.querySelector('.visitor-counter');
        if (counter) {
            const today = new Date().toDateString();
            const storedDate = utils.storage.get('lastVisitDate');
            const storedCount = utils.storage.get('visitorCount', 1247); // Starting count
            
            let currentCount = storedCount;
            
            if (storedDate !== today) {
                currentCount += Math.floor(Math.random() * 50) + 20; // Add 20-70 daily visitors
                utils.storage.set('lastVisitDate', today);
                utils.storage.set('visitorCount', currentCount);
            }
            
            counter.textContent = `오늘 방문자 ${currentCount.toLocaleString()}명`;
        }
    },
    
    // Seasonal tips
    initSeasonalTips() {
        const tipsContainer = document.querySelector('.seasonal-tips');
        if (tipsContainer) {
            const month = new Date().getMonth();
            const seasonalTips = {
                spring: ['봄철 새싹 관찰하기', '봄꽃 축제 준비', '화분 갈이 시기'],
                summer: ['여름철 물주기 관리', '그늘진 곳 산책', '선인장 전시회'],
                autumn: ['가을 단풍 감상', '씨앗 수집하기', '겨울 준비'],
                winter: ['온실 식물 관리', '겨울철 실내 정원', '새해 계획']
            };
            
            let season = 'spring';
            if (month >= 2 && month <= 4) season = 'spring';
            else if (month >= 5 && month <= 7) season = 'summer';
            else if (month >= 8 && month <= 10) season = 'autumn';
            else season = 'winter';
            
            const tips = seasonalTips[season];
            tipsContainer.innerHTML = `
                <h3>이달의 정원 팁</h3>
                <ul>
                    ${tips.map(tip => `<li>${tip}</li>`).join('')}
                </ul>
            `;
        }
    },
    
    // Contact modal
    showContactModal() {
        const modal = document.createElement('div');
        modal.className = 'contact-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>문의하기</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="contact-methods">
                        <div class="contact-method">
                            <strong>전화문의</strong>
                            <p>02-123-4567</p>
                            <small>평일 9:00-18:00</small>
                        </div>
                        <div class="contact-method">
                            <strong>이메일</strong>
                            <p>info@botanicalgarden.com</p>
                            <small>24시간 접수 가능</small>
                        </div>
                        <div class="contact-method">
                            <strong>방문문의</strong>
                            <p>서울시 강남구 식물원로 123</p>
                            <small>매일 9:00-17:00</small>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            transition: opacity 0.3s ease;
        `;
        
        document.body.appendChild(modal);
        
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
        
        const closeModal = () => {
            modal.style.opacity = '0';
            setTimeout(() => {
                if (modal.parentNode) {
                    modal.parentNode.removeChild(modal);
                }
            }, 300);
        };
        
        modal.querySelector('.modal-close').addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
    },
    
    // Initialize all home page features
    initAll() {
        this.initQuickActions();
        this.initWeatherWidget();
        this.initVisitorCounter();
        this.initSeasonalTips();
        
        // Add styles for home page specific components
        const homeStyles = document.createElement('style');
        homeStyles.textContent = `
            /* Quick actions */
            .quick-actions {
                display: flex;
                gap: 16px;
                justify-content: center;
                margin: 40px 0;
                flex-wrap: wrap;
            }
            
            .quick-action-btn {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 8px;
                padding: 20px;
                background: white;
                border: 2px solid var(--border-color);
                border-radius: 12px;
                cursor: pointer;
                transition: all 0.3s ease;
                text-decoration: none;
                color: inherit;
                min-width: 120px;
            }
            
            .quick-action-btn:hover {
                border-color: var(--primary-color);
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            }
            
            .quick-action-icon {
                font-size: 24px;
            }
            
            .quick-action-text {
                font-size: 14px;
                font-weight: 500;
            }
            
            /* Weather widget */
            .weather-widget {
                background: linear-gradient(135deg, #74b9ff, #0984e3);
                color: white;
                padding: 20px;
                border-radius: 12px;
                text-align: center;
            }
            
            .weather-info {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 16px;
                margin-bottom: 12px;
            }
            
            .weather-icon {
                font-size: 32px;
            }
            
            .temperature {
                font-size: 24px;
                font-weight: bold;
            }
            
            .condition {
                font-size: 16px;
                opacity: 0.9;
            }
            
            .humidity {
                font-size: 14px;
                opacity: 0.8;
            }
            
            .garden-tip {
                opacity: 0.9;
                font-style: italic;
            }
            
            /* Visitor counter */
            .visitor-counter {
                background: var(--success-color);
                color: white;
                padding: 8px 16px;
                border-radius: 20px;
                font-size: 14px;
                display: inline-block;
                margin: 10px 0;
            }
            
            /* Seasonal tips */
            .seasonal-tips {
                background: var(--bg-light);
                padding: 24px;
                border-radius: 12px;
                margin: 24px 0;
            }
            
            .seasonal-tips h3 {
                color: var(--primary-color);
                margin-bottom: 16px;
            }
            
            .seasonal-tips ul {
                list-style: none;
                padding: 0;
            }
            
            .seasonal-tips li {
                padding: 8px 0;
                border-bottom: 1px solid var(--border-color);
            }
            
            .seasonal-tips li:last-child {
                border-bottom: none;
            }
            
            .seasonal-tips li::before {
                content: '🌿';
                margin-right: 8px;
            }
            
            /* Contact modal */
            .contact-modal .modal-content {
                background: white;
                border-radius: 12px;
                max-width: 500px;
                width: 90%;
                max-height: 80vh;
                overflow: hidden;
                box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            }
            
            .contact-modal .modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 20px 24px;
                border-bottom: 1px solid var(--border-color);
            }
            
            .contact-modal .modal-close {
                background: none;
                border: none;
                font-size: 24px;
                cursor: pointer;
                padding: 4px;
                border-radius: 4px;
            }
            
            .contact-modal .modal-close:hover {
                background: var(--bg-light);
            }
            
            .contact-modal .modal-body {
                padding: 24px;
            }
            
            .contact-methods {
                display: flex;
                flex-direction: column;
                gap: 20px;
            }
            
            .contact-method {
                padding: 16px;
                border: 1px solid var(--border-color);
                border-radius: 8px;
            }
            
            .contact-method strong {
                display: block;
                color: var(--primary-color);
                margin-bottom: 8px;
            }
            
            .contact-method p {
                margin: 4px 0;
                font-weight: 500;
            }
            
            .contact-method small {
                color: var(--text-light);
            }
            
            /* Responsive adjustments */
            @media (max-width: 768px) {
                .quick-actions {
                    gap: 12px;
                }
                
                .quick-action-btn {
                    min-width: 100px;
                    padding: 16px;
                }
                
                .weather-info {
                    flex-direction: column;
                    gap: 8px;
                }
            }
        `;
        document.head.appendChild(homeStyles);
    }
};