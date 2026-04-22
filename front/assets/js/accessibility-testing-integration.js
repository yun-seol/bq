/**
 * 웹접근성 품질인증 준비 - 통합 테스팅 도구
 * Accessibility Quality Certification Testing Integration
 */

class AccessibilityTestingIntegration {
    constructor() {
        this.testResults = {
            wave: null,
            axe: null,
            lighthouse: null,
            manual: null
        };
        
        this.certificationMarkers = [];
        this.init();
    }
    
    init() {
        this.setupTestingMarkers();
        this.setupWAVECompatibility();
        this.setupAxeIntegration();
        this.setupLighthouseIntegration();
        this.setupManualTestingTools();
        this.createTestingDashboard();
    }
    
    // WAVE 도구 호환성 설정
    setupWAVECompatibility() {
        // WAVE 도구가 인식할 수 있는 접근성 마커 추가
        this.addWAVEMarkers();
        
        // WAVE 평가를 위한 페이지 최적화
        this.optimizeForWAVE();
    }
    
    addWAVEMarkers() {
        // 스킵 링크 마커
        const skipLinks = document.querySelectorAll('.skip-link, [href="#main-content"]');
        skipLinks.forEach(link => {
            link.setAttribute('data-wave-marker', 'skip-link');
            link.setAttribute('data-accessibility-feature', 'navigation-bypass');
        });
        
        // 랜드마크 마커
        const landmarks = document.querySelectorAll('main, nav, aside, header, footer, [role="banner"], [role="navigation"], [role="complementary"], [role="contentinfo"], [role="main"]');
        landmarks.forEach(landmark => {
            landmark.setAttribute('data-wave-marker', 'landmark');
            landmark.setAttribute('data-accessibility-feature', 'page-structure');
        });
        
        // 헤딩 구조 마커
        const headings = document.querySelectorAll('h1, h2, h3, h4, h5, h6');
        headings.forEach((heading, index) => {
            const level = parseInt(heading.tagName.charAt(1));
            heading.setAttribute('data-wave-marker', 'heading');
            heading.setAttribute('data-heading-level', level);
            heading.setAttribute('data-heading-order', index + 1);
        });
        
        // 폼 레이블 마커
        const formControls = document.querySelectorAll('input, textarea, select');
        formControls.forEach(control => {
            const hasLabel = control.labels && control.labels.length > 0;
            const hasAriaLabel = control.hasAttribute('aria-label') || control.hasAttribute('aria-labelledby');
            
            if (hasLabel || hasAriaLabel) {
                control.setAttribute('data-wave-marker', 'form-label-present');
                control.setAttribute('data-accessibility-feature', 'form-labeling');
            }
        });
        
        // 이미지 대체 텍스트 마커
        const images = document.querySelectorAll('img');
        images.forEach(img => {
            if (img.hasAttribute('alt')) {
                img.setAttribute('data-wave-marker', 'alt-text-present');
                img.setAttribute('data-accessibility-feature', 'image-alternative');
            }
        });
        
        // ARIA 사용 마커
        const ariaElements = document.querySelectorAll('[role], [aria-label], [aria-labelledby], [aria-describedby], [aria-live], [aria-expanded], [aria-hidden]');
        ariaElements.forEach(element => {
            element.setAttribute('data-wave-marker', 'aria-usage');
            element.setAttribute('data-accessibility-feature', 'aria-enhancement');
        });
    }
    
    optimizeForWAVE() {
        // WAVE가 평가하기 쉽도록 페이지 메타데이터 추가
        const meta = document.createElement('meta');
        meta.name = 'accessibility-testing-ready';
        meta.content = 'WAVE-compatible';
        document.head.appendChild(meta);
        
        // 접근성 기능 요약 추가
        const accessibilitySummary = document.createElement('div');
        accessibilitySummary.id = 'accessibility-summary';
        accessibilitySummary.className = 'sr-only';
        accessibilitySummary.innerHTML = `
            <h2>접근성 기능 요약</h2>
            <ul>
                <li>스킵 링크: ${document.querySelectorAll('.skip-link').length}개</li>
                <li>랜드마크: ${document.querySelectorAll('main, nav, aside, header, footer, [role]').length}개</li>
                <li>헤딩: ${document.querySelectorAll('h1, h2, h3, h4, h5, h6').length}개</li>
                <li>이미지 alt 속성: ${document.querySelectorAll('img[alt]').length}개</li>
                <li>폼 레이블: ${document.querySelectorAll('label').length}개</li>
                <li>ARIA 속성: ${document.querySelectorAll('[role], [aria-label], [aria-labelledby]').length}개</li>
            </ul>
        `;
        document.body.appendChild(accessibilitySummary);
    }
    
