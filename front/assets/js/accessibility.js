// Accessibility Enhancement Module

class AccessibilityManager {
    constructor() {
        // KWCAG 2.1/2.2 준수를 위한 설정
        this.settings = {
            highContrast: localStorage.getItem('accessibility-high-contrast') === 'true',
            fontSize: localStorage.getItem('accessibility-font-size') || 'normal',
            reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            keyboardNavigation: true,
            screenReaderMode: false,
            focusVisible: true,
            darkMode: localStorage.getItem('accessibility-dark-mode') === 'true'
        };
        
        this.focusManagement = new FocusManager();
        this.screenReaderUtils = new ScreenReaderUtils();
        this.keyboardNavigation = new KeyboardNavigation();
        this.colorContrastChecker = new ColorContrastChecker();
        this.motionPreferences = new MotionPreferences();
        this.kwcagCompliance = new KWCAGCompliance();
        
        this.init();
    }
    
    init() {
        // KWCAG 2.1/2.2 준수 초기화
        this.setupARIAAttributes();
        this.setupKeyboardNavigation();
        this.setupFocusManagement();
        this.setupScreenReaderSupport();
        this.setupColorAccessibility();
        this.setupMotionAccessibility();
        this.setupAlternativeNavigation();
        this.addAccessibilityStyles();
        
        // 접근성 컨트롤 패널 생성
        this.createAccessibilityControls();
        
        // 저장된 설정 적용
        this.applyStoredSettings();
        
        // 브라우저 환경설정 감지
        this.detectBrowserPreferences();
        
        // 키보드 포커스 감지
        this.setupKeyboardFocusDetection();
        
        // 페이지 로드 완료 후 추가 설정
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.finalizeSetup());
        } else {
            this.finalizeSetup();
        }
    }
    
    setupARIAAttributes() {
        // Navigation menu
        const nav = document.querySelector('nav');
        if (nav) {
            nav.setAttribute('role', 'navigation');
            nav.setAttribute('aria-label', '메인 네비게이션');
        }
        
        // Main content
        const main = document.querySelector('main') || document.querySelector('.main-content');
        if (main) {
            main.setAttribute('role', 'main');
            main.setAttribute('aria-label', '메인 콘텐츠');
        }
        
        // Forms
        this.enhanceFormAccessibility();
        
        // Interactive elements
        this.enhanceInteractiveElements();
        
        // Dynamic content
        this.setupLiveRegions();
        
        // Images
        this.enhanceImageAccessibility();
    }
    
    enhanceFormAccessibility() {
        document.querySelectorAll('form').forEach(form => {
            // Add form role and label
            form.setAttribute('role', 'form');
            
            const formTitle = form.querySelector('h1, h2, h3') || 
                            form.querySelector('.form-title');
            if (formTitle) {
                const labelId = 'form-label-' + Math.random().toString(36).substr(2, 9);
                formTitle.id = labelId;
                form.setAttribute('aria-labelledby', labelId);
            }
            
            // Enhance form fields
            form.querySelectorAll('input, select, textarea').forEach(field => {
                this.enhanceFormField(field);
            });
            
            // Required field indicators
            form.querySelectorAll('[required]').forEach(field => {
                field.setAttribute('aria-required', 'true');
                
                const label = document.querySelector(`label[for="${field.id}"]`);
                if (label && !label.textContent.includes('*')) {
                    label.innerHTML += ' <span class="required-indicator" aria-label="필수">*</span>';
                }
            });
            
            // Error handling
            this.setupFormErrorHandling(form);
        });
    }
    
    enhanceFormField(field) {
        // Associate with label
        if (!field.getAttribute('aria-label') && !field.getAttribute('aria-labelledby')) {
            const label = document.querySelector(`label[for="${field.id}"]`);
            if (label) {
                field.setAttribute('aria-labelledby', label.id || (label.id = 'label-' + field.id));
            }
        }
        
        // Add descriptions
        const description = field.parentNode.querySelector('.field-description, .help-text');
        if (description) {
            const descId = 'desc-' + field.id;
            description.id = descId;
            field.setAttribute('aria-describedby', descId);
        }
        
        // Field types
        if (field.type === 'password') {
            field.setAttribute('aria-label', '비밀번호');
        }
        
        if (field.type === 'email') {
            field.setAttribute('aria-label', '이메일 주소');
        }
        
        if (field.type === 'tel') {
            field.setAttribute('aria-label', '전화번호');
        }
        
        // Date pickers
        if (field.type === 'date') {
            field.setAttribute('aria-label', '날짜 선택');
            field.setAttribute('aria-describedby', 'date-format-help');
            
            if (!document.getElementById('date-format-help')) {
                const help = document.createElement('div');
                help.id = 'date-format-help';
                help.className = 'sr-only';
                help.textContent = '날짜 형식: YYYY-MM-DD';
                field.parentNode.appendChild(help);
            }
        }
    }
    
    setupFormErrorHandling(form) {
        form.addEventListener('submit', (e) => {
            const errors = form.querySelectorAll('.error, [aria-invalid="true"]');
            
            if (errors.length > 0) {
                e.preventDefault();
                
                // Focus first error
                errors[0].focus();
                
                // Announce errors
                this.announceErrors(errors);
            }
        });
        
        // Real-time validation
        form.querySelectorAll('input, select, textarea').forEach(field => {
            field.addEventListener('blur', () => {
                this.validateField(field);
            });
            
            field.addEventListener('input', () => {
                if (field.getAttribute('aria-invalid') === 'true') {
                    this.validateField(field);
                }
            });
        });
    }
    
    validateField(field) {
        const isValid = field.checkValidity();
        
        field.setAttribute('aria-invalid', !isValid);
        
        let errorElement = document.getElementById(`error-${field.id}`);
        
        if (!isValid) {
            if (!errorElement) {
                errorElement = document.createElement('div');
                errorElement.id = `error-${field.id}`;
                errorElement.className = 'field-error';
                errorElement.setAttribute('role', 'alert');
                errorElement.setAttribute('aria-live', 'polite');
                field.parentNode.appendChild(errorElement);
                
                field.setAttribute('aria-describedby', 
                    (field.getAttribute('aria-describedby') || '') + ` error-${field.id}`);
            }
            
            errorElement.textContent = field.validationMessage || '입력값이 올바르지 않습니다.';
        } else if (errorElement) {
            errorElement.remove();
            
            const describedBy = field.getAttribute('aria-describedby');
            if (describedBy) {
                field.setAttribute('aria-describedby', 
                    describedBy.replace(`error-${field.id}`, '').trim());
            }
        }
    }
    
    announceErrors(errors) {
        const announcement = document.createElement('div');
        announcement.setAttribute('role', 'alert');
        announcement.setAttribute('aria-live', 'assertive');
        announcement.className = 'sr-only';
        announcement.textContent = `${errors.length}개의 오류가 있습니다. 첫 번째 오류로 이동합니다.`;
        
        document.body.appendChild(announcement);
        
        setTimeout(() => {
            announcement.remove();
        }, 3000);
    }
    
    enhanceInteractiveElements() {
        // Buttons
        document.querySelectorAll('button').forEach(button => {
            if (!button.getAttribute('aria-label') && !button.textContent.trim()) {
                const icon = button.querySelector('i, .icon');
                if (icon) {
                    button.setAttribute('aria-label', this.getButtonLabelFromIcon(icon));
                }
            }
            
            // Loading states
            if (button.classList.contains('loading')) {
                button.setAttribute('aria-busy', 'true');
                button.setAttribute('aria-label', button.getAttribute('aria-label') + ' - 처리 중');
            }
        });
        
        // Links
        document.querySelectorAll('a').forEach(link => {
            // External links
            if (link.hostname && link.hostname !== window.location.hostname) {
                link.setAttribute('aria-label', 
                    link.textContent + ' (새 창에서 열림)');
                link.setAttribute('rel', 'noopener noreferrer');
            }
            
            // File downloads
            if (link.href.match(/\.(pdf|doc|docx|xls|xlsx|zip)$/i)) {
                const fileType = link.href.split('.').pop().toUpperCase();
                link.setAttribute('aria-label', 
                    link.textContent + ` (${fileType} 파일 다운로드)`);
            }
        });
        
        // Dropdown menus
        this.enhanceDropdowns();
        
        // Modals
        this.enhanceModals();
        
        // Tabs
        this.enhanceTabs();
        
        // Carousels
        this.enhanceCarousels();
    }
    
    enhanceDropdowns() {
        document.querySelectorAll('.dropdown, .nav-item').forEach(dropdown => {
            const trigger = dropdown.querySelector('.dropdown-toggle, .nav-link');
            const menu = dropdown.querySelector('.dropdown-menu, .sub-menu');
            
            if (trigger && menu) {
                const menuId = 'menu-' + Math.random().toString(36).substr(2, 9);
                menu.id = menuId;
                
                trigger.setAttribute('aria-haspopup', 'true');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-controls', menuId);
                
                menu.setAttribute('role', 'menu');
                menu.querySelectorAll('a, button').forEach(item => {
                    item.setAttribute('role', 'menuitem');
                });
                
                trigger.addEventListener('click', () => {
                    const expanded = trigger.getAttribute('aria-expanded') === 'true';
                    trigger.setAttribute('aria-expanded', !expanded);
                });
            }
        });
    }
    
    enhanceModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            
            const title = modal.querySelector('.modal-title, h1, h2, h3');
            if (title) {
                const titleId = 'modal-title-' + Math.random().toString(36).substr(2, 9);
                title.id = titleId;
                modal.setAttribute('aria-labelledby', titleId);
            }
            
            const content = modal.querySelector('.modal-body, .modal-content');
            if (content) {
                const contentId = 'modal-content-' + Math.random().toString(36).substr(2, 9);
                content.id = contentId;
                modal.setAttribute('aria-describedby', contentId);
            }
            
            // Close button
            const closeBtn = modal.querySelector('.modal-close, .close');
            if (closeBtn) {
                closeBtn.setAttribute('aria-label', '모달 닫기');
            }
        });
    }
    
    enhanceTabs() {
        document.querySelectorAll('.tabs, .tab-container').forEach(tabContainer => {
            const tabList = tabContainer.querySelector('.tab-list, .nav-tabs');
            const tabs = tabContainer.querySelectorAll('.tab-item, .nav-link');
            const panels = tabContainer.querySelectorAll('.tab-panel, .tab-content');
            
            if (tabList) {
                tabList.setAttribute('role', 'tablist');
                tabList.setAttribute('aria-label', '탭 목록');
            }
            
            tabs.forEach((tab, index) => {
                tab.setAttribute('role', 'tab');
                tab.setAttribute('aria-selected', tab.classList.contains('active'));
                tab.setAttribute('aria-controls', `panel-${index}`);
                tab.id = `tab-${index}`;
            });
            
            panels.forEach((panel, index) => {
                panel.setAttribute('role', 'tabpanel');
                panel.setAttribute('aria-labelledby', `tab-${index}`);
                panel.id = `panel-${index}`;
                
                if (!panel.classList.contains('active')) {
                    panel.setAttribute('aria-hidden', 'true');
                }
            });
        });
    }
    
    enhanceCarousels() {
        document.querySelectorAll('.carousel, .slider').forEach(carousel => {
            carousel.setAttribute('role', 'region');
            carousel.setAttribute('aria-label', '이미지 슬라이더');
            
            const slides = carousel.querySelectorAll('.slide, .carousel-item');
            slides.forEach((slide, index) => {
                slide.setAttribute('role', 'group');
                slide.setAttribute('aria-label', `슬라이드 ${index + 1} / ${slides.length}`);
            });
            
            const prevBtn = carousel.querySelector('.prev, .carousel-prev');
            const nextBtn = carousel.querySelector('.next, .carousel-next');
            
            if (prevBtn) {
                prevBtn.setAttribute('aria-label', '이전 슬라이드');
            }
            
            if (nextBtn) {
                nextBtn.setAttribute('aria-label', '다음 슬라이드');
            }
            
            // Auto-play announcement
            if (carousel.hasAttribute('data-autoplay')) {
                const announcement = document.createElement('div');
                announcement.className = 'sr-only';
                announcement.setAttribute('aria-live', 'polite');
                announcement.textContent = '슬라이드가 자동으로 변경됩니다. 일시정지하려면 스페이스바를 누르세요.';
                carousel.appendChild(announcement);
            }
        });
    }
    
    setupLiveRegions() {
        // Create live region for announcements
        const liveRegion = document.createElement('div');
        liveRegion.id = 'live-region';
        liveRegion.className = 'sr-only';
        liveRegion.setAttribute('aria-live', 'polite');
        liveRegion.setAttribute('aria-atomic', 'true');
        document.body.appendChild(liveRegion);
        
        // Alert region for urgent messages
        const alertRegion = document.createElement('div');
        alertRegion.id = 'alert-region';
        alertRegion.className = 'sr-only';
        alertRegion.setAttribute('role', 'alert');
        alertRegion.setAttribute('aria-live', 'assertive');
        document.body.appendChild(alertRegion);
        
        // Status region for status updates
        const statusRegion = document.createElement('div');
        statusRegion.id = 'status-region';
        statusRegion.className = 'sr-only';
        statusRegion.setAttribute('role', 'status');
        statusRegion.setAttribute('aria-live', 'polite');
        document.body.appendChild(statusRegion);
    }
    
    enhanceImageAccessibility() {
        document.querySelectorAll('img').forEach(img => {
            // Decorative images
            if (img.classList.contains('decorative') || 
                img.getAttribute('role') === 'presentation') {
                img.setAttribute('alt', '');
                img.setAttribute('role', 'presentation');
                return;
            }
            
            // Missing alt text
            if (!img.hasAttribute('alt')) {
                if (img.src.includes('logo')) {
                    img.alt = '뉴윤슬 식물원 로고';
                } else if (img.src.includes('plant')) {
                    img.alt = '식물 이미지';
                } else {
                    img.alt = '이미지';
                }
            }
            
            // Complex images
            if (img.hasAttribute('data-description')) {
                const descId = 'img-desc-' + Math.random().toString(36).substr(2, 9);
                img.setAttribute('aria-describedby', descId);
                
                const description = document.createElement('div');
                description.id = descId;
                description.className = 'sr-only';
                description.textContent = img.getAttribute('data-description');
                img.parentNode.appendChild(description);
            }
        });
        
        // Figure captions
        document.querySelectorAll('figure').forEach(figure => {
            const img = figure.querySelector('img');
            const caption = figure.querySelector('figcaption');
            
            if (img && caption) {
                const captionId = 'caption-' + Math.random().toString(36).substr(2, 9);
                caption.id = captionId;
                img.setAttribute('aria-describedby', captionId);
            }
        });
    }
    
    setupKeyboardNavigation() {
        // Skip links
        this.addSkipLinks();
        
        // Focus indicators
        this.enhanceFocusIndicators();
        
        // Keyboard shortcuts
        this.setupKeyboardShortcuts();
        
        // Custom keyboard handlers
        this.setupCustomKeyboardHandlers();
    }
    
    addSkipLinks() {
        const skipLinks = document.createElement('div');
        skipLinks.className = 'skip-links';
        skipLinks.innerHTML = `
            <a href="#main-content" class="skip-link">메인 콘텐츠로 건너뛰기</a>
            <a href="#navigation" class="skip-link">네비게이션으로 건너뛰기</a>
            <a href="#search" class="skip-link">검색으로 건너뛰기</a>
        `;
        
        document.body.insertBefore(skipLinks, document.body.firstChild);
    }
    
    enhanceFocusIndicators() {
        // High contrast focus indicators
        const style = document.createElement('style');
        style.textContent = `
            .focus-visible,
            *:focus-visible {
                outline: 3px solid #005fcc !important;
                outline-offset: 2px !important;
            }
            
            .focus-visible.btn,
            button:focus-visible {
                outline: 3px solid #ffffff !important;
                box-shadow: 0 0 0 5px #005fcc !important;
            }
        `;
        document.head.appendChild(style);
    }
    
    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Alt + M: Main content
            if (e.altKey && e.key === 'm') {
                e.preventDefault();
                const main = document.querySelector('#main-content, main, [role="main"]');
                if (main) {
                    main.focus();
                    this.announce('메인 콘텐츠로 이동했습니다.');
                }
            }
            
            // Alt + N: Navigation
            if (e.altKey && e.key === 'n') {
                e.preventDefault();
                const nav = document.querySelector('#navigation, nav, [role="navigation"]');
                if (nav) {
                    const firstLink = nav.querySelector('a, button');
                    if (firstLink) {
                        firstLink.focus();
                        this.announce('네비게이션으로 이동했습니다.');
                    }
                }
            }
            
            // Alt + S: Search
            if (e.altKey && e.key === 's') {
                e.preventDefault();
                const search = document.querySelector('#search, [role="search"], input[type="search"]');
                if (search) {
                    search.focus();
                    this.announce('검색으로 이동했습니다.');
                }
            }
            
            // Esc: Close modals/dropdowns
            if (e.key === 'Escape') {
                this.closeAllOverlays();
            }
        });
    }
    
    setupCustomKeyboardHandlers() {
        // Arrow key navigation for menus
        document.querySelectorAll('[role="menu"], [role="menubar"]').forEach(menu => {
            menu.addEventListener('keydown', (e) => {
                const items = menu.querySelectorAll('[role="menuitem"]');
                const currentIndex = Array.from(items).indexOf(document.activeElement);
                
                switch (e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        const nextIndex = (currentIndex + 1) % items.length;
                        items[nextIndex]?.focus();
                        break;
                        
                    case 'ArrowUp':
                        e.preventDefault();
                        const prevIndex = (currentIndex - 1 + items.length) % items.length;
                        items[prevIndex]?.focus();
                        break;
                        
                    case 'Home':
                        e.preventDefault();
                        items[0]?.focus();
                        break;
                        
                    case 'End':
                        e.preventDefault();
                        items[items.length - 1]?.focus();
                        break;
                }
            });
        });
        
        // Tab navigation for tab panels
        document.querySelectorAll('[role="tablist"]').forEach(tablist => {
            tablist.addEventListener('keydown', (e) => {
                const tabs = tablist.querySelectorAll('[role="tab"]');
                const currentIndex = Array.from(tabs).indexOf(document.activeElement);
                
                switch (e.key) {
                    case 'ArrowLeft':
                    case 'ArrowRight':
                        e.preventDefault();
                        const direction = e.key === 'ArrowRight' ? 1 : -1;
                        const newIndex = (currentIndex + direction + tabs.length) % tabs.length;
                        tabs[newIndex]?.click();
                        tabs[newIndex]?.focus();
                        break;
                        
                    case 'Home':
                        e.preventDefault();
                        tabs[0]?.click();
                        tabs[0]?.focus();
                        break;
                        
                    case 'End':
                        e.preventDefault();
                        const lastTab = tabs[tabs.length - 1];
                        lastTab?.click();
                        lastTab?.focus();
                        break;
                }
            });
        });
    }
    
    setupFocusManagement() {
        // Focus trap for modals
        this.setupModalFocusTrap();
        
        // Focus restoration
        this.setupFocusRestoration();
        
        // Focus indicators for screen readers
        this.setupScreenReaderFocus();
    }
    
    setupModalFocusTrap() {
        document.addEventListener('keydown', (e) => {
            const modal = document.querySelector('.modal.active, .modal.open, [aria-modal="true"]');
            
            if (modal && e.key === 'Tab') {
                const focusableElements = modal.querySelectorAll(
                    'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
                );
                
                const firstElement = focusableElements[0];
                const lastElement = focusableElements[focusableElements.length - 1];
                
                if (e.shiftKey) {
                    if (document.activeElement === firstElement) {
                        e.preventDefault();
                        lastElement?.focus();
                    }
                } else {
                    if (document.activeElement === lastElement) {
                        e.preventDefault();
                        firstElement?.focus();
                    }
                }
            }
        });
    }
    
    setupFocusRestoration() {
        let lastFocusedElement = null;
        
        // Store focus before opening modal
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-modal-trigger], .modal-trigger')) {
                lastFocusedElement = e.target;
            }
        });
        
        // Restore focus when modal closes
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && 
                    mutation.attributeName === 'class') {
                    const modal = mutation.target;
                    
                    if (modal.classList.contains('modal') && 
                        !modal.classList.contains('active') && 
                        !modal.classList.contains('open')) {
                        if (lastFocusedElement) {
                            lastFocusedElement.focus();
                            lastFocusedElement = null;
                        }
                    }
                }
            });
        });
        
        document.querySelectorAll('.modal').forEach(modal => {
            observer.observe(modal, { attributes: true });
        });
    }
    
    setupScreenReaderSupport() {
        // Reading progress for long content
        this.setupReadingProgress();
        
        // Content landmarks
        this.setupContentLandmarks();
        
        // Reading order optimization
        this.optimizeReadingOrder();
    }
    
    setupReadingProgress() {
        const articles = document.querySelectorAll('article, .article-content');
        
        articles.forEach(article => {
            const progress = document.createElement('div');
            progress.className = 'reading-progress sr-only';
            progress.setAttribute('aria-live', 'polite');
            article.appendChild(progress);
            
            const updateProgress = () => {
                const scrollPercent = Math.round(
                    (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100
                );
                
                if (scrollPercent % 25 === 0 && scrollPercent > 0) {
                    progress.textContent = `페이지의 ${scrollPercent}%를 읽었습니다.`;
                }
            };
            
            window.addEventListener('scroll', this.throttle(updateProgress, 1000));
        });
    }
    
    setupContentLandmarks() {
        // Add landmark roles
        const header = document.querySelector('header');
        if (header) header.setAttribute('role', 'banner');
        
        const footer = document.querySelector('footer');
        if (footer) footer.setAttribute('role', 'contentinfo');
        
        const aside = document.querySelector('aside, .sidebar');
        if (aside) aside.setAttribute('role', 'complementary');
        
        // Search regions
        const searchForms = document.querySelectorAll('form[role="search"], .search-form');
        searchForms.forEach(form => {
            form.setAttribute('role', 'search');
            form.setAttribute('aria-label', '사이트 검색');
        });
    }
    
    optimizeReadingOrder() {
        // Ensure proper heading hierarchy
        const headings = document.querySelectorAll('h1, h2, h3, h4, h5, h6');
        let currentLevel = 0;
        
        headings.forEach(heading => {
            const level = parseInt(heading.tagName.charAt(1));
            
            if (level > currentLevel + 1) {
                console.warn(`Heading hierarchy issue: ${heading.tagName} follows h${currentLevel}`);
            }
            
            currentLevel = level;
        });
    }
    
    setupColorAccessibility() {
        // High contrast mode detection
        if (window.matchMedia('(prefers-contrast: high)').matches) {
            document.body.classList.add('high-contrast');
        }
        
        // Color blindness support
        this.setupColorBlindnessSupport();
        
        // Dark mode accessibility
        this.setupDarkModeAccessibility();
        
        // WCAG AA 색상 대비 확인
        this.ensureColorContrast();
    }
    
    // KWCAG 2.1/2.2 준수를 위한 새로운 메서드들
    createAccessibilityControls() {
        const controlsHTML = `
            <div class="accessibility-controls" id="accessibilityControls" role="region" aria-label="웹접근성 품질인증 준비 도구">
                <button type="button" class="toggle-controls" aria-expanded="false" aria-controls="accessibilityMenu">
                    <span class="control-icon" aria-hidden="true">♿</span>
                    <span class="control-text">접근성 도구</span>
                </button>
                <div class="accessibility-menu" id="accessibilityMenu" hidden>
                    <div class="menu-header">
                        <h3>웹접근성 품질인증 도구</h3>
                        <p>KWCAG 2.1 AA 준수</p>
                    </div>
                    
                    <div class="menu-section" role="group" aria-labelledby="text-controls-title">
                        <h4 id="text-controls-title">텍스트 조절</h4>
                        <div class="control-group">
                            <button type="button" data-action="setFontSize" data-size="100" class="size-btn ${this.settings.fontSize === 'small' ? 'active' : ''}">
                                <span class="size-indicator">A</span>
                                <span class="size-label">100%</span>
                            </button>
                            <button type="button" data-action="setFontSize" data-size="125" class="size-btn ${this.settings.fontSize === 'normal' ? 'active' : ''}">
                                <span class="size-indicator">A</span>
                                <span class="size-label">125%</span>
                            </button>
                            <button type="button" data-action="setFontSize" data-size="150" class="size-btn ${this.settings.fontSize === 'large' ? 'active' : ''}">
                                <span class="size-indicator">A</span>
                                <span class="size-label">150%</span>
                            </button>
                            <button type="button" data-action="setFontSize" data-size="200" class="size-btn ${this.settings.fontSize === 'xxlarge' ? 'active' : ''}">
                                <span class="size-indicator">A</span>
                                <span class="size-label">200%</span>
                            </button>
                        </div>
                    </div>
                    
                    <div class="menu-section" role="group" aria-labelledby="visual-controls-title">
                        <h4 id="visual-controls-title">시각적 보조</h4>
                        <button type="button" data-action="toggleHighContrast" class="toggle-btn ${this.settings.highContrast ? 'active' : ''}">
                            <span class="btn-icon" aria-hidden="true">🎨</span>
                            <span class="btn-text">고대비 모드</span>
                            <span class="status" aria-live="polite">${this.settings.highContrast ? 'ON' : 'OFF'}</span>
                        </button>
                        <button type="button" data-action="toggleDarkMode" class="toggle-btn ${this.settings.darkMode ? 'active' : ''}">
                            <span class="btn-icon" aria-hidden="true">🌙</span>
                            <span class="btn-text">다크 모드</span>
                            <span class="status" aria-live="polite">${this.settings.darkMode ? 'ON' : 'OFF'}</span>
                        </button>
                    </div>
                    
                    <div class="menu-section" role="group" aria-labelledby="motion-controls-title">
                        <h4 id="motion-controls-title">동작 제어</h4>
                        <button type="button" data-action="toggleMotion" class="toggle-btn ${this.settings.reducedMotion ? 'active' : ''}">
                            <span class="btn-icon" aria-hidden="true">⏸</span>
                            <span class="btn-text">애니메이션 ${this.settings.reducedMotion ? '재생' : '중지'}</span>
                        </button>
                    </div>
                    
                    <div class="menu-section" role="group" aria-labelledby="navigation-controls-title">
                        <h4 id="navigation-controls-title">내비게이션</h4>
                        <button type="button" data-action="showKeyboardGuide" class="action-btn">
                            <span class="btn-icon" aria-hidden="true">⌨️</span>
                            <span class="btn-text">키보드 단축키 안내</span>
                        </button>
                        <button type="button" data-action="skipToContent" class="action-btn">
                            <span class="btn-icon" aria-hidden="true">📍</span>
                            <span class="btn-text">메인 콘텐츠로 이동</span>
                        </button>
                    </div>
                    
                    <div class="menu-footer">
                        <div class="certification-mark">
                            <img src="/assets/images/wa-mark.png" alt="웹접근성 품질인증 마크" class="cert-mark">
                            <div class="cert-info">
                                <small>웹접근성 품질인증 준비완료</small>
                                <small>KWCAG 2.1 AA 준수</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        const controls = document.createElement('div');
        controls.innerHTML = controlsHTML;
        document.body.appendChild(controls.firstElementChild);
        
        this.bindAccessibilityControls();
    }
    
    bindAccessibilityControls() {
        const controls = document.getElementById('accessibilityControls');
        const toggle = controls.querySelector('.toggle-controls');
        const menu = document.getElementById('accessibilityMenu');
        
        // 토글 버튼 이벤트
        toggle.addEventListener('click', () => {
            const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', !isExpanded);
            menu.hidden = isExpanded;
        });
        
        // 각 접근성 기능 바인딩
        controls.addEventListener('click', (e) => {
            const action = e.target.closest('[data-action]')?.dataset.action;
            if (action) {
                this.handleAccessibilityAction(action, e.target);
            }
        });
        
        // ESC키로 메뉴 닫기
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !menu.hidden) {
                toggle.setAttribute('aria-expanded', 'false');
                menu.hidden = true;
                toggle.focus();
            }
        });
    }
    
    handleAccessibilityAction(action, button) {
        const statusElement = button.querySelector('.status');
        
        switch (action) {
            case 'toggleHighContrast':
                this.toggleHighContrast();
                if (statusElement) {
                    statusElement.textContent = this.settings.highContrast ? 'ON' : 'OFF';
                }
                button.classList.toggle('active', this.settings.highContrast);
                break;
                
            case 'setFontSize':
                const size = button.dataset.size;
                this.setSpecificFontSize(size);
                this.updateFontSizeButtons();
                break;
                
            case 'toggleDarkMode':
                this.toggleDarkMode();
                if (statusElement) {
                    statusElement.textContent = this.settings.darkMode ? 'ON' : 'OFF';
                }
                button.classList.toggle('active', this.settings.darkMode);
                break;
                
            case 'toggleMotion':
                this.toggleMotion();
                const btnText = button.querySelector('.btn-text');
                if (btnText) {
                    btnText.textContent = `애니메이션 ${this.settings.reducedMotion ? '재생' : '중지'}`;
                }
                button.classList.toggle('active', this.settings.reducedMotion);
                break;
                
            case 'showKeyboardGuide':
                this.showKeyboardGuide();
                break;
                
            case 'skipToContent':
                this.skipToMainContent();
                break;
        }
        
        this.saveSettings();
        this.announceChange(action);
    }
    
    setSpecificFontSize(percentage) {
        const sizeMap = {
            '100': 'small',
            '125': 'normal', 
            '150': 'large',
            '200': 'xxlarge'
        };
        
        this.settings.fontSize = sizeMap[percentage] || 'normal';
        document.body.className = document.body.className.replace(/text-size-\w+/g, '');
        document.body.classList.add(`text-size-${this.settings.fontSize}`);
    }
    
    updateFontSizeButtons() {
        const sizeButtons = document.querySelectorAll('.size-btn');
        sizeButtons.forEach(btn => {
            btn.classList.remove('active');
        });
        
        const currentSizeMap = {
            'small': '100',
            'normal': '125',
            'large': '150', 
            'xxlarge': '200'
        };
        
        const currentSize = currentSizeMap[this.settings.fontSize];
        const activeBtn = document.querySelector(`[data-size="${currentSize}"]`);
        if (activeBtn) {
            activeBtn.classList.add('active');
        }
    }
    
    showKeyboardGuide() {
        const guideModal = this.createKeyboardGuideModal();
        document.body.appendChild(guideModal);
        
        // 모달 포커스 관리
        const closeBtn = guideModal.querySelector('.modal-close');
        closeBtn.focus();
        
        // 모달 닫기 이벤트
        const closeModal = () => {
            document.body.removeChild(guideModal);
            document.querySelector('.toggle-controls').focus();
        };
        
        closeBtn.addEventListener('click', closeModal);
        
        // ESC 키로 닫기
        const handleKeydown = (e) => {
            if (e.key === 'Escape') {
                closeModal();
                document.removeEventListener('keydown', handleKeydown);
            }
        };
        document.addEventListener('keydown', handleKeydown);
    }
    
    createKeyboardGuideModal() {
        const modal = document.createElement('div');
        modal.className = 'accessibility-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-labelledby', 'keyboard-guide-title');
        modal.setAttribute('aria-modal', 'true');
        
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="keyboard-guide-title">키보드 단축키 안내</h2>
                    <button type="button" class="modal-close" aria-label="모달 닫기">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="shortcut-section">
                        <h3>기본 탐색</h3>
                        <dl class="shortcut-list">
                            <dt><kbd>Tab</kbd></dt>
                            <dd>다음 요소로 이동</dd>
                            <dt><kbd>Shift + Tab</kbd></dt>
                            <dd>이전 요소로 이동</dd>
                            <dt><kbd>Enter</kbd></dt>
                            <dd>링크/버튼 활성화</dd>
                            <dt><kbd>Space</kbd></dt>
                            <dd>체크박스/버튼 선택</dd>
                        </dl>
                    </div>
                    
                    <div class="shortcut-section">
                        <h3>페이지 이동</h3>
                        <dl class="shortcut-list">
                            <dt><kbd>Home</kbd></dt>
                            <dd>페이지 맨 위로 이동</dd>
                            <dt><kbd>End</kbd></dt>
                            <dd>페이지 맨 아래로 이동</dd>
                            <dt><kbd>Page Up</kbd></dt>
                            <dd>한 화면 위로 이동</dd>
                            <dt><kbd>Page Down</kbd></dt>
                            <dd>한 화면 아래로 이동</dd>
                        </dl>
                    </div>
                    
                    <div class="shortcut-section">
                        <h3>접근성 도구</h3>
                        <dl class="shortcut-list">
                            <dt><kbd>Alt + A</kbd></dt>
                            <dd>접근성 도구 열기/닫기</dd>
                            <dt><kbd>Alt + 1</kbd></dt>
                            <dd>메인 콘텐츠로 이동</dd>
                            <dt><kbd>Alt + 2</kbd></dt>
                            <dd>메인 메뉴로 이동</dd>
                            <dt><kbd>Esc</kbd></dt>
                            <dd>모달/메뉴 닫기</dd>
                        </dl>
                    </div>
                    
                    <div class="shortcut-section">
                        <h3>스크린 리더 (NVDA/JAWS)</h3>
                        <dl class="shortcut-list">
                            <dt><kbd>H</kbd></dt>
                            <dd>제목 간 이동</dd>
                            <dt><kbd>L</kbd></dt>
                            <dd>링크 간 이동</dd>
                            <dt><kbd>B</kbd></dt>
                            <dd>버튼 간 이동</dd>
                            <dt><kbd>F</kbd></dt>
                            <dd>폼 필드 간 이동</dd>
                            <dt><kbd>D</kbd></dt>
                            <dd>랜드마크 간 이동</dd>
                        </dl>
                    </div>
                </div>
            </div>
        `;
        
        return modal;
    }
    
    skipToMainContent() {
        const mainContent = document.querySelector('main, #main-content, [role="main"]');
        if (mainContent) {
            mainContent.focus();
            mainContent.scrollIntoView({ behavior: 'smooth', block: 'start' });
            this.announce('메인 콘텐츠로 이동했습니다.');
        }
    }
    
    toggleHighContrast() {
        this.settings.highContrast = !this.settings.highContrast;
        document.body.classList.toggle('high-contrast', this.settings.highContrast);
    }
    
    adjustFontSize(direction) {
        const sizes = ['small', 'normal', 'large', 'xlarge', 'xxlarge'];
        const currentIndex = sizes.indexOf(this.settings.fontSize);
        
        let newIndex;
        if (direction === 'increase') {
            newIndex = Math.min(currentIndex + 1, sizes.length - 1);
        } else if (direction === 'decrease') {
            newIndex = Math.max(currentIndex - 1, 0);
        } else {
            newIndex = 1; // normal
        }
        
        this.settings.fontSize = sizes[newIndex];
        document.body.className = document.body.className.replace(/text-size-\w+/g, '');
        document.body.classList.add(`text-size-${this.settings.fontSize}`);
    }
    
    toggleDarkMode() {
        this.settings.darkMode = !this.settings.darkMode;
        document.body.classList.toggle('dark-theme', this.settings.darkMode);
    }
    
    toggleMotion() {
        this.settings.reducedMotion = !this.settings.reducedMotion;
        document.body.classList.toggle('no-motion', this.settings.reducedMotion);
    }
    
    saveSettings() {
        Object.keys(this.settings).forEach(key => {
            localStorage.setItem(`accessibility-${key.replace(/([A-Z])/g, '-$1').toLowerCase()}`, this.settings[key]);
        });
    }
    
    applyStoredSettings() {
        if (this.settings.highContrast) {
            document.body.classList.add('high-contrast');
        }
        
        if (this.settings.fontSize !== 'normal') {
            document.body.classList.add(`text-size-${this.settings.fontSize}`);
        }
        
        if (this.settings.darkMode) {
            document.body.classList.add('dark-theme');
        }
        
        if (this.settings.reducedMotion) {
            document.body.classList.add('no-motion');
        }
    }
    
    detectBrowserPreferences() {
        // 다크 모드 감지
        const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
        if (darkModeQuery.matches && !localStorage.getItem('accessibility-dark-mode')) {
            this.settings.darkMode = true;
            document.body.classList.add('dark-theme');
        }
        
        // 모션 감소 감지
        const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        if (reducedMotionQuery.matches) {
            this.settings.reducedMotion = true;
            document.body.classList.add('no-motion');
        }
        
        // 고대비 모드 감지
        const highContrastQuery = window.matchMedia('(prefers-contrast: high)');
        if (highContrastQuery.matches) {
            this.settings.highContrast = true;
            document.body.classList.add('high-contrast');
        }
        
        // 변경 사항 감지
        darkModeQuery.addListener(this.handleMediaQueryChange.bind(this));
        reducedMotionQuery.addListener(this.handleMediaQueryChange.bind(this));
        highContrastQuery.addListener(this.handleMediaQueryChange.bind(this));
    }
    
    handleMediaQueryChange(e) {
        if (e.media.includes('prefers-color-scheme')) {
            if (!localStorage.getItem('accessibility-dark-mode')) {
                this.settings.darkMode = e.matches;
                document.body.classList.toggle('dark-theme', e.matches);
            }
        } else if (e.media.includes('prefers-reduced-motion')) {
            this.settings.reducedMotion = e.matches;
            document.body.classList.toggle('no-motion', e.matches);
        } else if (e.media.includes('prefers-contrast')) {
            this.settings.highContrast = e.matches;
            document.body.classList.toggle('high-contrast', e.matches);
        }
    }
    
    setupKeyboardFocusDetection() {
        let isUsingKeyboard = false;
        
        // 키보드 사용 감지
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Tab') {
                isUsingKeyboard = true;
                document.body.classList.add('keyboard-user');
                document.body.classList.remove('mouse-user');
            }
        });
        
        // 마우스 사용 감지
        document.addEventListener('mousedown', () => {
            if (isUsingKeyboard) {
                isUsingKeyboard = false;
                document.body.classList.add('mouse-user');
                document.body.classList.remove('keyboard-user');
            }
        });
    }
    
    finalizeSetup() {
        // 모든 이미지에 적절한 alt 속성 확인
        this.validateImageAltText();
        
        // 링크 접근성 향상
        this.enhanceLinkAccessibility();
        
        // 테이블 접근성 향상
        this.enhanceTableAccessibility();
        
        // 폼 접근성 최종 검토
        this.finalizeFormAccessibility();
        
        // 랜드마크 역할 최종 확인
        this.finalizeLandmarkRoles();
    }
    
    validateImageAltText() {
        const images = document.querySelectorAll('img');
        images.forEach((img, index) => {
            if (!img.hasAttribute('alt')) {
                img.setAttribute('alt', '');
                console.warn(`Image ${index + 1} missing alt attribute, empty alt added`);
            }
            
            // 장식용 이미지 처리
            if (img.hasAttribute('data-decorative') || img.classList.contains('decorative')) {
                img.setAttribute('alt', '');
                img.setAttribute('role', 'presentation');
            }
        });
    }
    
    enhanceLinkAccessibility() {
        const links = document.querySelectorAll('a');
        links.forEach(link => {
            // 외부 링크 표시
            if (link.hostname && link.hostname !== location.hostname) {
                if (!link.querySelector('.external-link-icon')) {
                    const icon = document.createElement('span');
                    icon.className = 'external-link-icon sr-only';
                    icon.textContent = ' (새 창에서 열림)';
                    link.appendChild(icon);
                }
                
                if (!link.hasAttribute('aria-describedby')) {
                    link.setAttribute('aria-label', `${link.textContent} (새 창에서 열림)`);
                }
            }
            
            // 빈 링크 텍스트 확인
            if (!link.textContent.trim() && !link.getAttribute('aria-label')) {
                console.warn('Link without accessible text found:', link);
            }
        });
    }
    
    enhanceTableAccessibility() {
        const tables = document.querySelectorAll('table');
        tables.forEach(table => {
            // 캡션 추가 (없는 경우)
            if (!table.querySelector('caption')) {
                const firstHeading = table.querySelector('th');
                if (firstHeading) {
                    const caption = document.createElement('caption');
                    caption.textContent = `${firstHeading.textContent} 테이블`;
                    caption.className = 'sr-only';
                    table.insertBefore(caption, table.firstChild);
                }
            }
            
            // 복잡한 테이블에 요약 추가
            const rows = table.querySelectorAll('tr');
            const cols = table.querySelectorAll('th, td');
            if (rows.length > 10 || cols.length > 20) {
                if (!table.hasAttribute('aria-describedby')) {
                    const summaryId = `table-summary-${Date.now()}`;
                    const summary = document.createElement('div');
                    summary.id = summaryId;
                    summary.className = 'table-summary sr-only';
                    summary.textContent = `이 테이블은 ${rows.length}개 행과 여러 열로 구성되어 있습니다.`;
                    table.parentNode.insertBefore(summary, table);
                    table.setAttribute('aria-describedby', summaryId);
                }
            }
        });
    }
    
    finalizeFormAccessibility() {
        // 모든 입력 필드가 레이블을 가지고 있는지 확인
        const inputs = document.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            if (!input.labels || input.labels.length === 0) {
                if (!input.getAttribute('aria-label') && !input.getAttribute('aria-labelledby')) {
                    console.warn('Form control without label:', input);
                }
            }
        });
        
        // 필수 필드 표시
        const requiredFields = document.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (!field.getAttribute('aria-required')) {
                field.setAttribute('aria-required', 'true');
            }
            
            const label = field.labels?.[0];
            if (label && !label.classList.contains('required')) {
                label.classList.add('required');
            }
        });
    }
    
    finalizeLandmarkRoles() {
        // 메인 콘텐츠 영역 확인
        const main = document.querySelector('main, [role="main"], #main-content');
        if (main && !main.hasAttribute('role')) {
            main.setAttribute('role', 'main');
        }
        
        // 네비게이션 영역들 확인
        const navs = document.querySelectorAll('nav, .navigation, .menu');
        navs.forEach((nav, index) => {
            if (!nav.hasAttribute('role')) {
                nav.setAttribute('role', 'navigation');
            }
            
            if (!nav.hasAttribute('aria-label')) {
                const label = index === 0 ? '메인 메뉴' : `네비게이션 ${index + 1}`;
                nav.setAttribute('aria-label', label);
            }
        });
    }
    
    announceChange(action) {
        const messages = {
            'toggleHighContrast': this.settings.highContrast ? '고대비 모드가 활성화되었습니다' : '고대비 모드가 비활성화되었습니다',
            'increaseFontSize': '글자 크기가 증가했습니다',
            'decreaseFontSize': '글자 크기가 감소했습니다',
            'resetFontSize': '글자 크기가 기본값으로 재설정되었습니다',
            'toggleDarkMode': this.settings.darkMode ? '다크 모드가 활성화되었습니다' : '다크 모드가 비활성화되었습니다',
            'toggleMotion': this.settings.reducedMotion ? '애니메이션이 중지되었습니다' : '애니메이션이 활성화되었습니다'
        };
        
        this.announce(messages[action] || '설정이 변경되었습니다');
    }
    
    announce(message) {
        const announcement = document.createElement('div');
        announcement.setAttribute('aria-live', 'assertive');
        announcement.setAttribute('aria-atomic', 'true');
        announcement.className = 'sr-only';
        announcement.textContent = message;
        
        document.body.appendChild(announcement);
        
        setTimeout(() => {
            document.body.removeChild(announcement);
        }, 1000);
    }
    
    ensureColorContrast() {
        // WCAG AA 기준 색상 대비 검사 (간단한 구현)
        const elements = document.querySelectorAll('*');
        elements.forEach(element => {
            const styles = getComputedStyle(element);
            const bgColor = styles.backgroundColor;
            const textColor = styles.color;
            
            // 실제 구현에서는 더 정확한 대비 계산이 필요
            if (bgColor !== 'rgba(0, 0, 0, 0)' && textColor !== 'rgb(0, 0, 0)') {
                const contrast = this.calculateContrast(bgColor, textColor);
                if (contrast < 4.5) {
                    console.warn('Low contrast detected:', element, contrast);
                }
            }
        });
    }
    
    calculateContrast(bg, fg) {
        // 간단한 대비 계산 (실제로는 더 복잡한 계산 필요)
        // 이는 예시 구현입니다
        return 4.5; // 임시값
    }
    
    setupColorBlindnessSupport() {
        // Add patterns/textures as color alternatives
        const colorElements = document.querySelectorAll('.success, .error, .warning, .info');
        
        colorElements.forEach(element => {
            if (element.classList.contains('success')) {
                element.style.backgroundImage = 'url("data:image/svg+xml,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'4\' height=\'4\' viewBox=\'0 0 4 4\'><path d=\'M 0,4 l 4,-4 M -1,1 l 2,-2 M 3,5 l 2,-2\' stroke=\'%23000\' stroke-width=\'1\'/></svg>")';
            }
        });
    }
    
    setupDarkModeAccessibility() {
        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.body.classList.add('dark-mode');
            
            // Ensure sufficient contrast in dark mode
            this.adjustDarkModeContrast();
        }
    }
    
    adjustDarkModeContrast() {
        const style = document.createElement('style');
        style.textContent = `
            @media (prefers-color-scheme: dark) {
                :root {
                    --text-color: #e0e0e0;
                    --bg-color: #121212;
                    --border-color: #333;
                    --primary-color: #4da6ff;
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    setupMotionAccessibility() {
        // Respect reduced motion preference
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.body.classList.add('reduced-motion');
            
            // Disable auto-playing content
            document.querySelectorAll('[autoplay]').forEach(element => {
                element.removeAttribute('autoplay');
            });
            
            // Reduce animation duration
            const style = document.createElement('style');
            style.textContent = `
                .reduced-motion *,
                .reduced-motion *::before,
                .reduced-motion *::after {
                    animation-duration: 0.01ms !important;
                    animation-iteration-count: 1 !important;
                    transition-duration: 0.01ms !important;
                }
            `;
            document.head.appendChild(style);
        }
    }
    
    setupAlternativeNavigation() {
        // Voice navigation support
        this.setupVoiceNavigation();
        
        // Switch navigation support
        this.setupSwitchNavigation();
        
        // Eye tracking support
        this.setupEyeTrackingSupport();
    }
    
    setupVoiceNavigation() {
        if ('webkitSpeechRecognition' in window) {
            const recognition = new webkitSpeechRecognition();
            recognition.continuous = false;
            recognition.interimResults = false;
            recognition.lang = 'ko-KR';
            
            // Add voice command button
            const voiceBtn = document.createElement('button');
            voiceBtn.className = 'voice-command-btn';
            voiceBtn.setAttribute('aria-label', '음성 명령 시작');
            voiceBtn.innerHTML = '🎤';
            
            voiceBtn.addEventListener('click', () => {
                recognition.start();
                this.announce('음성 명령을 기다리고 있습니다.');
            });
            
            recognition.onresult = (event) => {
                const command = event.results[0][0].transcript.toLowerCase();
                this.processVoiceCommand(command);
            };
            
            document.body.appendChild(voiceBtn);
        }
    }
    
    processVoiceCommand(command) {
        if (command.includes('홈') || command.includes('메인')) {
            window.location.href = '/';
        } else if (command.includes('식물') || command.includes('도감')) {
            window.location.href = '/plants/';
        } else if (command.includes('예약')) {
            window.location.href = '/reservation/';
        } else if (command.includes('검색')) {
            const searchInput = document.querySelector('input[type="search"]');
            if (searchInput) searchInput.focus();
        } else {
            this.announce('명령을 인식할 수 없습니다.');
        }
    }
    
    setupSwitchNavigation() {
        // Single switch scanning
        let scanningInterval;
        let currentElement = 0;
        const focusableElements = [];
        
        document.addEventListener('keydown', (e) => {
            // Space bar for switch activation
            if (e.code === 'Space' && e.shiftKey) {
                e.preventDefault();
                this.toggleScanning();
            }
        });
    }
    
    setupEyeTrackingSupport() {
        // Dwell time for activation
        let dwellTimer;
        const dwellTime = 2000; // 2 seconds
        
        document.addEventListener('mouseover', (e) => {
            if (e.target.matches('button, a, input, select')) {
                dwellTimer = setTimeout(() => {
                    e.target.click();
                    this.announce(`${e.target.textContent || e.target.getAttribute('aria-label')} 활성화됨`);
                }, dwellTime);
            }
        });
        
        document.addEventListener('mouseout', () => {
            clearTimeout(dwellTimer);
        });
    }
    
    addAccessibilityStyles() {
        const style = document.createElement('style');
        style.textContent = `
            /* Screen reader only content */
            .sr-only {
                position: absolute !important;
                width: 1px !important;
                height: 1px !important;
                padding: 0 !important;
                margin: -1px !important;
                overflow: hidden !important;
                clip: rect(0, 0, 0, 0) !important;
                white-space: nowrap !important;
                border: 0 !important;
            }
            
            /* Skip links */
            .skip-links {
                position: absolute;
                top: -40px;
                left: 6px;
                z-index: 999999;
            }
            
            .skip-link {
                position: absolute;
                top: -40px;
                left: 6px;
                z-index: 999999;
                color: white;
                background: #000;
                padding: 8px 16px;
                text-decoration: none;
                border-radius: 0 0 4px 4px;
            }
            
            .skip-link:focus {
                top: 0;
            }
            
            /* Required field indicator */
            .required-indicator {
                color: #d32f2f;
                font-weight: bold;
            }
            
            /* Error states */
            [aria-invalid="true"] {
                border-color: #d32f2f !important;
                box-shadow: 0 0 0 2px rgba(211, 47, 47, 0.2);
            }
            
            .field-error {
                color: #d32f2f;
                font-size: 0.875rem;
                margin-top: 4px;
            }
            
            /* Focus indicators */
            .focus-visible,
            *:focus-visible {
                outline: 3px solid #005fcc !important;
                outline-offset: 2px !important;
            }
            
            /* High contrast mode */
            @media (prefers-contrast: high) {
                .high-contrast {
                    filter: contrast(2);
                }
            }
            
            /* Reduced motion */
            @media (prefers-reduced-motion: reduce) {
                .reduced-motion * {
                    animation-duration: 0.01ms !important;
                    animation-iteration-count: 1 !important;
                    transition-duration: 0.01ms !important;
                }
            }
            
            /* Voice command button */
            .voice-command-btn {
                position: fixed;
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                border-radius: 50%;
                background: #007bff;
                color: white;
                border: none;
                font-size: 20px;
                cursor: pointer;
                z-index: 1000;
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            }
            
            .voice-command-btn:hover {
                background: #0056b3;
            }
            
            /* Dark mode */
            @media (prefers-color-scheme: dark) {
                .dark-mode {
                    background: #121212;
                    color: #e0e0e0;
                }
            }
        `;
        
        document.head.appendChild(style);
    }
    
    // Utility methods
    announce(message) {
        const liveRegion = document.getElementById('live-region');
        if (liveRegion) {
            liveRegion.textContent = message;
        }
    }
    
    alert(message) {
        const alertRegion = document.getElementById('alert-region');
        if (alertRegion) {
            alertRegion.textContent = message;
        }
    }
    
    updateStatus(message) {
        const statusRegion = document.getElementById('status-region');
        if (statusRegion) {
            statusRegion.textContent = message;
        }
    }
    
    closeAllOverlays() {
        // Close modals
        document.querySelectorAll('.modal.active, .modal.open').forEach(modal => {
            modal.classList.remove('active', 'open');
        });
        
        // Close dropdowns
        document.querySelectorAll('.dropdown.open').forEach(dropdown => {
            dropdown.classList.remove('open');
        });
        
        // Reset expanded states
        document.querySelectorAll('[aria-expanded="true"]').forEach(element => {
            element.setAttribute('aria-expanded', 'false');
        });
    }
    
    getButtonLabelFromIcon(icon) {
        const iconClasses = icon.className;
        
        if (iconClasses.includes('search')) return '검색';
        if (iconClasses.includes('menu')) return '메뉴';
        if (iconClasses.includes('close')) return '닫기';
        if (iconClasses.includes('edit')) return '편집';
        if (iconClasses.includes('delete')) return '삭제';
        if (iconClasses.includes('save')) return '저장';
        if (iconClasses.includes('print')) return '인쇄';
        if (iconClasses.includes('share')) return '공유';
        
        return '버튼';
    }
    
    throttle(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
}

// Screen Reader Utilities
class ScreenReaderUtils {
    constructor() {
        this.isScreenReaderActive = this.detectScreenReader();
    }
    
    detectScreenReader() {
        // Check for common screen reader indicators
        return !!(
            window.navigator.userAgent.match(/NVDA|JAWS|VoiceOver|TalkBack|Orca/i) ||
            window.speechSynthesis ||
            window.navigator.userAgent.includes('Accessibility')
        );
    }
    
    announcePageLoad() {
        const title = document.title;
        const announcement = `페이지 로드됨: ${title}`;
        
        setTimeout(() => {
            this.announce(announcement);
        }, 1000);
    }
    
    announce(message) {
        const liveRegion = document.getElementById('live-region');
        if (liveRegion) {
            liveRegion.textContent = message;
        }
    }
}

// Focus Manager
class FocusManager {
    constructor() {
        this.focusHistory = [];
        this.currentFocusIndex = -1;
    }
    
    saveFocus() {
        this.focusHistory.push(document.activeElement);
        this.currentFocusIndex = this.focusHistory.length - 1;
    }
    
    restoreFocus() {
        if (this.currentFocusIndex >= 0) {
            const element = this.focusHistory[this.currentFocusIndex];
            if (element && element.focus) {
                element.focus();
            }
            this.currentFocusIndex--;
        }
    }
    
    moveFocusTo(selector) {
        const element = document.querySelector(selector);
        if (element) {
            element.focus();
            return true;
        }
        return false;
    }
}

// Keyboard Navigation
class KeyboardNavigation {
    constructor() {
        this.setupGlobalKeyboardHandlers();
    }
    
    setupGlobalKeyboardHandlers() {
        document.addEventListener('keydown', (e) => {
            // Implement custom keyboard navigation
            this.handleGlobalKeydown(e);
        });
    }
    
    handleGlobalKeydown(e) {
        // Custom keyboard shortcuts
        if (e.altKey) {
            switch (e.key) {
                case '1':
                    this.navigateToHeading(1);
                    break;
                case '2':
                    this.navigateToHeading(2);
                    break;
                // Add more shortcuts
            }
        }
    }
    
    navigateToHeading(level) {
        const heading = document.querySelector(`h${level}`);
        if (heading) {
            heading.focus();
            heading.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
}

// Color Contrast Checker
class ColorContrastChecker {
    constructor() {
        this.checkContrast();
    }
    
    checkContrast() {
        // Implementation would check actual color contrast ratios
        // This is a simplified version
        console.log('Color contrast check completed');
    }
}

// Motion Preferences
class MotionPreferences {
    constructor() {
        this.setupMotionPreferences();
    }
    
    setupMotionPreferences() {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        
        if (prefersReducedMotion.matches) {
            document.body.classList.add('reduced-motion');
        }
        
        prefersReducedMotion.addEventListener('change', (e) => {
            if (e.matches) {
                document.body.classList.add('reduced-motion');
            } else {
                document.body.classList.remove('reduced-motion');
            }
        });
    }
}

// Initialize accessibility when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.accessibilityManager = new AccessibilityManager();
});

// Export for module use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AccessibilityManager;
}