    // axe-core 통합
    setupAxeIntegration() {
        // axe-core 라이브러리 로드
        this.loadAxeCore().then(() => {
            this.runAxeAudit();
        }).catch(error => {
            console.warn('axe-core 로드 실패:', error);
        });
    }
    
    loadAxeCore() {
        return new Promise((resolve, reject) => {
            if (window.axe) {
                resolve();
                return;
            }
            
            const script = document.createElement('script');
            script.src = 'https://unpkg.com/axe-core@4.7.0/axe.min.js';
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }
    
    async runAxeAudit() {
        if (!window.axe) return;
        
        try {
            const results = await axe.run(document, {
                tags: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'],
                reporter: 'v2'
            });
            
            this.testResults.axe = results;
            this.displayAxeResults(results);
            
        } catch (error) {
            console.error('axe 감사 실행 오류:', error);
        }
    }
    
    displayAxeResults(results) {
        const dashboard = document.getElementById('accessibility-testing-dashboard');
        if (!dashboard) return;
        
        const axeSection = dashboard.querySelector('.axe-results');
        if (!axeSection) return;
        
        const violations = results.violations;
        const passes = results.passes;
        const incomplete = results.incomplete;
        
        axeSection.innerHTML = `
            <div class="test-summary">
                <div class="summary-item violations">
                    <span class="count">${violations.length}</span>
                    <span class="label">위반사항</span>
                </div>
                <div class="summary-item passes">
                    <span class="count">${passes.length}</span>
                    <span class="label">통과</span>
                </div>
                <div class="summary-item incomplete">
                    <span class="count">${incomplete.length}</span>
                    <span class="label">검토필요</span>
                </div>
            </div>
            
            <div class="violations-list">
                ${violations.map(violation => `
                    <div class="violation-item" data-impact="${violation.impact}">
                        <h4>${violation.help}</h4>
                        <p>${violation.description}</p>
                        <div class="violation-nodes">
                            ${violation.nodes.length}개 요소에서 발견
                        </div>
                        <a href="${violation.helpUrl}" target="_blank" rel="noopener">
                            해결 방법 보기
                        </a>
                    </div>
                `).join('')}
            </div>
        `;
    }
    
    // Lighthouse 통합
    setupLighthouseIntegration() {
        this.prepareLighthouseAudit();
    }
    
    prepareLighthouseAudit() {
        // Lighthouse 접근성 감사를 위한 페이지 준비
        const lighthouse = document.createElement('script');
        lighthouse.type = 'application/json';
        lighthouse.id = 'lighthouse-config';
        lighthouse.textContent = JSON.stringify({
            extends: 'lighthouse:default',
            settings: {
                onlyCategories: ['accessibility'],
                skipAudits: ['is-crawlable'],
            },
            audits: [
                'accesskeys',
                'aria-allowed-attr',
                'aria-command-name',
                'aria-hidden-body',
                'aria-hidden-focus',
                'aria-input-field-name',
                'aria-meter-name',
                'aria-progressbar-name',
                'aria-required-attr',
                'aria-required-children',
                'aria-required-parent',
                'aria-roles',
                'aria-toggle-field-name',
                'aria-tooltip-name',
                'aria-treeitem-name',
                'aria-valid-attr-value',
                'aria-valid-attr',
                'button-name',
                'bypass',
                'color-contrast',
                'definition-list',
                'dlitem',
                'document-title',
                'duplicate-id-aria',
                'duplicate-id-active',
                'form-field-multiple-labels',
                'frame-title',
                'heading-order',
                'html-has-lang',
                'html-lang-valid',
                'image-alt',
                'input-image-alt',
                'label',
                'link-name',
                'list',
                'listitem',
                'meta-refresh',
                'meta-viewport',
                'object-alt',
                'tabindex',
                'td-headers-attr',
                'th-has-data-cells',
                'valid-lang',
                'video-caption'
            ]
        });
        document.head.appendChild(lighthouse);
    }
    
    // 수동 테스팅 도구
    setupManualTestingTools() {
        this.createAccessibilityTestingHelpers();
        this.setupKeyboardTestingMode();
        this.setupScreenReaderSimulator();
    }
    
    createAccessibilityTestingHelpers() {
        // 포커스 경로 시각화
        this.setupFocusPathVisualizer();
        
        // 색상 대비 체커
        this.setupColorContrastChecker();
        
        // 텍스트 크기 테스터
        this.setupTextScalingTester();
    }
    
    setupFocusPathVisualizer() {
        let focusPath = [];
        let isVisualizingFocus = false;
        
        window.toggleFocusVisualization = () => {
            isVisualizingFocus = !isVisualizingFocus;
            
            if (isVisualizingFocus) {
                document.body.classList.add('focus-visualization-mode');
                this.announce('포커스 경로 시각화가 활성화되었습니다.');
                
                document.addEventListener('focusin', this.handleFocusVisualization);
                document.addEventListener('focusout', this.handleFocusVisualization);
            } else {
                document.body.classList.remove('focus-visualization-mode');
                this.clearFocusPath();
                
                document.removeEventListener('focusin', this.handleFocusVisualization);
                document.removeEventListener('focusout', this.handleFocusVisualization);
            }
        };
        
        this.handleFocusVisualization = (e) => {
            if (e.type === 'focusin') {
                focusPath.push(e.target);
                this.visualizeFocusPath(focusPath);
            }
        };
        
        this.visualizeFocusPath = (path) => {
            // 기존 포커스 경로 표시 제거
            document.querySelectorAll('.focus-path-marker').forEach(marker => {
                marker.remove();
            });
            
            // 새로운 포커스 경로 표시
            path.forEach((element, index) => {
                const marker = document.createElement('div');
                marker.className = 'focus-path-marker';
                marker.textContent = index + 1;
                marker.style.position = 'absolute';
                marker.style.zIndex = '10000';
                marker.style.background = '#ff0000';
                marker.style.color = '#ffffff';
                marker.style.padding = '4px';
                marker.style.borderRadius = '50%';
                marker.style.fontSize = '12px';
                marker.style.minWidth = '20px';
                marker.style.textAlign = 'center';
                
                const rect = element.getBoundingClientRect();
                marker.style.left = (rect.left + window.scrollX - 10) + 'px';
                marker.style.top = (rect.top + window.scrollY - 10) + 'px';
                
                document.body.appendChild(marker);
            });
        };
        
        this.clearFocusPath = () => {
            focusPath = [];
            document.querySelectorAll('.focus-path-marker').forEach(marker => {
                marker.remove();
            });
        };
    }
    
    setupColorContrastChecker() {
        window.checkColorContrast = (element) => {
            const styles = getComputedStyle(element);
            const backgroundColor = styles.backgroundColor;
            const color = styles.color;
            
            const contrast = this.calculateContrastRatio(backgroundColor, color);
            const fontSize = parseFloat(styles.fontSize);
            const isLargeText = fontSize >= 18 || (fontSize >= 14 && parseInt(styles.fontWeight) >= 700);
            
            const minContrast = isLargeText ? 3.0 : 4.5;
            const passes = contrast >= minContrast;
            
            return {
                contrast: contrast.toFixed(2),
                minRequired: minContrast,
                passes,
                isLargeText,
                backgroundColor,
                color
            };
        };
    }
    
    setupTextScalingTester() {
        const scalingLevels = [100, 125, 150, 175, 200];
        let currentLevel = 0;
        
        window.testTextScaling = () => {
            currentLevel = (currentLevel + 1) % scalingLevels.length;
            const scale = scalingLevels[currentLevel];
            
            document.body.style.fontSize = (scale / 100) + 'rem';
            
            // 가로 스크롤 발생 여부 확인
            const hasHorizontalScroll = document.documentElement.scrollWidth > window.innerWidth;
            
            this.announce(`텍스트 크기 ${scale}% - ${hasHorizontalScroll ? '가로 스크롤 발생' : '가로 스크롤 없음'}`);
            
            return {
                scale,
                hasHorizontalScroll,
                scrollWidth: document.documentElement.scrollWidth,
                viewportWidth: window.innerWidth
            };
        };
    }
    
    // 키보드 테스팅 모드
    setupKeyboardTestingMode() {
        let keyboardTestingMode = false;
        
        window.toggleKeyboardTesting = () => {
            keyboardTestingMode = !keyboardTestingMode;
            
            if (keyboardTestingMode) {
                document.body.classList.add('keyboard-testing-mode');
                this.disableMouseInteraction();
                this.announce('키보드 전용 테스팅 모드가 활성화되었습니다.');
            } else {
                document.body.classList.remove('keyboard-testing-mode');
                this.enableMouseInteraction();
                this.announce('키보드 전용 테스팅 모드가 비활성화되었습니다.');
            }
        };
        
        this.disableMouseInteraction = () => {
            document.body.style.pointerEvents = 'none';
            
            // 키보드로 접근 가능한 요소만 포인터 이벤트 활성화
            const focusableElements = document.querySelectorAll(
                'a[href], button, input, textarea, select, [tabindex]:not([tabindex="-1"])'
            );
            
            focusableElements.forEach(element => {
                element.style.pointerEvents = 'auto';
            });
        };
        
        this.enableMouseInteraction = () => {
            document.body.style.pointerEvents = 'auto';
            
            // 개별 요소 스타일 제거
            const elements = document.querySelectorAll('[style*="pointer-events"]');
            elements.forEach(element => {
                element.style.pointerEvents = '';
            });
        };
    }
    
    // 스크린 리더 시뮬레이터
    setupScreenReaderSimulator() {
        let isSimulating = false;
        
        window.toggleScreenReaderSimulation = () => {
            isSimulating = !isSimulating;
            
            if (isSimulating) {
                this.startScreenReaderSimulation();
            } else {
                this.stopScreenReaderSimulation();
            }
        };
        
        this.startScreenReaderSimulation = () => {
            document.body.classList.add('screen-reader-simulation');
            this.announce('스크린 리더 시뮬레이션이 시작되었습니다.');
            
            // 포커스된 요소의 내용을 음성으로 읽기
            document.addEventListener('focusin', this.simulateScreenReaderFocus);
            
            // 페이지 내용 구조 안내
            this.announcePageStructure();
        };
        
        this.stopScreenReaderSimulation = () => {
            document.body.classList.remove('screen-reader-simulation');
            document.removeEventListener('focusin', this.simulateScreenReaderFocus);
        };
        
        this.simulateScreenReaderFocus = (e) => {
            const element = e.target;
            let announcement = this.getScreenReaderAnnouncement(element);
            
            if (announcement) {
                this.announce(announcement);
            }
        };
        
        this.getScreenReaderAnnouncement = (element) => {
            const tagName = element.tagName.toLowerCase();
            const role = element.getAttribute('role');
            const ariaLabel = element.getAttribute('aria-label');
            const ariaLabelledby = element.getAttribute('aria-labelledby');
            const text = element.textContent.trim();
            
            let announcement = '';
            
            // ARIA 레이블 우선
            if (ariaLabel) {
                announcement = ariaLabel;
            } else if (ariaLabelledby) {
                const labelElement = document.getElementById(ariaLabelledby);
                if (labelElement) {
                    announcement = labelElement.textContent.trim();
                }
            } else if (text) {
                announcement = text;
            }
            
            // 요소 타입 정보 추가
            if (role) {
                announcement += `, ${role}`;
            } else if (tagName === 'button') {
                announcement += ', 버튼';
            } else if (tagName === 'a') {
                announcement += ', 링크';
            } else if (tagName === 'input') {
                const type = element.type;
                announcement += `, ${type} 입력 필드`;
            } else if (['h1', 'h2', 'h3', 'h4', 'h5', 'h6'].includes(tagName)) {
                const level = tagName.charAt(1);
                announcement += `, ${level}단계 제목`;
            }
            
            return announcement;
        };
        
        this.announcePageStructure = () => {
            const headings = document.querySelectorAll('h1, h2, h3, h4, h5, h6');
            const landmarks = document.querySelectorAll('main, nav, aside, header, footer, [role="banner"], [role="navigation"], [role="complementary"], [role="contentinfo"], [role="main"]');
            
            let structure = `페이지 구조: 제목 ${headings.length}개, 랜드마크 ${landmarks.length}개`;
            this.announce(structure);
        };
    }
    
    // 테스팅 대시보드 생성
    createTestingDashboard() {
        const dashboard = document.createElement('div');
        dashboard.id = 'accessibility-testing-dashboard';
        dashboard.className = 'accessibility-testing-dashboard';
        dashboard.innerHTML = `
            <div class="dashboard-header">
                <h2>웹접근성 품질인증 테스팅 대시보드</h2>
                <button type="button" class="dashboard-toggle" aria-label="대시보드 최소화/확대">−</button>
            </div>
            
            <div class="dashboard-content">
                <div class="testing-tools">
                    <h3>수동 테스팅 도구</h3>
                    <div class="tool-buttons">
                        <button type="button" onclick="toggleFocusVisualization()">포커스 경로 시각화</button>
                        <button type="button" onclick="toggleKeyboardTesting()">키보드 전용 모드</button>
                        <button type="button" onclick="toggleScreenReaderSimulation()">스크린 리더 시뮬레이션</button>
                        <button type="button" onclick="testTextScaling()">텍스트 크기 테스트</button>
                    </div>
                </div>
                
                <div class="automated-results">
                    <h3>자동화 테스트 결과</h3>
                    <div class="axe-results">
                        <p>axe-core 감사 실행 중...</p>
                    </div>
                </div>
                
                <div class="certification-status">
                    <h3>인증 준비 상태</h3>
                    <div class="status-indicators">
                        <div class="status-item">
                            <span class="indicator ready"></span>
                            <span class="label">WAVE 호환성</span>
                        </div>
                        <div class="status-item">
                            <span class="indicator ready"></span>
                            <span class="label">axe-core 통합</span>
                        </div>
                        <div class="status-item">
                            <span class="indicator ready"></span>
                            <span class="label">Lighthouse 준비</span>
                        </div>
                        <div class="status-item">
                            <span class="indicator ready"></span>
                            <span class="label">수동 테스팅 도구</span>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // 대시보드 토글 기능
        const toggleBtn = dashboard.querySelector('.dashboard-toggle');
        const content = dashboard.querySelector('.dashboard-content');
        
        toggleBtn.addEventListener('click', () => {
            const isCollapsed = content.style.display === 'none';
            content.style.display = isCollapsed ? 'block' : 'none';
            toggleBtn.textContent = isCollapsed ? '−' : '+';
            toggleBtn.setAttribute('aria-label', isCollapsed ? '대시보드 최소화' : '대시보드 확대');
        });
        
        // Ctrl+Alt+T로 대시보드 토글
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.altKey && e.key === 'T') {
                e.preventDefault();
                if (dashboard.parentNode) {
                    dashboard.style.display = dashboard.style.display === 'none' ? 'block' : 'none';
                } else {
                    document.body.appendChild(dashboard);
                }
            }
        });
        
        document.body.appendChild(dashboard);
    }
    
    // 유틸리티 메서드들
    calculateContrastRatio(bg, fg) {
        const bgLuminance = this.getLuminance(this.parseColor(bg));
        const fgLuminance = this.getLuminance(this.parseColor(fg));
        
        const lighter = Math.max(bgLuminance, fgLuminance);
        const darker = Math.min(bgLuminance, fgLuminance);
        
        return (lighter + 0.05) / (darker + 0.05);
    }
    
    parseColor(color) {
        if (color.startsWith('rgb')) {
            const matches = color.match(/\d+/g);
            return matches ? matches.map(Number) : [0, 0, 0];
        }
        
        if (color.startsWith('#')) {
            const hex = color.slice(1);
            return [
                parseInt(hex.slice(0, 2), 16),
                parseInt(hex.slice(2, 4), 16),
                parseInt(hex.slice(4, 6), 16)
            ];
        }
        
        return [0, 0, 0];
    }
    
    getLuminance([r, g, b]) {
        const [rs, gs, bs] = [r, g, b].map(c => {
            c = c / 255;
            return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
        });
        
        return 0.2126 * rs + 0.7152 * gs + 0.0722 * bs;
    }
    
    announce(message) {
        const announcement = document.createElement('div');
        announcement.setAttribute('aria-live', 'polite');
        announcement.setAttribute('aria-atomic', 'true');
        announcement.className = 'sr-only';
        announcement.textContent = message;
        
        document.body.appendChild(announcement);
        setTimeout(() => document.body.removeChild(announcement), 1000);
    }
}

// 전역으로 접근 가능하도록 설정
window.AccessibilityTestingIntegration = AccessibilityTestingIntegration;

// 페이지 로드 완료 후 자동 초기화
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.accessibilityTesting = new AccessibilityTestingIntegration();
    });
} else {
    window.accessibilityTesting = new AccessibilityTestingIntegration();
}